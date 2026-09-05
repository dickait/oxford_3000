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

class TowerMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TowerItemSeeder::class);
        $this->seed(DungeonFloorSeeder::class);
    }

    public function test_tower_index_redirects_to_city_when_on_floor_zero(): void
    {
        $user = User::factory()->create();
        $user->getOrCreateTowerProgress();

        $response = $this->actingAs($user)->get('/tower');

        $response->assertRedirect('/tower/city');
    }

    public function test_user_can_load_city_hub_page(): void
    {
        $user = User::factory()->create();
        $user->getOrCreateTowerProgress();

        $response = $this->actingAs($user)->get('/tower/city');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Tower/CityHub')
            ->has('player')
            ->has('shop_items')
            ->has('inventory')
            ->has('checkpoints')
        );
    }

    public function test_user_can_buy_items_at_alchemist_shop(): void
    {
        $user = User::factory()->create(['coins' => 100]);
        $potion = TowerItem::where('code', 'potion_hp_small')->firstOrFail();

        $response = $this->actingAs($user)->postJson('/tower/city/buy-item', [
            'item_id' => $potion->id,
            'quantity' => 2, // 20 * 2 = 40 coins
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'remaining_coins' => 60,
        ]);

        $this->assertEquals(60, $user->fresh()->coins);
        $this->assertDatabaseHas('user_tower_inventory', [
            'user_id' => $user->id,
            'item_id' => $potion->id,
            'quantity' => 2,
            'quick_slot' => 1,
        ]);
    }

    public function test_user_can_upgrade_stats_at_blacksmith(): void
    {
        $user = User::factory()->create(['coins' => 300]);
        $progress = $user->getOrCreateTowerProgress();

        // Upgrade ATK (Cost: 100 + 0 = 100)
        $response = $this->actingAs($user)->postJson('/tower/city/upgrade-stat', [
            'stat_type' => 'atk',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'stat_atk_bonus' => 5,
            'remaining_coins' => 200,
        ]);

        $this->assertEquals(5, $progress->fresh()->stat_atk_bonus);
    }

    public function test_user_can_activate_revenge_aura_in_sanctuary(): void
    {
        $user = User::factory()->create();
        $progress = $user->getOrCreateTowerProgress();
        $progress->update(['failed_words_cache' => [1, 2]]);

        $response = $this->actingAs($user)->postJson('/tower/city/activate-revenge');

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);

        $this->assertTrue($progress->fresh()->active_buffs['revenge_aura']);
        $this->assertEmpty($progress->fresh()->failed_words_cache);
    }

    public function test_user_can_load_dungeon_floor_map_page(): void
    {
        $user = User::factory()->create();

        // Sample word for chest riddle
        $word = Word::create(['headword' => 'brave', 'clean_word' => 'brave']);
        WordSense::create([
            'word_id' => $word->id,
            'pos' => 'adjective',
            'cefr' => 'A1',
            'meaning_id' => 'berani',
            'example_en' => 'He was brave.',
            'example_id' => 'Dia berani.',
        ]);

        $response = $this->actingAs($user)->get('/tower/floor/1');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Tower/DungeonFloorMap')
            ->has('floor')
            ->has('player')
            ->has('mystery_chest')
        );
    }

    public function test_campfire_rest_and_study_actions(): void
    {
        $user = User::factory()->create();
        $progress = $user->getOrCreateTowerProgress();
        $progress->update(['player_current_hp' => 40]);

        // Rest: Heals +50% of 100 = 50 HP -> 90 HP
        $restResponse = $this->actingAs($user)->postJson('/tower/campfire/rest');
        $restResponse->assertOk();
        $this->assertEquals(90, $progress->fresh()->player_current_hp);

        // Study: Grants +30% ATK buff
        $studyResponse = $this->actingAs($user)->postJson('/tower/campfire/study');
        $studyResponse->assertOk();
        $this->assertEquals(1.30, $progress->fresh()->active_buffs['atk_multiplier']);
    }

    public function test_mystery_chest_anagram_solution_and_reward(): void
    {
        $user = User::factory()->create(['coins' => 50]);

        $word = Word::create(['headword' => 'forest', 'clean_word' => 'forest']);
        $sense = WordSense::create([
            'word_id' => $word->id,
            'pos' => 'noun',
            'cefr' => 'A1',
            'meaning_id' => 'hutan',
            'example_en' => 'Green forest.',
            'example_id' => 'Hutan hijau.',
        ]);

        $response = $this->actingAs($user)->postJson('/tower/chest/open', [
            'word_sense_id' => $sense->id,
            'solved_word' => 'forest',
        ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
        ]);
        $this->assertGreaterThan(50, $user->fresh()->coins);
    }
}
