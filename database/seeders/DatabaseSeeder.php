<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Ensure Chef Alice user exists
        $user = User::findOrCreateDemoUser();

        // 2. Seed Foods, Units, and Categories
        $this->call(FoodDatabaseSeeder::class);

        // 3. Seed Realistic Recipes for Chef Alice
        $this->call(RecipeSeeder::class, false, ['user' => $user]);

        // 4. Seed Starting Inventory & Past Meals
        $this->call(UserAndInventorySeeder::class);
    }
}
