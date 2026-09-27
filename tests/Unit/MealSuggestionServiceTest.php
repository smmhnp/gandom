<?php

namespace Tests\Unit;

use App\Models\FoodItem;
use App\Models\InventoryItem;
use App\Models\Meal;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\Unit;
use App\Models\User;
use App\Services\MealSuggestionService;
use Database\Seeders\FoodDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MealSuggestionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected MealSuggestionService $suggestionService;
    protected User $user;
    protected Recipe $recipeA;
    protected Recipe $recipeB;
    protected FoodItem $eggs;
    protected FoodItem $milk;
    protected FoodItem $oats;
    protected Unit $piece;
    protected Unit $l;
    protected Unit $g;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoodDatabaseSeeder::class);
        $this->suggestionService = app(MealSuggestionService::class);
        $this->user = User::factory()->create();

        $this->eggs = FoodItem::where('name', 'Eggs')->firstOrFail();
        $this->milk = FoodItem::where('name', 'Milk')->firstOrFail();
        $this->oats = FoodItem::where('name', 'Rolled Oats')->firstOrFail();
        $this->piece = Unit::where('symbol', 'piece')->firstOrFail();
        $this->l = Unit::where('symbol', 'l')->firstOrFail();
        $this->g = Unit::where('symbol', 'g')->firstOrFail();

        // Recipe A: Scrambled eggs (2 eggs)
        $this->recipeA = Recipe::create([
            'user_id' => $this->user->id,
            'title' => 'Scrambled Eggs',
            'servings' => 1,
            'preparation_time' => 5,
            'cooking_time' => 5,
            'difficulty' => 'easy',
            'instructions' => 'Cook eggs',
        ]);
        RecipeIngredient::create([
            'recipe_id' => $this->recipeA->id,
            'food_item_id' => $this->eggs->id,
            'quantity' => 2,
            'unit_id' => $this->piece->id,
            'is_optional' => false,
        ]);

        // Recipe B: Oatmeal (100g oats + 0.2L milk)
        $this->recipeB = Recipe::create([
            'user_id' => $this->user->id,
            'title' => 'Morning Oatmeal',
            'servings' => 1,
            'preparation_time' => 2,
            'cooking_time' => 5,
            'difficulty' => 'easy',
            'instructions' => 'Boil oats with milk',
        ]);
        RecipeIngredient::create([
            'recipe_id' => $this->recipeB->id,
            'food_item_id' => $this->oats->id,
            'quantity' => 100,
            'unit_id' => $this->g->id,
            'is_optional' => false,
        ]);
        RecipeIngredient::create([
            'recipe_id' => $this->recipeB->id,
            'food_item_id' => $this->milk->id,
            'quantity' => 0.2,
            'unit_id' => $this->l->id,
            'is_optional' => false,
        ]);
    }

    public function test_can_cook_and_almost_available_categorization(): void
    {
        // Add only eggs (recipe A can cook, recipe B missing oats and milk)
        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->eggs->id,
            'quantity' => 6,
            'unit_id' => $this->piece->id,
        ]);

        // Add only milk (recipe B has milk, but missing oats -> almost available!)
        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->milk->id,
            'quantity' => 1.0,
            'unit_id' => $this->l->id,
        ]);

        $suggestions = $this->suggestionService->getSuggestions($this->user);

        // Recipe A should be in can_cook
        $canCookTitles = array_map(fn($s) => $s['recipe']->title, $suggestions['can_cook']);
        $this->assertContains('Scrambled Eggs', $canCookTitles);

        // Recipe B should be in almost_available (missing oats)
        $almostTitles = array_map(fn($s) => $s['recipe']->title, $suggestions['almost_available']);
        $this->assertContains('Morning Oatmeal', $almostTitles);
    }

    public function test_recent_meal_penalty_demotes_recently_eaten_recipe(): void
    {
        // Stock everything for both recipes
        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->eggs->id,
            'quantity' => 6,
            'unit_id' => $this->piece->id,
        ]);
        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->oats->id,
            'quantity' => 500,
            'unit_id' => $this->g->id,
        ]);
        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->milk->id,
            'quantity' => 1.0,
            'unit_id' => $this->l->id,
        ]);

        // Record that Scrambled Eggs was eaten 3 hours ago
        Meal::create([
            'user_id' => $this->user->id,
            'recipe_id' => $this->recipeA->id,
            'recipe_name_snapshot' => $this->recipeA->title,
            'servings' => 1,
            'meal_type' => 'breakfast',
            'eaten_at' => now()->subHours(3),
        ]);

        $suggestions = $this->suggestionService->getSuggestions($this->user);

        $this->assertCount(2, $suggestions['can_cook']);

        // First item should be Morning Oatmeal because Scrambled Eggs has -50 penalty!
        $this->assertEquals('Morning Oatmeal', $suggestions['can_cook'][0]['recipe']->title);
        $this->assertEquals('Scrambled Eggs', $suggestions['can_cook'][1]['recipe']->title);

        $this->assertEquals(50, $suggestions['can_cook'][1]['penalty']);
        $this->assertTrue($suggestions['can_cook'][0]['priority_score'] > $suggestions['can_cook'][1]['priority_score']);
    }

    public function test_expiring_soon_ingredient_bonus_boosts_priority(): void
    {
        // Stock both recipes
        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->eggs->id,
            'quantity' => 6,
            'unit_id' => $this->piece->id,
            'expiration_date' => now()->addDays(60), // Not expiring soon
        ]);
        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->oats->id,
            'quantity' => 500,
            'unit_id' => $this->g->id,
            'expiration_date' => now()->addDays(60),
        ]);
        // Milk expires in 2 days!
        InventoryItem::create([
            'user_id' => $this->user->id,
            'food_item_id' => $this->milk->id,
            'quantity' => 1.0,
            'unit_id' => $this->l->id,
            'expiration_date' => now()->addDays(2),
        ]);

        $suggestions = $this->suggestionService->getSuggestions($this->user);

        // Morning Oatmeal uses expiring milk, so it receives +25 points boost
        $this->assertEquals('Morning Oatmeal', $suggestions['can_cook'][0]['recipe']->title);
        $this->assertTrue($suggestions['can_cook'][0]['uses_expiring']);
    }
}
