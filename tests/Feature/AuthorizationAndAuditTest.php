<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DevelopmentAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthorizationAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_regular_users_cannot_read_or_mutate_user_management(): void
    {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $this->actingAs($actor);

        $this->get('/users')->assertForbidden();
        $this->post('/users', [
            'name' => 'Escalated', 'email' => 'escalate@example.test',
            'password' => 'A-secure-password-123', 'password_confirmation' => 'A-secure-password-123',
            'role' => 'admin', 'is_active' => true,
        ])->assertForbidden();
        $this->put("/users/{$target->id}", [
            'name' => $target->name, 'email' => $target->email, 'role' => 'admin', 'is_active' => true,
        ])->assertForbidden();
        $this->post("/users/{$target->id}/toggle-active", ['is_active' => false])->assertForbidden();
        $this->delete("/users/{$target->id}")->assertForbidden();
        $this->get(route('admin.audit-logs.index'))->assertForbidden();

        $this->assertSame('user', $target->fresh()->role);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_administrator_can_create_update_activate_and_soft_delete_users_with_audit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->postJson('/users', [
            'name' => 'Managed User',
            'email' => 'managed@example.test',
            'password' => 'Unique-Password-93!Strong',
            'password_confirmation' => 'Unique-Password-93!Strong',
            'role' => 'chef',
            'is_active' => true,
        ])->assertCreated()->assertJsonPath('user.role', 'chef');

        $target = User::query()->where('email', 'managed@example.test')->firstOrFail();
        $this->putJson("/users/{$target->id}", [
            'name' => $target->name,
            'email' => $target->email,
            'role' => 'admin',
            'is_active' => false,
        ])->assertOk();
        $this->assertSame('admin', $target->fresh()->role);
        $this->assertFalse($target->fresh()->is_active);

        $this->post("/users/{$target->id}/toggle-active", ['is_active' => true])
            ->assertOk()->assertJsonPath('is_active', true);
        $this->assertSame(2, $target->fresh()->auth_version);

        $this->deleteJson("/users/{$target->id}")->assertOk();
        $this->assertSoftDeleted('users', ['id' => $target->id]);

        $actions = AuditLog::query()->where('subject_id', (string) $target->id)->pluck('action')->all();
        $this->assertContains('user.created', $actions);
        $this->assertContains('user.role_changed', $actions);
        $this->assertContains('user.deactivated', $actions);
        $this->assertContains('user.activated', $actions);
        $this->assertContains('user.deleted', $actions);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'user.deleted',
            'subject_id' => (string) $target->id,
        ]);
    }

    public function test_regular_administrator_cannot_modify_own_access_or_delete_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->put("/users/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'user',
            'is_active' => true,
        ])->assertUnprocessable();
        $this->post("/users/{$admin->id}/toggle-active", ['is_active' => false])->assertUnprocessable();
        $this->delete("/users/{$admin->id}")->assertForbidden();

        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_last_active_administrator_cannot_be_demoted_deactivated_or_deleted(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin);

        $this->putJson("/users/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'user', 'is_active' => true,
        ])->assertUnprocessable();
        $this->postJson("/users/{$admin->id}/toggle-active", ['is_active' => false])->assertUnprocessable();
        $this->deleteJson("/users/{$admin->id}")->assertForbidden();

        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertTrue($admin->fresh()->is_active);
        $this->assertSame(1, User::query()->where('role', 'admin')->where('is_active', true)->count());
    }

    public function test_admin_cannot_remove_another_admin_when_only_two_active_admins_remain(): void
    {
        $actor = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create(['role' => 'admin']);
        $thirdAdmin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($actor);

        $this->putJson("/users/{$thirdAdmin->id}", [
            'name' => $thirdAdmin->name,
            'email' => $thirdAdmin->email,
            'role' => 'user',
            'is_active' => true,
        ])->assertOk();

        $this->putJson("/users/{$target->id}", [
            'name' => $target->name,
            'email' => $target->email,
            'role' => 'admin',
            'is_active' => false,
        ])->assertUnprocessable();
        $this->deleteJson("/users/{$target->id}")->assertUnprocessable();

        $this->assertSame('admin', $target->fresh()->role);
        $this->assertTrue($target->fresh()->is_active);
        $this->assertSame(2, User::query()->where('role', 'admin')->where('is_active', true)->count());
    }

    public function test_database_seeder_adds_recipes_for_selected_user_without_sample_inventory(): void
    {
        $owner = User::factory()->create();
        config(['food.seed_user_id' => $owner->id]);

        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, User::findOrFail($owner->id)->recipes()->count());
        $this->assertDatabaseCount('inventory_items', 0);
        $this->assertDatabaseCount('inventory_transactions', 0);
        $this->assertDatabaseCount('meals', 0);
    }

    public function test_local_database_seeder_adds_recipes_to_the_fixed_development_admin(): void
    {
        config(['food.seed_user_id' => null]);

        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@gandom.local')->firstOrFail();
        $recipeCount = $admin->recipes()->count();
        $this->assertGreaterThan(0, $recipeCount);
        $this->assertDatabaseCount('inventory_items', 0);
        $this->assertGreaterThan(0, \App\Models\FoodCategory::query()->count());

        $this->seed(DatabaseSeeder::class);
        $this->assertSame($recipeCount, $admin->recipes()->count());
    }

    public function test_production_database_seeder_requires_an_explicit_recipe_owner(): void
    {
        $this->app['env'] = 'production';
        config(['food.seed_user_id' => null]);

        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('recipes', 0);
        $this->assertDatabaseCount('inventory_items', 0);
    }

    public function test_local_seeder_creates_a_fixed_admin_only_when_no_admin_exists(): void
    {
        $this->seed(DevelopmentAdminSeeder::class);

        $admin = User::query()->where('email', 'admin@gandom.local')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
        $this->assertTrue(Hash::check('zxcv1234', $admin->password));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.bootstrap_admin_seeded',
            'subject_id' => (string) $admin->id,
        ]);

        $this->seed(DevelopmentAdminSeeder::class);
        $this->assertSame(1, User::query()->where('role', 'admin')->count());
    }

    public function test_fixed_admin_seeder_does_nothing_outside_local_or_testing(): void
    {
        $this->app['env'] = 'production';
        $this->seed(DevelopmentAdminSeeder::class);

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_bootstrap_command_creates_one_admin_and_refuses_a_second(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Administrator name', 'Initial Admin')
            ->expectsQuestion('Administrator email', 'initial@example.test')
            ->expectsQuestion('Password (at least 12 characters)', 'Long-unique-password-993!')
            ->expectsQuestion('Confirm password', 'Long-unique-password-993!')
            ->assertExitCode(0);

        $admin = User::query()->where('email', 'initial@example.test')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue(password_verify('Long-unique-password-993!', $admin->password));
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => null,
            'action' => 'user.bootstrap_admin_created',
            'subject_id' => (string) $admin->id,
        ]);

        $this->artisan('app:create-admin')
            ->expectsQuestion('Administrator name', 'Second Admin')
            ->expectsQuestion('Administrator email', 'second@example.test')
            ->expectsQuestion('Password (at least 12 characters)', 'Another-password-883!')
            ->expectsQuestion('Confirm password', 'Another-password-883!')
            ->assertExitCode(1);

        $this->assertSame(1, User::query()->where('role', 'admin')->count());
    }

    public function test_audit_trail_is_read_only_and_survives_account_soft_deletion(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create();
        $this->actingAs($admin);

        $this->deleteJson("/users/{$target->id}")->assertOk();
        $log = AuditLog::query()->where('subject_id', (string) $target->id)->firstOrFail();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame('user.deleted', $log->action);
        $this->assertDatabaseHas('users', ['id' => $target->id]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'user.created', 'subject_id' => (string) $target->id]);
        $this->assertSame(404, $this->putJson('/admin/audit-logs/1', ['action' => 'tampered'])->status());
    }
}
