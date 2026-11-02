<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('symbol')->unique();
            $table->string('type'); // weight, volume, count
            $table->string('base_unit'); // g, ml, piece
            $table->decimal('base_conversion_factor', 16, 6)->default(1.0);
            $table->timestamps();
        });

        Schema::create('food_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('food_categories')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('food_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('food_categories')->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->foreignId('default_unit_id')->constrained('units')->restrictOnDelete();
            $table->string('inventory_type'); // weight, volume, count
            $table->boolean('is_countable')->default(false);
            $table->boolean('is_weighable')->default(true);
            $table->boolean('is_volumetric')->default(false);
            $table->decimal('piece_weight_g', 10, 2)->nullable();
            $table->text('description')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('food_item_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_item_id')->constrained('food_items')->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained('units')->cascadeOnDelete();
            $table->unique(['food_item_id', 'unit_id']);
        });

        Schema::create('food_unit_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_item_id')->constrained('food_items')->cascadeOnDelete();
            $table->foreignId('from_unit_id')->constrained('units')->cascadeOnDelete();
            $table->foreignId('to_unit_id')->constrained('units')->cascadeOnDelete();
            $table->decimal('factor', 16, 6); // 1 from_unit = factor * to_unit
            $table->timestamps();

            $table->unique(['food_item_id', 'from_unit_id', 'to_unit_id'], 'food_unit_conv_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('food_unit_conversions');
        Schema::dropIfExists('food_item_units');
        Schema::dropIfExists('food_items');
        Schema::dropIfExists('food_categories');
        Schema::dropIfExists('units');
    }
};
