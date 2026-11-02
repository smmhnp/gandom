<?php

namespace Tests\Unit;

use App\Exceptions\InsufficientInventoryException;
use App\Models\FoodItem;
use App\Models\InventoryItem;
use App\Models\Meal;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\Unit;
use App\Models\User;
use App\Services\MealConsumptionService;
use App\Services\RecipeAvailabilityService;
use Database\Seeders\FoodDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class RecipeAvailabilityAndConsumptionTest extends TestCase
{
    use RefreshDatabase;

    protected RecipeAvailabilityService $availabilityService;
    protected MealConsumptionService $consumptionService;
    protected User $user;
    protected Recipe $recipe;
    protected FoodItem $eggs;
    protected FoodItem $butter;
    protected Unit $piece;
    protected Unit $g;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoodDatabaseSeeder::class);
        $this->availabilityService = app(RecipeAvailabilityService::class);
        $this->consumptionService = app(MealConsumptionService::class);
        $this->user = User::factory()->create();

        $this->eggs = FoodItem::where('slug', 'egg')->firstOrFail();
        $this->butter = FoodItem::where('slug', 'butter')->firstOrFail();
        $this->piece = Unit::where('symbol', 'piece')->firstOrFail();
        $this->g = Unit::where('symbol', 'g')->firstOrFail();

        $this->recipe = Recipe::create([
            'user_id' => $this->user->id,
            'title' => 'Simple Scrambled Eggs',
            'servings' => 2,
            'preparation_time' => 5,
            'cooking_time' => 5,
            'difficulty' => 'easy',
            'instructions' => 'Whisk and fry',
        ]);

        RecipeIngredient::create([
            'recipe_id' => $this->recipe->id,
            'food_item_id' => $this->eggs->id,
            'quantity' => 4.0,
            'unit_id' => $this->piece->id,
            'is_optional' => false,
        ]);

        RecipeIngredient::create([
            'recipe_id' => $this->recipe->id,
            'food_item_id' => $this->butter->id,
            'quantity' => 20.0,
            'unit_id' => $this->g->id,
            'is_optional' => false,
        ]);
    }

    public function test_recipe_is_available_when_stock_is_sufficient(): void
    {
        InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->eggs->id, 'quantity' => 6.0, 'unit_id' => $this->piece->id]);
        InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->butter->id, 'quantity' => 50.0, 'unit_id' => $this->g->id]);

        $result = $this->availabilityService->evaluate($this->recipe, $this->user, 2);

        $this->assertTrue($result->isAvailable);
        $this->assertEquals(100.0, $result->score);
        $this->assertSame('can_cook', $result->status);
        $this->assertSame(0, $result->missingCount);
    }

    public function test_serving_scaling_affects_availability(): void
    {
        InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->eggs->id, 'quantity' => 4.0, 'unit_id' => $this->piece->id]);
        InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->butter->id, 'quantity' => 20.0, 'unit_id' => $this->g->id]);

        $result = $this->availabilityService->evaluate($this->recipe, $this->user, 4);
        $this->assertFalse($result->isAvailable);
        $this->assertSame(2, $result->missingCount);
    }

    public function test_repeated_ingredients_are_aggregated_before_availability_check(): void
    {
        RecipeIngredient::create([
            'recipe_id' => $this->recipe->id, 'food_item_id' => $this->eggs->id,
            'quantity' => 4.0, 'unit_id' => $this->piece->id, 'is_optional' => false,
        ]);
        InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->eggs->id, 'quantity' => 6.0, 'unit_id' => $this->piece->id]);
        InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->butter->id, 'quantity' => 20.0, 'unit_id' => $this->g->id]);

        $result = $this->availabilityService->evaluate($this->recipe, $this->user, 2);

        $this->assertFalse($result->isAvailable);
        $this->assertSame(1, $result->missingCount);
        $this->assertSame($this->eggs->id, $result->missingIngredients[0]['food_item_id']);
    }

    public function test_repeated_ingredient_rows_cannot_consume_the_same_stock_twice(): void
    {
        RecipeIngredient::create([
            'recipe_id' => $this->recipe->id, 'food_item_id' => $this->eggs->id,
            'quantity' => 4.0, 'unit_id' => $this->piece->id, 'is_optional' => false,
        ]);
        $eggs = InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->eggs->id, 'quantity' => 6.0, 'unit_id' => $this->piece->id]);
        $butter = InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->butter->id, 'quantity' => 20.0, 'unit_id' => $this->g->id]);

        try {
            $this->consumptionService->consume($this->user, $this->recipe, 2);
            $this->fail('Insufficient combined stock should reject meal consumption.');
        } catch (InsufficientInventoryException) {
            $this->assertSame(6.0, (float) $eggs->fresh()->quantity);
            $this->assertSame(20.0, (float) $butter->fresh()->quantity);
            $this->assertDatabaseCount('meals', 0);
            $this->assertDatabaseCount('inventory_transactions', 0);
        }
    }

    public function test_mixed_count_units_are_combined_before_availability_check(): void
    {
        $dozen = Unit::where('symbol', 'dozen')->firstOrFail();
        RecipeIngredient::create([
            'recipe_id' => $this->recipe->id, 'food_item_id' => $this->eggs->id,
            'quantity' => 1.0, 'unit_id' => $dozen->id, 'is_optional' => false,
        ]);
        InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->eggs->id, 'quantity' => 15.0, 'unit_id' => $this->piece->id]);
        InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->butter->id, 'quantity' => 20.0, 'unit_id' => $this->g->id]);

        $this->assertFalse($this->availabilityService->evaluate($this->recipe, $this->user, 2)->isAvailable);
    }

    public function test_mixed_compatible_units_are_consumed_as_one_combined_quantity(): void
    {
        $dozen = Unit::where('symbol', 'dozen')->firstOrFail();
        RecipeIngredient::create([
            'recipe_id' => $this->recipe->id, 'food_item_id' => $this->eggs->id,
            'quantity' => 1.0, 'unit_id' => $dozen->id, 'is_optional' => false,
        ]);
        $inventory = InventoryItem::create([
            'user_id' => $this->user->id, 'food_item_id' => $this->eggs->id,
            'quantity' => 16.0, 'unit_id' => $this->piece->id,
        ]);
        InventoryItem::create([
            'user_id' => $this->user->id, 'food_item_id' => $this->butter->id,
            'quantity' => 20.0, 'unit_id' => $this->g->id,
        ]);

        $meal = $this->consumptionService->consume($this->user, $this->recipe, 2);

        $this->assertSame(0.0, (float) $inventory->fresh()->quantity);
        $this->assertSame(2, $meal->items()->count());
        $this->assertDatabaseHas('inventory_transactions', [
            'inventory_item_id' => $inventory->id,
            'previous_quantity' => 16.0,
            'changed_quantity' => -16.0,
            'new_quantity' => 0.0,
            'operation' => 'consume',
        ]);
    }

    public function test_meal_consumption_deducts_inventory_transactionally(): void
    {
        $eggItem = InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->eggs->id, 'quantity' => 10.0, 'unit_id' => $this->piece->id]);
        $butterItem = InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->butter->id, 'quantity' => 100.0, 'unit_id' => $this->g->id]);

        $meal = $this->consumptionService->consume($this->user, $this->recipe, 2, 'breakfast');

        $this->assertInstanceOf(Meal::class, $meal);
        $this->assertSame('breakfast', $meal->meal_type);
        $this->assertCount(2, $meal->items);
        $this->assertSame(6.0, (float) $eggItem->fresh()->quantity);
        $this->assertSame(80.0, (float) $butterItem->fresh()->quantity);
    }

    public function test_insufficient_inventory_throws_without_partial_consumption(): void
    {
        $eggItem = InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->eggs->id, 'quantity' => 2.0, 'unit_id' => $this->piece->id]);
        $butterItem = InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->butter->id, 'quantity' => 20.0, 'unit_id' => $this->g->id]);

        try {
            $this->consumptionService->consume($this->user, $this->recipe, 2);
            $this->fail('Insufficient ingredients must abort meal confirmation.');
        } catch (InsufficientInventoryException) {
            $this->assertSame(2.0, (float) $eggItem->fresh()->quantity);
            $this->assertSame(20.0, (float) $butterItem->fresh()->quantity);
            $this->assertDatabaseCount('meals', 0);
            $this->assertDatabaseCount('inventory_transactions', 0);
        }
    }

    public function test_shortage_override_cannot_create_partial_meal_consumption(): void
    {
        $eggs = InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->eggs->id, 'quantity' => 2.0, 'unit_id' => $this->piece->id]);
        $butter = InventoryItem::create(['user_id' => $this->user->id, 'food_item_id' => $this->butter->id, 'quantity' => 20.0, 'unit_id' => $this->g->id]);

        try {
            $this->consumptionService->consume($this->user, $this->recipe, 2, allowShortage: true);
            $this->fail('Partial meal consumption must remain disabled.');
        } catch (InvalidArgumentException) {
            $this->assertSame(2.0, (float) $eggs->fresh()->quantity);
            $this->assertSame(20.0, (float) $butter->fresh()->quantity);
            $this->assertDatabaseCount('meals', 0);
            $this->assertDatabaseCount('inventory_transactions', 0);
        }
    }
}
