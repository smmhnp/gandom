<?php

namespace Tests\Feature;

use App\Models\FoodItem;
use App\Models\InventoryItem;
use App\Models\Recipe;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\FoodDatabaseSeeder;
use Database\Seeders\RecipeSeeder;
use Database\Seeders\UserAndInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KitchenWorkflowFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            FoodDatabaseSeeder::class,
            RecipeSeeder::class,
            UserAndInventorySeeder::class,
        ]);
        $this->user = User::where('email', 'demo@kitchen.test')->firstOrFail();
    }

    public function test_dashboard_renders_stats_and_suggestions(): void
    {
        $response = $this->actingAs($this->user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Kitchen Overview');
        $response->assertSee('Can Cook');
        $response->assertSee('Suggestions');
    }

    public function test_inventory_crud_and_adjust(): void
    {
        $bellPepper = FoodItem::where('name', 'Bell Pepper')->firstOrFail();
        $piece = Unit::where('symbol', 'piece')->firstOrFail();

        // 1. Add new inventory item
        $res = $this->actingAs($this->user)->post('/inventory', [
            'food_item_id' => $bellPepper->id,
            'quantity' => 2,
            'unit_id' => $piece->id,
            'minimum_quantity' => 1,
            'expiration_date' => now()->addDays(10)->toDateString(),
            'notes' => 'Crisp peppers',
        ]);
        $res->assertRedirect('/inventory');

        $item = InventoryItem::where('user_id', $this->user->id)
            ->where('food_item_id', $bellPepper->id)
            ->firstOrFail();
        $this->assertEquals(2.0, (float)$item->quantity);

        // 2. Adjust (+1)
        $this->actingAs($this->user)->post("/inventory/{$item->id}/adjust", [
            'action' => 'increase',
            'amount' => 1,
        ]);
        $item->refresh();
        $this->assertEquals(3.0, (float)$item->quantity);

        // 3. Adjust (-1)
        $this->actingAs($this->user)->post("/inventory/{$item->id}/adjust", [
            'action' => 'decrease',
            'amount' => 1,
        ]);
        $item->refresh();
        $this->assertEquals(2.0, (float)$item->quantity);

        // 4. Update
        $this->actingAs($this->user)->put("/inventory/{$item->id}", [
            'quantity' => 5,
            'unit_id' => $piece->id,
            'minimum_quantity' => 2,
        ]);
        $item->refresh();
        $this->assertEquals(5.0, (float)$item->quantity);
    }

    public function test_recipe_lifecycle_and_cloning(): void
    {
        $recipe = Recipe::where('user_id', $this->user->id)->firstOrFail();

        // 1. View Recipe with 4 servings
        $res = $this->actingAs($this->user)->get("/recipes/{$recipe->id}?servings=4");
        $res->assertStatus(200);
        $res->assertSee($recipe->title);

        // 2. Clone Recipe
        $cloneRes = $this->actingAs($this->user)->post("/recipes/{$recipe->id}/clone");
        $cloneRes->assertRedirect();

        $this->assertDatabaseHas('recipes', [
            'user_id' => $this->user->id,
            'title' => $recipe->title . ' (Copy)',
        ]);
    }

    public function test_confirm_screen_and_meal_consumption(): void
    {
        $recipe = Recipe::where('user_id', $this->user->id)->firstOrFail();

        // 1. View Confirmation screen
        $res = $this->actingAs($this->user)->get("/recipes/{$recipe->id}/cook?servings=2");
        $res->assertStatus(200);
        $res->assertSee('Confirm');
        $res->assertSee('Cook Meal');

        // 2. Cook and deduct
        $consumeRes = $this->actingAs($this->user)->post("/recipes/{$recipe->id}/cook", [
            'recipe_id' => $recipe->id,
            'servings' => 2,
            'meal_type' => 'dinner',
            'allow_shortage' => 1,
            'notes' => 'Feature test cook',
        ]);

        $consumeRes->assertRedirect(route('meals.history'));

        $this->assertDatabaseHas('meals', [
            'user_id' => $this->user->id,
            'recipe_id' => $recipe->id,
            'servings' => 2,
            'meal_type' => 'dinner',
        ]);
    }

    public function test_multi_tenant_isolation(): void
    {
        $otherUser = User::factory()->create();

        // Create inventory item for otherUser
        $food = FoodItem::first();
        $otherItem = InventoryItem::create([
            'user_id' => $otherUser->id,
            'food_item_id' => $food->id,
            'quantity' => 10,
            'unit_id' => $food->default_unit_id,
        ]);

        // Demo user tries to edit or adjust otherUser's inventory item -> 403 Forbidden!
        $res = $this->actingAs($this->user)->get("/inventory/{$otherItem->id}/edit");
        $res->assertStatus(403);

        $res = $this->actingAs($this->user)->post("/inventory/{$otherItem->id}/adjust", [
            'action' => 'decrease',
            'amount' => 5,
        ]);
        $res->assertStatus(403);
    }
}
