<?php

namespace App\Services;

use App\Models\Recipe;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RecipeService
{
    public function create(User $user, array $data, array $ingredients, array $steps = []): Recipe
    {
        return DB::transaction(function () use ($user, $data, $ingredients, $steps) {
            $slugBase = Str::slug($data['title']);
            $slug = $slugBase;
            $counter = 1;
            while (Recipe::where('user_id', $user->id)->where('slug', $slug)->exists()) {
                $slug = "{$slugBase}-{$counter}";
                $counter++;
            }

            $recipe = Recipe::create([
                'user_id' => $user->id,
                'title' => $data['title'],
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'servings' => $data['servings'] ?? 4,
                'preparation_time' => $data['preparation_time'] ?? 15,
                'cooking_time' => $data['cooking_time'] ?? 30,
                'difficulty' => $data['difficulty'] ?? 'medium',
                'instructions' => $data['instructions'] ?? null,
                'image_path' => $data['image_path'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncIngredients($recipe, $ingredients);
            $this->syncSteps($recipe, $steps);

            return $recipe;
        });
    }

    public function update(Recipe $recipe, array $data, array $ingredients, array $steps = []): Recipe
    {
        return DB::transaction(function () use ($recipe, $data, $ingredients, $steps) {
            $recipe->update([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'servings' => $data['servings'] ?? $recipe->servings,
                'preparation_time' => $data['preparation_time'] ?? $recipe->preparation_time,
                'cooking_time' => $data['cooking_time'] ?? $recipe->cooking_time,
                'difficulty' => $data['difficulty'] ?? $recipe->difficulty,
                'instructions' => $data['instructions'] ?? null,
                'image_path' => $data['image_path'] ?? $recipe->image_path,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncIngredients($recipe, $ingredients);
            $this->syncSteps($recipe, $steps);

            return $recipe;
        });
    }

    public function delete(Recipe $recipe): void
    {
        $recipe->delete();
    }

    public function duplicate(Recipe $recipe, User $user): Recipe
    {
        return $recipe->duplicate($user);
    }

    protected function syncIngredients(Recipe $recipe, array $ingredients): void
    {
        $recipe->ingredients()->delete();

        foreach ($ingredients as $item) {
            if (empty($item['food_item_id']) || empty($item['quantity']) || empty($item['unit_id'])) {
                continue;
            }

            $recipe->ingredients()->create([
                'food_item_id' => (int)$item['food_item_id'],
                'quantity' => (float)$item['quantity'],
                'unit_id' => (int)$item['unit_id'],
                'is_optional' => !empty($item['is_optional']),
                'notes' => $item['notes'] ?? null,
            ]);
        }
    }

    protected function syncSteps(Recipe $recipe, array $steps): void
    {
        $recipe->steps()->delete();

        $order = 1;
        foreach ($steps as $step) {
            if (empty(trim($step['description'] ?? ''))) {
                continue;
            }

            $recipe->steps()->create([
                'step_number' => $order++,
                'title' => $step['title'] ?? null,
                'description' => trim($step['description']),
                'duration_minutes' => !empty($step['duration_minutes']) ? (int)$step['duration_minutes'] : null,
                'temperature' => $step['temperature'] ?? null,
                'notes' => $step['notes'] ?? null,
            ]);
        }
    }
}
