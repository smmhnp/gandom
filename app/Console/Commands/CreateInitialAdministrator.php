<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;

class CreateInitialAdministrator extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Interactively create the first administrator account';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Administrator name'));
        $email = Str::lower(trim((string) $this->ask('Administrator email')));
        $password = (string) $this->secret('Password (at least 12 characters)');
        $confirmation = (string) $this->secret('Confirm password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:12', 'max:255', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        try {
            $user = DB::transaction(function () use ($name, $email, $password): User {
                if (! DB::table('security_locks')->where('id', 1)->lockForUpdate()->first()) {
                    throw new RuntimeException('Administrator state lock row is missing; run database migrations.');
                }

                if (User::withTrashed()->where('role', 'admin')->lockForUpdate()->exists()) {
                    throw new RuntimeException('An administrator already exists; bootstrap is allowed only once.');
                }

                $user = new User;
                $user->name = $name;
                $user->email = $email;
                $user->password = Hash::make($password);
                $user->role = 'admin';
                $user->is_active = true;
                $user->save();

                AuditLog::query()->create([
                    'actor_id' => null,
                    'action' => 'user.bootstrap_admin_created',
                    'subject_type' => User::class,
                    'subject_id' => (string) $user->getKey(),
                    'before' => null,
                    'after' => [
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->role,
                        'is_active' => (bool) $user->is_active,
                    ],
                    'created_at' => now(),
                ]);

                return $user;
            }, attempts: 3);
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("Initial administrator created for {$user->email}.");

        return self::SUCCESS;
    }
}
