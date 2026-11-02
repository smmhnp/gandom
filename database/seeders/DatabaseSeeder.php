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

        // Reference food catalog and categories are shared application data;
        // user-owned recipes require an explicit FOOD_SEED_USER_ID selection.
        $this->call(FoodDatabaseSeeder::class);

        $seedUserId = config('food.seed_user_id');
        if (! $seedUserId) {
            $this->command?->warn('Skipping user-owned recipe seeding; set FOOD_SEED_USER_ID to an existing user ID.');

            return;
        }

        $user = User::query()->find($seedUserId);
        if (! $user) {
            throw new RuntimeException('FOOD_SEED_USER_ID must identify an existing account.');
        }

        // Recipes belong to a selected account. Normal db:seed never populates
        // personal stock or meal history with sample data.
        $this->call(RecipeSeeder::class, false, ['user' => $user]);
    }
}
