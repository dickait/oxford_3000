<?php

use App\Models\Journal;
use App\Models\JournalSentence;
use App\Models\User;
use App\Models\Word;
use App\Models\WordSense;

test('unauthenticated users cannot access journals', function () {
    $response = $this->get(route('journals.index'));

    $response->assertRedirect(route('login'));
});

test('user can view journals list page with stats', function () {
    $user = User::factory()->create();

    $journal = $user->journals()->create([
        'title' => 'Belajar Kosakata Hari Ini',
        'content' => 'Hari ini saya fokus mempelajari kata-kata C2 dan mempraktikkannya.',
        'entry_date' => now()->toDateString(),
        'mood' => 'productive',
        'xp_earned' => 45,
    ]);

    $journal->sentences()->create([
        'target_word' => 'abate',
        'sentence' => 'The storm began to abate towards the evening.',
        'translation' => 'Badai mulai mereda menjelang malam.',
    ]);

    $response = $this->actingAs($user)->get(route('journals.index'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Journal/Index')
        ->has('journals.data', 1)
        ->has('stats')
        ->where('stats.total_journals', 1)
        ->where('stats.total_sentences', 1)
        ->where('stats.has_today_journal', true)
    );
});

test('user can view journal create form with suggested words', function () {
    $user = User::factory()->create();

    $word = Word::create(['headword' => 'serendipity', 'clean_word' => 'serendipity']);
    WordSense::create([
        'word_id' => $word->id,
        'pos' => 'noun',
        'cefr' => 'B2',
        'meaning_id' => 'kebetulan yang menyenangkan',
        'example_en' => 'A fortunate serendipity.',
        'example_id' => 'Kebetulan yang menyenangkan.',
    ]);

    $response = $this->actingAs($user)->get(route('journals.create'));

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page
        ->component('Journal/Form')
        ->has('suggestedWords')
        ->where('isEdit', false)
    );
});

test('user can create a journal with sentences and receives XP and streak update', function () {
    $user = User::factory()->create([
        'xp' => 100,
        'streak_count' => 2,
    ]);

    $word = Word::create(['headword' => 'persevere', 'clean_word' => 'persevere']);

    $initialXp = $user->xp;

    $response = $this->actingAs($user)->post(route('journals.store'), [
        'title' => 'Pengalaman Belajar Hari Ini',
        'content' => 'Saya berhasil menyelesaikan modul otentikasi dan belajar kosakata baru.',
        'entry_date' => now()->toDateString(),
        'mood' => 'focused',
        'sentences' => [
            [
                'target_word' => 'persevere',
                'word_id' => $word->id,
                'sentence' => 'You must persevere even when things are difficult.',
                'translation' => 'Kamu harus bertahan meskipun keadaannya sulit.',
            ],
            [
                'target_word' => 'accomplish',
                'word_id' => null,
                'sentence' => 'We can accomplish great things together.',
                'translation' => 'Kita bisa mencapai hal-hal besar bersama.',
            ],
        ],
    ]);

    $response->assertRedirect(route('journals.index'));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('journals', [
        'user_id' => $user->id,
        'title' => 'Pengalaman Belajar Hari Ini',
        'mood' => 'focused',
        'xp_earned' => 45, // 25 dasar + 2*10
    ]);

    $this->assertDatabaseHas('journal_sentences', [
        'target_word' => 'persevere',
        'word_id' => $word->id,
    ]);

    $this->assertDatabaseHas('journal_sentences', [
        'target_word' => 'accomplish',
    ]);

    $user->refresh();
    expect($user->xp)->toBe($initialXp + 45)
        ->and($user->hasStudiedToday())->toBeTrue();
});

test('user can update their own journal', function () {
    $user = User::factory()->create();

    $journal = $user->journals()->create([
        'title' => 'Judul Awal',
        'content' => 'Konten awal.',
        'entry_date' => now()->toDateString(),
        'mood' => 'tired',
        'xp_earned' => 25,
    ]);

    $response = $this->actingAs($user)->put(route('journals.update', $journal->id), [
        'title' => 'Judul Diperbarui',
        'content' => 'Konten diperbarui dengan lebih lengkap.',
        'entry_date' => now()->toDateString(),
        'mood' => 'happy',
        'sentences' => [
            [
                'target_word' => 'thrive',
                'sentence' => 'Plants thrive in the sunshine.',
                'translation' => 'Tumbuhan berkembang subur di bawah sinar matahari.',
            ],
        ],
    ]);

    $response->assertRedirect(route('journals.index'));

    $this->assertDatabaseHas('journals', [
        'id' => $journal->id,
        'title' => 'Judul Diperbarui',
        'mood' => 'happy',
    ]);

    $this->assertDatabaseHas('journal_sentences', [
        'journal_id' => $journal->id,
        'target_word' => 'thrive',
    ]);
});

test('user cannot edit or delete other users journals', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $journal = $user1->journals()->create([
        'title' => 'Jurnal User 1',
        'content' => 'Pribadi.',
        'entry_date' => now()->toDateString(),
    ]);

    $responseEdit = $this->actingAs($user2)->get(route('journals.edit', $journal->id));
    $responseEdit->assertStatus(403);

    $responseUpdate = $this->actingAs($user2)->put(route('journals.update', $journal->id), [
        'title' => 'Hacked',
        'content' => 'Hacked',
        'entry_date' => now()->toDateString(),
    ]);
    $responseUpdate->assertStatus(403);

    $responseDelete = $this->actingAs($user2)->delete(route('journals.destroy', $journal->id));
    $responseDelete->assertStatus(403);
});

test('user can delete their journal and its sentences are removed', function () {
    $user = User::factory()->create();

    $journal = $user->journals()->create([
        'title' => 'Jurnal Mau Dihapus',
        'content' => 'Akan dihapus.',
        'entry_date' => now()->toDateString(),
    ]);

    $sentence = $journal->sentences()->create([
        'target_word' => 'ephemeral',
        'sentence' => 'Fame can be ephemeral.',
    ]);

    $response = $this->actingAs($user)->delete(route('journals.destroy', $journal->id));

    $response->assertRedirect(route('journals.index'));
    $this->assertDatabaseMissing('journals', ['id' => $journal->id]);
    $this->assertDatabaseMissing('journal_sentences', ['id' => $sentence->id]);
});

test('user can search words for journal sentence autocomplete', function () {
    $user = User::factory()->create();

    $word = Word::create(['headword' => 'abundant', 'clean_word' => 'abundant', 'ipa' => '/əˈbʌndənt/']);
    WordSense::create([
        'word_id' => $word->id,
        'pos' => 'adjective',
        'cefr' => 'B2',
        'meaning_id' => 'berlimpah',
        'example_en' => 'There is abundant wildlife in the forest.',
        'example_id' => 'Ada satwa liar yang berlimpah di hutan.',
    ]);

    $response = $this->actingAs($user)->get(route('journals.search-words', ['q' => 'abun']));

    $response->assertStatus(200);
    $response->assertJsonFragment([
        'word' => 'abundant',
        'meaning' => 'berlimpah',
    ]);
});
