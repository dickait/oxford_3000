<?php

namespace Tests\Feature;

use App\Models\DungeonFloor;
use App\Models\TowerItem;
use App\Models\User;
use App\Models\UserTowerInventory;
use App\Models\UserTowerProgress;
use Database\Seeders\DungeonFloorSeeder;
use Database\Seeders\TowerItemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TowerDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_has_coins_column_and_default_zero(): void
    {
        $user = User::factory()->create();

        $this->assertEquals(0, $user->coins);

        $user->update(['coins' => 150]);
        $this->assertEquals(150, $user->fresh()->coins);
    }

    public function test_user_can_create_and_access_tower_progress(): void
    {
        $user = User::factory()->create();

        $progress = $user->getOrCreateTowerProgress();

        $this->assertInstanceOf(UserTowerProgress::class, $progress);
        $this->assertEquals(0, $progress->current_floor);
        $this->assertEquals(100, $progress->player_current_hp);
        $this->assertTrue($progress->isAlive());
    }

    public function test_user_tower_progress_helper_methods(): void
    {
        $user = User::factory()->create();
        $progress = $user->getOrCreateTowerProgress();

        // Test damage & defense mitigation
        $progress->update(['stat_def_bonus' => 5]);
        $mitigated = $progress->applyDamage(20); // 20 - 5 = 15 damage
        $this->assertEquals(15, $mitigated);
        $this->assertEquals(85, $progress->player_current_hp);

        // Test healing
        $progress->healAmount(10);
        $this->assertEquals(95, $progress->player_current_hp);

        $progress->healFull();
        $this->assertEquals(100, $progress->player_current_hp);

        // Test camp clearing
        $progress->clearCamp('camp_1');
        $progress->clearCamp('camp_2');
        $this->assertCount(2, $progress->cleared_camps);
        $this->assertTrue($progress->isAllCampsCleared(2));
        $this->assertFalse($progress->isAllCampsCleared(4));

        // Test failed words cache
        $progress->recordFailedWord(101);
        $progress->recordFailedWord(102);
        $this->assertCount(2, $progress->failed_words_cache);

        $progress->clearFailedWords();
        $this->assertEmpty($progress->failed_words_cache);

        // Test reset floor state
        $progress->update(['has_boss_key' => true]);
        $progress->resetFloorState();
        $this->assertEmpty($progress->cleared_camps);
        $this->assertFalse($progress->has_boss_key);
    }

    public function test_user_tower_inventory_and_quick_slots(): void
    {
        $user = User::factory()->create();

        $item = TowerItem::create([
            'code' => 'potion_test',
            'name' => 'Test Potion',
            'type' => 'consumable',
            'price_coins' => 20,
            'effect_type' => 'heal',
            'effect_value' => 50,
        ]);

        $inventory = UserTowerInventory::create([
            'user_id' => $user->id,
            'item_id' => $item->id,
            'quantity' => 3,
            'quick_slot' => 1,
        ]);

        $this->assertCount(1, $user->towerInventory);
        $this->assertEquals('Test Potion', $user->towerInventory->first()->item->name);
        $this->assertEquals(1, $user->towerInventory->first()->quick_slot);
    }

    public function test_tower_seeders_populate_items_and_floors_correctly(): void
    {
        $this->seed(TowerItemSeeder::class);
        $this->seed(DungeonFloorSeeder::class);

        // Verify items seeded
        $this->assertDatabaseHas('tower_items', ['code' => 'potion_hp_small']);
        $this->assertDatabaseHas('tower_items', ['code' => 'freeze_scroll']);
        $this->assertDatabaseHas('tower_items', ['code' => 'wooden_wand']);
        $this->assertDatabaseHas('tower_items', ['code' => 'boss_key']);

        // Verify floors seeded
        $floor0 = DungeonFloor::where('floor_number', 0)->first();
        $this->assertNotNull($floor0);
        $this->assertTrue($floor0->isCityHub());

        $floor10 = DungeonFloor::where('floor_number', 10)->first();
        $this->assertNotNull($floor10);
        $this->assertTrue($floor10->isBossFloor());
        $this->assertEquals('The Slime King', $floor10->boss_name);
        $this->assertEquals(800, $floor10->boss_hp);
        $this->assertEquals(4, $floor10->total_camps);
        $this->assertCount(4, $floor10->camps_config);
    }
}
