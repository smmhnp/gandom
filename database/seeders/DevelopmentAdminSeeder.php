<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DevelopmentAdminSeeder extends Seeder
{
    private const EMAIL = 'admin@gandom.local';
    private const PASSWORD = 'zxcv1234';

    public function run(): void
    {
        // This convenience account must never be created in a production environment.
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        DB::transaction(function (): void {
            if (! DB::table('security_locks')->where('id', 1)->lockForUpdate()->first()) {
                throw new RuntimeException('Administrator state lock row is missing; run database migrations.');
            }

            if (User::withTrashed()->where('role', 'admin')->lockForUpdate()->exists()) {
                return;
            }

            $admin = new User;
            $admin->name = 'مدیر گندم';
            $admin->email = self::EMAIL;
            $admin->password = Hash::make(self::PASSWORD);
            $admin->role = 'admin';
            $admin->is_active = true;
            $admin->save();

            AuditLog::query()->create([
                'actor_id' => null,
                'action' => 'user.bootstrap_admin_seeded',
                'subject_type' => User::class,
                'subject_id' => (string) $admin->getKey(),
                'before' => null,
                'after' => [
                    'name' => $admin->name,
                    'email' => $admin->email,
                    'role' => $admin->role,
                    'is_active' => (bool) $admin->is_active,
                ],
                'created_at' => now(),
            ]);
        }, attempts: 3);
    }
}
