# Test-Driven Development (TDD) & Quality Assurance Strategy
## Oxford 3000 Vocabulary App

---

## 1. Filosofi TDD dalam Proyek Ini

Kami menerapkan siklus **Red $\rightarrow$ Green $\rightarrow$ Refactor** terutama pada domain kritis logika bisnis (*Core Domain Logic*):
1. **Red**: Tulis unit/feature test terlebih dahulu yang mendefinisikan ekspektasi perilaku sistem sebelum menulis kode implementasi.
2. **Green**: Tulis kode implementasi minimal untuk membuat test berhasil lolos (*pass*).
3. **Refactor**: Rapikan kode, optimasi query, dan hilangkan duplikasi tanpa mengubah fungsionalitas yang telah teruji.

---

## 2. Struktur & Tingkatan Testing

```text
┌────────────────────────────────────────────────────────┐
│               E2E / Browser Tests                      │
│  (Playwright / Laravel Dusk)                           │
│  - Alur lengkap: Register -> Learn 5 Words -> Blitz   │
└───────────────────────────┬────────────────────────────┘
                            │
┌───────────────────────────┴────────────────────────────┐
│               Feature / Integration Tests              │
│  (Pest PHP / PHPUnit)                                  │
│  - Sesi Review SRS (Pengambilan kartu due & submit)   │
│  - Simpan Skor Game Session                            │
│  - Lazy Creation user_word_progress                    │
└───────────────────────────┬────────────────────────────┘
                            │
┌───────────────────────────┴────────────────────────────┐
│                  Unit Tests (TDD Utama)                │
│  (Pest PHP)                                            │
│  - SpacedRepetitionService (Interval, Box Level, Reset)│
│  - GamificationService (Streak, Freeze, XP, Level)     │
│  - GameScoringCalculator (Combo & Speed Bonus)         │
│  - VocabularyImportParser (JSON validation)            │
└────────────────────────────────────────────────────────┘
```

---

## 3. Rencana Test Case Kritis (TDD Checklist)

### A. SpacedRepetitionServiceTest
- [ ] `it_promotes_word_to_next_box_on_correct_answer()`: Jawaban benar menaikkan Box 1 ke Box 2 dan menjadwalkan review 3 hari kemudian.
- [ ] `it_caps_box_level_at_box_five_and_sets_mastered()`: Box 5 tetap di Box 5 dan status menjadi `mastered`.
- [ ] `it_demotes_word_to_box_one_on_wrong_answer()`: Jawaban salah (bahkan dari Box 4) mereset kata ke Box 1 dengan interval 1 hari.
- [ ] `it_marks_word_as_weak_after_three_mistakes()`: Jika `mistake_count >= 3`, status otomatis berubah menjadi `weak`.
- [ ] `it_calculates_due_words_accurately()`: Hanya kata dengan `next_review_at <= NOW()` yang muncul di daftar antrean review.

### B. GamificationServiceTest
- [ ] `it_increments_streak_if_studied_consecutive_day()`: Belajar di hari berikutnya menambah `streak_count + 1`.
- [ ] `it_does_not_double_count_streak_on_same_day()`: Belajar berkali-kali di hari yang sama tidak menambah streak ganda.
- [ ] `it_uses_streak_freeze_if_user_missed_one_day()`: Jika terlewat 1 hari tapi punya freeze, streak tidak reset dan freeze berkurang 1.
- [ ] `it_resets_streak_if_user_missed_and_has_no_freeze()`: Jika terlewat tanpa freeze, streak reset ke 1.
- [ ] `it_levels_up_user_when_xp_threshold_is_met()`: User naik level otomatis saat total XP melewati batas formula level.

### C. GameScoringTest
- [ ] `it_awards_speed_bonus_for_fast_answers()`: Jawaban di bawah 1.5 detik mendapatkan bonus 50 poin.
- [ ] `it_multiplies_score_based_on_combo_tier()`: Kombo 10 melipatgandakan skor dasar 1.5x.
- [ ] `it_resets_combo_on_wrong_answer()`: Jawaban salah mengembalikan kombo ke 0.

### D. VocabularyImportCommandTest
- [ ] `it_imports_words_and_senses_from_json_without_duplication()`: Membaca file JSON enrichment dan memasukkannya ke DB dengan foreign key yang presisi.
- [ ] `it_is_idempotent()`: Menjalankan import dua kali tidak menghasilkan duplikasi kata.

---

## 4. Contoh Syntax Test (Pest PHP Style)

```php
test('it promotes word from box 1 to box 2 on correct answer', function () {
    $service = new SpacedRepetitionService();
    $progress = UserWordProgress::factory()->create([
        'box_level' => 1,
        'interval_days' => 1,
    ]);

    $updated = $service->recordAnswer($progress, isCorrect: true);

    expect($updated->box_level)->toBe(2)
        ->and($updated->interval_days)->toBe(3)
        ->and($updated->next_review_at)->toBeAfter(now()->addDays(2));
});

test('it resets box level to 1 on wrong answer', function () {
    $service = new SpacedRepetitionService();
    $progress = UserWordProgress::factory()->create([
        'box_level' => 4,
        'interval_days' => 14,
        'mistake_count' => 0,
    ]);

    $updated = $service->recordAnswer($progress, isCorrect: false);

    expect($updated->box_level)->toBe(1)
        ->and($updated->interval_days)->toBe(1)
        ->and($updated->mistake_count)->toBe(1);
});
```
