<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('inventory_items')) {
            $duplicates = DB::table('inventory_items')
                ->select('user_id', 'food_item_id')
                ->groupBy('user_id', 'food_item_id')
                ->havingRaw('COUNT(*) > 1')
                ->limit(20)
                ->get();

            if ($duplicates->isNotEmpty()) {
                $pairs = $duplicates->map(fn ($row) => "{$row->user_id}:{$row->food_item_id}")->implode(', ');
                throw new RuntimeException(
                    "Cannot add inventory uniqueness constraint until duplicate user/food rows are reconciled: {$pairs}"
                );
            }
        }

        Schema::table('users', function (Blueprint $table): void {
            // Existing application roles include chef; retain those values while
            // keeping role assignments restricted in the application layer.
            $table->string('role', 20)->default('user')->change();
            if (! Schema::hasColumn('users', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        if (! Schema::hasTable('security_locks')) {
            Schema::create('security_locks', function (Blueprint $table): void {
                $table->unsignedTinyInteger('id')->primary();
                $table->string('purpose', 64);
            });
        }
        DB::table('security_locks')->insertOrIgnore(['id' => 1, 'purpose' => 'administrator-state']);

        if (Schema::hasTable('inventory_items')) {
            $indexes = Schema::getIndexes('inventory_items');
            $hasOwnerFoodUnique = collect($indexes)->contains(fn (array $index): bool =>
                ($index['name'] ?? null) === 'inventory_items_user_food_unique'
            );
            if (! $hasOwnerFoodUnique) {
                Schema::table('inventory_items', function (Blueprint $table): void {
                    $table->unique(['user_id', 'food_item_id'], 'inventory_items_user_food_unique');
                });
            }
        }
    }

    public function down(): void
    {
        // Forward-only: keep ownership, account history, and uniqueness safeguards.
    }
};
