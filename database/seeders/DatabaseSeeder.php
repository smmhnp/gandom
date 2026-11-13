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

        // Reference catalog and categories are shared. In local/testing, recipes
        // default to the fixed development admin; other owners must be explicit.
        $this->call(FoodDatabaseSeeder::class);

        $seedUserId = config('food.seed_user_id');
        if (! $seedUserId && app()->environment(['local', 'testing'])) {
            $seedUserId = User::query()
                ->where('email', 'admin@gandom.local')
                ->where('role', 'admin')
                ->where('is_active', true)
                ->value('id');

            if (! $seedUserId) {
                $seedUserId = User::query()
                    ->where('role', 'admin')
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->value('id');
            }
        }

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
