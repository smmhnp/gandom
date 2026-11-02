<?php

namespace App\Support;

class RecipeAvailabilityResult
{
    public function __construct(
        public bool $isAvailable,
        public float $score, // 0 - 100
        public string $status, // 'can_cook', 'almost_available', 'unavailable'
        public int $requiredCount,
        public int $satisfiedCount,
        public int $missingCount,
        public array $missingIngredients,
        public array $ingredientDetails,
        public array $remainingInventoryPreview
    ) {}

    public function __get(string $name): mixed
    {
        return match ($name) {
            'availableCount' => $this->satisfiedCount,
            'details' => $this->ingredientDetails,
            'shortages' => $this->missingIngredients,
            default => null,
        };
    }

    public function toArray(): array

    {
        return [
            'is_available' => $this->isAvailable,
            'score' => $this->score,
            'status' => $this->status,
            'required_count' => $this->requiredCount,
            'satisfied_count' => $this->satisfiedCount,
            'missing_count' => $this->missingCount,
            'missing_ingredients' => $this->missingIngredients,
            'ingredient_details' => $this->ingredientDetails,
            'remaining_inventory_preview' => $this->remainingInventoryPreview,
        ];
    }
}
