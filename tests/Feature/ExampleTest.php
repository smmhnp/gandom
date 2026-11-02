<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\FoodDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_and_authenticated_dashboard_renders(): void
    {
        $this->seed(FoodDatabaseSeeder::class);

        $this->get('/login')->assertOk();
        $this->get('/dashboard')->assertRedirect(route('login'));

        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();
    }
}
