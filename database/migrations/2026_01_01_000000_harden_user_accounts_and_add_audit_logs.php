<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            $missingUserColumns = [];
            if (! Schema::hasColumn('users', 'role')) {
                $missingUserColumns[] = ['role', fn (Blueprint $table) => $table->enum('role', ['user', 'admin'])->default('user')->index()];
            }
            if (! Schema::hasColumn('users', 'is_active')) {
                $missingUserColumns[] = ['is_active', fn (Blueprint $table) => $table->boolean('is_active')->default(true)->index()];
            }
            if (! Schema::hasColumn('users', 'auth_version')) {
                $missingUserColumns[] = ['auth_version', fn (Blueprint $table) => $table->unsignedInteger('auth_version')->default(0)];
            }

            if ($missingUserColumns !== []) {
                Schema::table('users', function (Blueprint $table) use ($missingUserColumns): void {
                    foreach ($missingUserColumns as [, $addColumn]) {
                        $addColumn($table);
                    }
                });
            }
        }

        if (Schema::hasTable('sessions')) {
            $foreignKeys = Schema::getForeignKeys('sessions');
            $hasUserForeignKey = collect($foreignKeys)->contains(
                fn (array $foreignKey): bool => in_array('user_id', $foreignKey['columns'] ?? [], true)
            );

            if (! $hasUserForeignKey && Schema::hasTable('users')) {
                DB::table('sessions')
                    ->whereNotNull('user_id')
                    ->whereNotIn('user_id', DB::table('users')->select('id'))
                    ->update(['user_id' => null]);

                Schema::table('sessions', function (Blueprint $table): void {
                    $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
                });
            }
        }

        if (! Schema::hasTable('audit_logs')) {
            Schema::create('audit_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 100);
                $table->string('subject_type', 191);
                $table->string('subject_id', 64);
                $table->json('before')->nullable();
                $table->json('after')->nullable();
                $table->timestamp('created_at')->index();
                $table->index(['subject_type', 'subject_id']);
                $table->index(['action', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        // Forward-only: these account and audit structures may predate this
        // migration on upgraded installations, so rollback must not delete them.
    }
};
