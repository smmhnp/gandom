<?php

namespace Tests\Unit;

use App\Models\FoodItem;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\Unit;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\InventoryTransactionService;
use App\Services\UnitConversionService;
use Database\Seeders\FoodDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    protected InventoryService $inventoryService;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoodDatabaseSeeder::class);
        $this->inventoryService = app(InventoryService::class);
        $this->user = User::factory()->create();
    }

    public function test_add_new_inventory_item_creates_record_and_audit_transaction(): void
    {
        $rice = FoodItem::where('slug', 'rice')->firstOrFail();
        $kg = Unit::where('symbol', 'kg')->firstOrFail();

        $item = $this->inventoryService->addOrIncrease(
            user: $this->user,
            foodItemId: $rice->id,
            quantity: 5.0,
            unitId: $kg->id,
            minQuantity: 1.0,
            expirationDate: now()->addDays(30)->toDateString(),
            notes: 'Pantry top shelf'
        );

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'user_id' => $this->user->id,
            'food_item_id' => $rice->id,
            'quantity' => 5.0,
            'unit_id' => $kg->id,
        ]);

        $this->assertDatabaseHas('inventory_transactions', [
            'user_id' => $this->user->id,
            'food_item_id' => $rice->id,
            'operation' => 'manual_add',
            'previous_quantity' => 0.0,
            'changed_quantity' => 5.0,
            'new_quantity' => 5.0,
        ]);
    }

    public function test_adjust_quantity_increase_and_decrease(): void
    {
        $eggs = FoodItem::where('slug', 'egg')->firstOrFail();
        $piece = Unit::where('symbol', 'piece')->firstOrFail();

        $item = $this->inventoryService->addOrIncrease(
            user: $this->user,
            foodItemId: $eggs->id,
            quantity: 12.0,
            unitId: $piece->id
        );

        // Increase by 6
        $updated = $this->inventoryService->increaseQuantity($item, 6.0, reason: 'Bought extra box');
        $this->assertEquals(18.0, (float)$updated->quantity);

        // Decrease by 4
        $updated = $this->inventoryService->decreaseQuantity($updated, 4.0, reason: 'Used for baking');
        $this->assertEquals(14.0, (float)$updated->quantity);

        // Check transactions
        $transactions = InventoryTransaction::where('inventory_item_id', $item->id)->get();
        $this->assertCount(3, $transactions); // 1 manual_add + 1 increase + 1 decrease
    }

    public function test_duplicate_service_additions_reuse_one_inventory_record(): void
    {
        $rice = FoodItem::where('slug', 'rice')->firstOrFail();
        $kg = Unit::where('symbol', 'kg')->firstOrFail();

        $this->inventoryService->addOrIncrease($this->user, $rice->id, 0.1, $kg->id);
        $item = $this->inventoryService->addOrIncrease($this->user, $rice->id, 0.2, $kg->id);

        $this->assertDatabaseCount('inventory_items', 1);
        $this->assertSame(0.3, (float) $item->fresh()->quantity);
        $this->assertDatabaseCount('inventory_transactions', 2);
    }

    public function test_converted_inventory_amounts_are_rounded_to_storage_precision(): void
    {
        $apple = FoodItem::where('slug', 'apple')->firstOrFail();
        $piece = Unit::where('symbol', 'piece')->firstOrFail();
        $gram = Unit::where('symbol', 'g')->firstOrFail();

        $item = $this->inventoryService->addOrIncrease($this->user, $apple->id, 1.0, $piece->id);
        $item = $this->inventoryService->addOrIncrease($this->user, $apple->id, 1.0, $gram->id);

        $this->assertSame(1.0056, (float) $item->fresh()->quantity);
        $this->assertDatabaseHas('inventory_transactions', [
            'inventory_item_id' => $item->id,
            'changed_quantity' => 0.0056,
            'new_quantity' => 1.0056,
            'operation' => 'increase',
        ]);

        try {
            $this->inventoryService->addOrIncrease($this->user, $apple->id, 0.001, $gram->id);
            $this->fail('Amounts below the persisted precision must not silently become no-ops.');
        } catch (InvalidArgumentException) {
            $this->assertSame(1.0056, (float) $item->fresh()->quantity);
            $this->assertDatabaseCount('inventory_transactions', 2);
        }
    }

    public function test_inventory_and_transaction_roll_back_together_when_history_write_fails(): void
    {
        $rice = FoodItem::where('slug', 'rice')->firstOrFail();
        $kg = Unit::where('symbol', 'kg')->firstOrFail();
        $transactionService = Mockery::mock(InventoryTransactionService::class);
        $transactionService->shouldReceive('log')->once()->andThrow(new RuntimeException('simulated log failure'));
        $service = new InventoryService(app(UnitConversionService::class), $transactionService);

        try {
            $service->addOrIncrease($this->user, $rice->id, 2.0, $kg->id);
            $this->fail('Failed history writes must abort the inventory mutation.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('inventory_items', 0);
            $this->assertDatabaseCount('inventory_transactions', 0);
        }
    }

    public function test_negative_inventory_is_rejected_at_the_model_boundary(): void
    {
        $rice = FoodItem::where('slug', 'rice')->firstOrFail();
        $kg = Unit::where('symbol', 'kg')->firstOrFail();

        $this->expectException(InvalidArgumentException::class);
        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $rice->id,
            'quantity' => -1,
            'unit_id' => $kg->id,
        ]);
    }

    public function test_low_stock_and_expiration_helpers(): void
    {
        $garlic = FoodItem::where('slug', 'garlic')->firstOrFail();
        $piece = Unit::where('symbol', 'piece')->firstOrFail();

        $item = InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $garlic->id,
            'quantity' => 1.0,
            'unit_id' => $piece->id,
            'minimum_quantity' => 3.0, // Alert threshold higher than quantity
            'expiration_date' => now()->addDays(2),
        ]);

        $this->assertTrue($item->isLowStock());
        $this->assertTrue($item->isExpiringSoon(5));
        $this->assertFalse($item->isExpired());
        $this->assertSame(2, $item->daysUntilExpiration());
        $this->assertIsInt($item->daysUntilExpiration());

        // Expired item
        $item->expiration_date = now()->subDay();
        $item->save();
        $this->assertTrue($item->isExpired());
        $this->assertSame(-1, $item->daysUntilExpiration());
        $this->assertIsInt($item->daysUntilExpiration());
    }
}
