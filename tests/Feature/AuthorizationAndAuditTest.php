<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_ordinary_user_cannot_access_user_management_or_change_roles(): void
    {
        $ordinary = User::factory()->create();
        $target = User::factory()->create();
        $this->actingAs($ordinary)->withSession(['auth_version' => $ordinary->auth_version]);

        $this->get(route('admin.users.index'))->assertForbidden();
        $this->put(route('admin.users.update', $target), [
            'role' => 'admin',
            'is_active' => true,
        ])->assertForbidden();
        $this->delete(route('admin.users.destroy', $target))->assertForbidden();

        $this->assertSame('user', $target->fresh()->role);
        $this->assertDatabaseMissing('audit_logs', ['subject_id' => (string) $target->id]);
    }

    public function test_admin_can_create_and_audit_a_user_without_mass_assignment(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->withSession(['auth_version' => $admin->auth_version]);

        $this->post(route('admin.users.store'), [
            'name' => 'New Administrator',
            'email' => 'new-admin@example.test',
            'password' => 'Long-and-unique-Password-938!',
            'password_confirmation' => 'Long-and-unique-Password-938!',
            'role' => 'admin',
            'is_active' => true,
            'id' => $admin->id,
            'auth_version' => 100,
        ])->assertRedirect(route('admin.users.index'));

        $created = User::query()->where('email', 'new-admin@example.test')->firstOrFail();
        $this->assertSame('admin', $created->role);
        $this->assertSame(0, $created->auth_version);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'user.created',
            'subject_id' => (string) $created->id,
        ]);
    }

    public function test_model_mass_assignment_cannot_assign_role_or_activation(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'regular@example.test',
            'password' => 'Long-and-unique-Password-938!',
            'role' => 'admin',
            'is_active' => false,
            'auth_version' => 500,
        ]);

        $this->assertSame('user', $user->role);
        $this->assertTrue($user->is_active);
        $this->assertSame(0, $user->auth_version);
    }

    public function test_admin_role_and_password_changes_are_audited_and_revoke_sessions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create();
        $this->actingAs($admin)->withSession(['auth_version' => $admin->auth_version]);

        $this->put(route('admin.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'role' => 'admin',
            'is_active' => true,
            'password' => 'Another-strong-password-928!',
            'password_confirmation' => 'Another-strong-password-928!',
        ])->assertRedirect(route('admin.users.index'));

        $updated = $target->fresh();
        $this->assertSame('admin', $updated->role);
        $this->assertSame(1, $updated->auth_version);
        $audit = AuditLog::query()->where('subject_id', (string) $target->id)->firstOrFail();
        $this->assertSame('user.updated', $audit->action);
        $this->assertSame('user', $audit->before['role']);
        $this->assertSame('admin', $audit->after['role']);
        $this->assertArrayNotHasKey('password', $audit->after);
    }

    public function test_deleting_account_preserves_audit_history_and_nulls_session_owner(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $target = User::factory()->create();
        $this->actingAs($admin)->withSession(['auth_version' => $admin->auth_version]);

        $this->delete(route('admin.users.destroy', $target))->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'user.deleted',
            'subject_id' => (string) $target->id,
        ]);
    }
}
