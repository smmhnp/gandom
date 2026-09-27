<?php

namespace Tests\Feature;

use Database\Seeders\FoodDatabaseSeeder;
use Database\Seeders\RecipeSeeder;
use Database\Seeders\UserAndInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->seed([
            FoodDatabaseSeeder::class,
            RecipeSeeder::class,
            UserAndInventorySeeder::class,
        ]);

        $response = $this->get('/login');
        $response->assertStatus(200);

        $response = $this->get('/dashboard');
        $response->assertStatus(200);
    }
}
