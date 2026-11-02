<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\Recipe;
use App\Models\User;
use App\Support\RecipeAvailabilityResult;
use Illuminate\Support\Collection;

class RecipeAvailabilityService
{
    public function __construct(
        protected UnitConversionService $conversionService
    ) {}

    /**
     * Evaluate availability of a recipe for a user, optionally scaled to target servings.
     *
     * @param Collection<int, InventoryItem>|null $userInventory
     */
    public function evaluate(
        Recipe $recipe,
        User $user,
        ?int $targetServings = null,
        ?Collection $userInventory = null
    ): RecipeAvailabilityResult {
        $servings = $targetServings ?? $recipe->servings;
        if ($servings <= 0) {
            $servings = 1;
        }

        // Map user inventory by food_item_id
        $inventoryMap = $userInventory ?
            $userInventory->keyBy('food_item_id') :
            InventoryItem::where('user_id', $user->id)->with('unit')->get()->keyBy('food_item_id');
        $remainingQuantities = $inventoryMap->map(fn (InventoryItem $item): float => (float) $item->quantity)->all();
        $consumedQuantities = [];

        $recipe->loadMissing(['ingredients.foodItem', 'ingredients.unit']);
        $ingredientOrder = $recipe->ingredients->values()->pluck('id')->flip()->all();

        $requiredCount = 0;
        $satisfiedCount = 0;
        $missingIngredients = [];
        $ingredientDetails = [];
        $remainingInventoryPreview = [];
        $fulfillmentRatios = [];

        // Reserve stock for every required row before considering optional rows; repeated
        // ingredients share the same remaining quantity rather than each seeing full stock.
        foreach ($recipe->ingredients->sortBy(fn ($ingredient) => $ingredient->is_optional ? 1 : 0) as $ingredient) {
            $neededQuantity = $ingredient->getScaledQuantity($servings, $recipe->servings);
            $foodItem = $ingredient->foodItem;
            $ingredientUnit = $ingredient->unit;
            $isOptional = (bool)$ingredient->is_optional;

            if (!$isOptional) {
                $requiredCount++;
            }

            /** @var InventoryItem|null $inventoryItem */
            $inventoryItem = $inventoryMap->get($ingredient->food_item_id);

            $availableInIngredientUnit = 0.0;
            $canConvert = false;

            $remainingQuantity = (float) ($remainingQuantities[$ingredient->food_item_id] ?? 0.0);
            if ($inventoryItem && $remainingQuantity > 0) {
                if ($this->conversionService->canConvert($inventoryItem->unit, $ingredientUnit, $foodItem)) {
                    $canConvert = true;
                    $availableInIngredientUnit = $this->conversionService->convert(
                        $remainingQuantity,
                        $inventoryItem->unit,
                        $ingredientUnit,
                        $foodItem
                    );
                }
            }

            $fulfillmentRatio = $neededQuantity > 0 ? min(1.0, max(0.0, $availableInIngredientUnit / $neededQuantity)) : 1.0;

            if (!$isOptional) {
                $fulfillmentRatios[] = $fulfillmentRatio;
            }

            $isSatisfied = $fulfillmentRatio >= 0.9999; // Floating point tolerance

            if ($isSatisfied) {
                if (!$isOptional) {
                    $satisfiedCount++;
                }
                $status = 'fully_available';
                $shortage = 0.0;

                // Preview remaining inventory in its original inventory unit
                if ($inventoryItem) {
                    $usedInInventoryUnit = $this->conversionService->convert(
                        $neededQuantity,
                        $ingredientUnit,
                        $inventoryItem->unit,
                        $foodItem
                    );
                    $remainingQuantities[$ingredient->food_item_id] = max(0.0, $remainingQuantity - $usedInInventoryUnit);
                    $consumedQuantities[$ingredient->food_item_id] = ($consumedQuantities[$ingredient->food_item_id] ?? 0.0) + $usedInInventoryUnit;
                    $remainingInventoryPreview[$foodItem->id] = [
                        'food_name' => $foodItem->name,
                        'current_quantity' => (float) $inventoryItem->quantity,
                        'used_quantity' => $consumedQuantities[$ingredient->food_item_id],
                        'remaining_quantity' => $remainingQuantities[$ingredient->food_item_id],
                        'unit' => $inventoryItem->unit->symbol,
                    ];
                }
            } else {
                $shortage = max(0.0, $neededQuantity - $availableInIngredientUnit);
                $status = $isOptional ? 'optional_missing' : ($availableInIngredientUnit > 0 ? 'partially_available' : 'missing');

                $missingData = [
                    'ingredient_id' => $ingredient->id,
                    'food_item_id' => $foodItem->id,
                    'food_item_name' => $foodItem->name,
                    'food_name' => $foodItem->name,
                    'needed_quantity' => $neededQuantity,
                    'needed_unit' => $ingredientUnit->symbol,
                    'needed_formatted' => $this->formatQuantity($neededQuantity) . ' ' . $ingredientUnit->symbol,
                    'available_quantity' => $availableInIngredientUnit,
                    'available_unit' => $ingredientUnit->symbol,
                    'shortage_quantity' => $shortage,
                    'shortage_unit' => $ingredientUnit->symbol,
                    'shortage_formatted' => $this->formatQuantity($shortage) . ' ' . $ingredientUnit->symbol,
                    'is_optional' => $isOptional,
                ];

                if (!$isOptional) {
                    $missingIngredients[] = $missingData;
                }

                if ($inventoryItem) {
                    $remainingInventoryPreview[$foodItem->id] = [
                        'food_name' => $foodItem->name,
                        'current_quantity' => (float) $inventoryItem->quantity,
                        'used_quantity' => (float) ($consumedQuantities[$ingredient->food_item_id] ?? 0.0),
                        'remaining_quantity' => (float) ($remainingQuantities[$ingredient->food_item_id] ?? 0.0),
                        'unit' => $inventoryItem->unit->symbol,
                    ];
                }
            }

            $neededFormatted = $this->formatQuantity($neededQuantity) . ' ' . $ingredientUnit->symbol;
            $inStockFormatted = $availableInIngredientUnit > 0 ? ($this->formatQuantity($availableInIngredientUnit) . ' ' . $ingredientUnit->symbol) : '0';
            $remainingFormatted = ($availableInIngredientUnit >= $neededQuantity) ? ($this->formatQuantity($availableInIngredientUnit - $neededQuantity) . ' ' . $ingredientUnit->symbol) : '0';
            $shortageFormatted = $shortage > 0 ? ($this->formatQuantity($shortage) . ' ' . $ingredientUnit->symbol) : '0';

            $ingredientDetails[] = [
                'ingredient_id' => $ingredient->id,
                'food_item_id' => $foodItem->id,
                'food_item_name' => $foodItem->name,
                'food_name' => $foodItem->name,
                'needed_quantity' => $neededQuantity,
                'needed_unit' => $ingredientUnit->symbol,
                'needed_formatted' => $neededFormatted,
                'available_quantity' => $availableInIngredientUnit,
                'available_unit' => $ingredientUnit->symbol,
                'in_stock_formatted' => $inStockFormatted,
                'remaining_formatted' => $remainingFormatted,
                'shortage_quantity' => $shortage,
                'shortage_formatted' => $shortageFormatted,
                'is_optional' => $isOptional,
                'status' => $status,
                'notes' => $ingredient->notes,
            ];
        }

        usort($ingredientDetails, fn (array $left, array $right): int =>
            ($ingredientOrder[$left['ingredient_id']] ?? 0) <=> ($ingredientOrder[$right['ingredient_id']] ?? 0)
        );
        usort($missingIngredients, fn (array $left, array $right): int =>
            ($ingredientOrder[$left['ingredient_id']] ?? 0) <=> ($ingredientOrder[$right['ingredient_id']] ?? 0)
        );

        // Calculate score
        if ($requiredCount === 0) {
            $score = 100.0;
        } else {
            $sum = array_sum($fulfillmentRatios);
            $score = round(($sum / $requiredCount) * 100, 1);
        }

        $isAvailable = ($requiredCount === 0 || $satisfiedCount === $requiredCount) && count($missingIngredients) === 0;

        // Categorize
        if ($isAvailable) {
            $status = 'can_cook';
            $score = 100.0;
        } elseif ($score >= 50.0 || count($missingIngredients) <= 2) {
            $status = 'almost_available';
        } else {
            $status = 'unavailable';
        }

        return new RecipeAvailabilityResult(
            isAvailable: $isAvailable,
            score: $score,
            status: $status,
            requiredCount: $requiredCount,
            satisfiedCount: $satisfiedCount,
            missingCount: count($missingIngredients),
            missingIngredients: $missingIngredients,
            ingredientDetails: $ingredientDetails,
            remainingInventoryPreview: $remainingInventoryPreview
        );
    }

    protected function formatQuantity(float $val): string
    {
        $rounded = round($val, 2);
        return (string)(floor($rounded) == $rounded ? (int)$rounded : $rounded);
    }
}
