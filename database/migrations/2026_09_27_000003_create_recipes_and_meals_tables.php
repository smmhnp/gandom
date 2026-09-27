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
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->unsignedInteger('servings')->default(4);
            $table->unsignedInteger('preparation_time')->default(15); // in minutes
            $table->unsignedInteger('cooking_time')->default(30); // in minutes
            $table->enum('difficulty', ['easy', 'medium', 'hard'])->default('medium');
            $table->longText('instructions')->nullable();
            $table->string('image_path')->nullable();
            $table->text('notes')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['user_id', 'slug']);
        });

        Schema::create('recipe_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained('recipes')->cascadeOnDelete();
            $table->foreignId('food_item_id')->constrained('food_items')->restrictOnDelete();
            $table->decimal('quantity', 12, 4);
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->boolean('is_optional')->default(false);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['recipe_id', 'food_item_id']);
        });

        Schema::create('recipe_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained('recipes')->cascadeOnDelete();
            $table->unsignedInteger('step_number');
            $table->string('title')->nullable();
            $table->text('description');
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->string('temperature')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['recipe_id', 'step_number']);
        });

        Schema::create('meals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipe_id')->constrained('recipes')->restrictOnDelete();
            $table->unsignedInteger('servings')->default(1);
            $table->enum('meal_type', ['breakfast', 'lunch', 'dinner', 'snack', 'other'])->default('dinner');
            $table->dateTime('eaten_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'eaten_at']);
            $table->index(['recipe_id', 'eaten_at']);
        });

        Schema::create('meal_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meal_id')->constrained('meals')->cascadeOnDelete();
            $table->foreignId('food_item_id')->constrained('food_items')->restrictOnDelete();
            $table->decimal('quantity_consumed', 12, 4);
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->timestamps();

            $table->index(['meal_id', 'food_item_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meal_items');
        Schema::dropIfExists('meals');
        Schema::dropIfExists('recipe_steps');
        Schema::dropIfExists('recipe_ingredients');
        Schema::dropIfExists('recipes');
    }
};
