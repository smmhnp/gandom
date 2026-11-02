<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountDataIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_enforces_unique_user_email(): void
    {
        User::factory()->create(['email' => 'unique@example.test']);

        $this->expectException(QueryException::class);
        User::factory()->create(['email' => 'unique@example.test']);
    }

    public function test_user_deletion_preserves_audit_history_and_detaches_actor_and_sessions(): void
    {
        $user = User::factory()->create();
        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'test.record',
            'subject_type' => User::class,
            'subject_id' => (string) $user->id,
            'before' => ['role' => 'user'],
            'after' => null,
            'created_at' => now(),
        ]);
        DB::table('sessions')->insert([
            'id' => 'session-for-account',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '[]',
            'last_activity' => time(),
        ]);

        $user->delete();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'test.record',
            'subject_id' => (string) $user->id,
            'actor_id' => null,
        ]);
        $this->assertDatabaseHas('sessions', ['id' => 'session-for-account', 'user_id' => null]);
    }
}
