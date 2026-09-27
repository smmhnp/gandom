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

        $this->eggs = FoodItem::where('name', 'Eggs')->firstOrFail();
        $this->butter = FoodItem::where('name', 'Butter')->firstOrFail();
        $this->piece = Unit::where('symbol', 'piece')->firstOrFail();
        $this->g = Unit::where('symbol', 'g')->firstOrFail();

        // Create base recipe for 2 servings: 4 eggs, 20g butter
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
        // Add 6 eggs and 50g butter
        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->eggs->id,
            'quantity' => 6.0,
            'unit_id' => $this->piece->id,
        ]);

        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->butter->id,
            'quantity' => 50.0,
            'unit_id' => $this->g->id,
        ]);

        $result = $this->availabilityService->evaluate($this->recipe, $this->user, 2);

        $this->assertTrue($result->isAvailable);
        $this->assertEquals(100.0, $result->score);
        $this->assertEquals('can_cook', $result->status);
        $this->assertEquals(0, $result->missingCount);
    }

    public function test_serving_scaling_affects_availability(): void
    {
        // 4 eggs, 20g butter (sufficient for 2 servings, but NOT for 4 servings)
        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->eggs->id,
            'quantity' => 4.0,
            'unit_id' => $this->piece->id,
        ]);

        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->butter->id,
            'quantity' => 20.0,
            'unit_id' => $this->g->id,
        ]);

        // 2 servings -> 100% available
        $res2 = $this->availabilityService->evaluate($this->recipe, $this->user, 2);
        $this->assertTrue($res2->isAvailable);

        // 4 servings -> requires 8 eggs and 40g butter (shortage!)
        $res4 = $this->availabilityService->evaluate($this->recipe, $this->user, 4);
        $this->assertFalse($res4->isAvailable);
        $this->assertCount(2, $res4->missingIngredients);
    }

    public function test_meal_consumption_deducts_inventory_transactionally(): void
    {
        $eggItem = InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->eggs->id,
            'quantity' => 10.0,
            'unit_id' => $this->piece->id,
        ]);

        $butterItem = InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->butter->id,
            'quantity' => 100.0,
            'unit_id' => $this->g->id,
        ]);

        $meal = $this->consumptionService->consume(
            user: $this->user,
            recipe: $this->recipe,
            servings: 2,
            mealType: 'breakfast',
            notes: 'Quick breakfast test'
        );

        $this->assertInstanceOf(Meal::class, $meal);
        $this->assertEquals('breakfast', $meal->meal_type);
        $this->assertCount(2, $meal->items);

        // Verify stock deducted
        $eggItem->refresh();
        $this->assertEquals(6.0, (float)$eggItem->quantity); // 10 - 4 = 6

        $butterItem->refresh();
        $this->assertEquals(80.0, (float)$butterItem->quantity); // 100 - 20 = 80
    }

    public function test_insufficient_inventory_throws_exception_unless_allowed(): void
    {
        // Only 2 eggs (recipe needs 4)
        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->eggs->id,
            'quantity' => 2.0,
            'unit_id' => $this->piece->id,
        ]);

        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->butter->id,
            'quantity' => 20.0,
            'unit_id' => $this->g->id,
        ]);

        // Attempt consume without shortage override
        $this->expectException(InsufficientInventoryException::class);
        $this->consumptionService->consume(
            user: $this->user,
            recipe: $this->recipe,
            servings: 2,
            mealType: 'breakfast',
            allowShortage: false
        );
    }
}
