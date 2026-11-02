<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Local/testing convenience only; this seeder refuses every other environment.
        $this->call(DevelopmentAdminSeeder::class);

        // Reference food/unit data is safe for every environment. User-owned demo
        // recipes and inventory require an explicit FOOD_SEED_USER_ID selection.
        $this->call(FoodDatabaseSeeder::class);

        $seedUserId = config('food.seed_user_id');
        if (! $seedUserId) {
            return;
        }

        $user = User::query()->find($seedUserId);
        if (! $user) {
            throw new RuntimeException('FOOD_SEED_USER_ID must identify an existing account.');
        }

        $this->call(RecipeSeeder::class, false, ['user' => $user]);
        $this->call(UserAndInventorySeeder::class, false, ['user' => $user]);
    }
}
