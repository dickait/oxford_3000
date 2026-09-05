<?php

namespace Tests\Feature;

use App\Models\DungeonFloor;
use App\Models\TowerItem;
use App\Models\User;
use App\Models\UserTowerInventory;
use App\Models\Word;
use App\Models\WordSense;
use Database\Seeders\DungeonFloorSeeder;
use Database\Seeders\TowerItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TowerCombatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TowerItemSeeder::class);
        $this->seed(DungeonFloorSeeder::class);
    }

    public function test_user_can_load_battle_arena_page(): void
    {
        $user = User::factory()->create();

        // Create sample word
        $word = Word::create(['headword' => 'achieve', 'clean_word' => 'achieve']);
        WordSense::create([
            'word_id' => $word->id,
            'pos' => 'verb',
            'cefr' => 'B1',
            'meaning_id' => 'mencapai',
            'example_en' => 'She achieved her goals.',
            'example_id' => 'Dia mencapai tujuannya.',
        ]);

        $response = $this->actingAs($user)->get('/tower/arena?floor=1&camp_id=camp_1');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Tower/BattleArena')
            ->has('floor')
            ->has('monster')
            ->has('player')
            ->has('word_pool')
        );
    }

    public function test_user_can_start_seamless_encounter_via_json_api(): void
    {
        $user = User::factory()->create();

        $word = Word::create(['headword' => 'achieve', 'clean_word' => 'achieve']);
        WordSense::create([
            'word_id' => $word->id,
            'pos' => 'verb',
            'cefr' => 'B1',
            'meaning_id' => 'mencapai',
            'example_en' => 'She achieved her goals.',
            'example_id' => 'Dia mencapai tujuannya.',
        ]);

        $response = $this->actingAs($user)->postJson('/tower/encounter/start', [
            'floor' => 1,
            'camp_id' => 'camp_1',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);
        $response->assertJsonStructure([
            'monster' => ['id', 'name', 'max_hp', 'current_hp', 'atk'],
            'word_pool',
            'player',
        ]);
    }

    public function test_submit_spell_calculates_damage_accurately(): void
    {
        $user = User::factory()->create();
        $progress = $user->getOrCreateTowerProgress();

        $word = Word::create(['headword' => 'absorb', 'clean_word' => 'absorb']);
        $sense = WordSense::create([
            'word_id' => $word->id,
            'pos' => 'verb',
            'cefr' => 'B2',
            'meaning_id' => 'menyerap',
            'example_en' => 'Sponges absorb water.',
            'example_id' => 'Spons menyerap air.',
        ]);

        $response = $this->actingAs($user)->postJson('/tower/encounter/submit-spell', [
            'word_sense_id' => $sense->id,
            'typed_word' => 'absorb',
            'time_taken_sec' => 2.5, // < 3s triggers Critical Hit
            'combo_streak' => 2,
            'monster_current_hp' => 500,
            'power_surge_active' => false,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'is_critical' => true,
            'new_combo' => 3,
        ]);
        $this->assertGreaterThan(200, $response->json('damage'));
    }

    public function test_submit_spell_wrong_spelling_records_failed_word(): void
    {
        $user = User::factory()->create();
        $progress = $user->getOrCreateTowerProgress();

        $word = Word::create(['headword' => 'absorb', 'clean_word' => 'absorb']);
        $sense = WordSense::create([
            'word_id' => $word->id,
            'pos' => 'verb',
            'cefr' => 'B2',
            'meaning_id' => 'menyerap',
            'example_en' => 'Sponges absorb water.',
            'example_id' => 'Spons menyerap air.',
        ]);

        $response = $this->actingAs($user)->postJson('/tower/encounter/submit-spell', [
            'word_sense_id' => $sense->id,
            'typed_word' => 'absurb', // Wrong spelling
            'time_taken_sec' => 4.0,
            'combo_streak' => 5,
            'monster_current_hp' => 500,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => false,
            'reset_combo' => true,
        ]);

        $this->assertContains($word->id, $progress->fresh()->failed_words_cache);
    }

    public function test_enemy_attack_damages_player_and_guards_reduces_50_percent(): void
    {
        $user = User::factory()->create();
        $progress = $user->getOrCreateTowerProgress();
        $progress->update(['stat_def_bonus' => 5]);

        // Enemy attacks normal
        $response = $this->actingAs($user)->postJson('/tower/encounter/enemy-attack', [
            'monster_atk' => 25,
        ]);

        $response->assertOk();
        $this->assertEquals(20, $response->json('damage_taken')); // 25 - 5 = 20
        $this->assertEquals(80, $response->json('player_current_hp'));

        // Guard action
        $guardResponse = $this->actingAs($user)->postJson('/tower/encounter/guard', [
            'monster_atk' => 25,
        ]);

        $guardResponse->assertOk();
        // Guard cuts 50% of (25 - 5) = 10 damage
        $this->assertEquals(10, $guardResponse->json('guarded_damage'));
        $this->assertEquals(70, $guardResponse->json('player_current_hp'));
    }

    public function test_user_can_use_quick_slot_item_in_battle(): void
    {
        $user = User::factory()->create();
        $progress = $user->getOrCreateTowerProgress();
        $progress->update(['player_current_hp' => 50]);

        $potion = TowerItem::where('code', 'potion_hp_small')->firstOrFail();

        $inventory = UserTowerInventory::create([
            'user_id' => $user->id,
            'item_id' => $potion->id,
            'quantity' => 2,
            'quick_slot' => 1,
        ]);

        $response = $this->actingAs($user)->postJson('/tower/encounter/use-item', [
            'item_id' => $potion->id,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'effect_type' => 'heal',
            'player_current_hp' => 90, // 50 + 40
            'remaining_quantity' => 1,
        ]);

        $this->assertEquals(90, $progress->fresh()->player_current_hp);
    }

    public function test_claim_victory_awards_rewards_and_unlocks_next_floor_on_boss(): void
    {
        $user = User::factory()->create(['xp' => 100, 'coins' => 50]);
        $progress = $user->getOrCreateTowerProgress();
        $progress->update(['current_floor' => 1, 'max_unlocked_floor' => 1]);

        // Boss victory on Floor 1
        $response = $this->actingAs($user)->postJson('/tower/encounter/claim-victory', [
            'floor_number' => 1,
            'is_boss' => true,
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'rewards' => [
                'floor_cleared' => true,
            ],
            'player' => [
                'current_floor' => 2,
                'max_unlocked_floor' => 2,
            ],
        ]);

        $this->assertGreaterThan(50, $user->fresh()->coins);
    }

    public function test_retreat_penalizes_10_percent_coins(): void
    {
        $user = User::factory()->create(['coins' => 200]);

        $response = $this->actingAs($user)->postJson('/tower/encounter/retreat');

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'penalty_coins' => 20,
            'remaining_coins' => 180,
        ]);

        $this->assertEquals(180, $user->fresh()->coins);
    }
}
