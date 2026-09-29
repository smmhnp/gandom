<?php

namespace App\Services;

use App\Exceptions\InsufficientInventoryException;
use App\Models\InventoryItem;
use App\Models\Meal;
use App\Models\MealItem;
use App\Models\Recipe;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MealConsumptionService
{
    public function __construct(
        protected UnitConversionService $conversionService,
        protected InventoryTransactionService $transactionService
    ) {}

    /**
     * Consume a recipe meal: atomically deduct inventory with lock and audit trail.
     *
     * @throws InsufficientInventoryException
     * @throws InvalidArgumentException
     */
    public function consume(
        User $user,
        Recipe $recipe,
        int $servings,
        string $mealType = 'dinner',
        ?string $notes = null,
        bool $allowShortage = false,
        ?\DateTimeInterface $eatenAt = null
    ): Meal {
        if ($servings <= 0) {
            throw new InvalidArgumentException('Servings must be at least 1.');
        }

        $recipe->loadMissing(['ingredients.foodItem', 'ingredients.unit']);

        if ($recipe->ingredients->isEmpty()) {
            throw new InvalidArgumentException('Cannot consume a recipe with no ingredients.');
        }

        return DB::transaction(function () use ($user, $recipe, $servings, $mealType, $notes, $allowShortage) {
            $foodItemIds = $recipe->ingredients->pluck('food_item_id')->unique()->toArray();

            // Lock inventory rows to prevent race conditions (Requirement 36)
            $lockedInventory = InventoryItem::where('user_id', $user->id)
                ->whereIn('food_item_id', $foodItemIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('food_item_id');

            $shortages = [];
            $deductionPlan = [];

            // Phase 1: Verification & Conversion
            foreach ($recipe->ingredients as $ingredient) {
                $neededQuantity = $ingredient->getScaledQuantity($servings, $recipe->servings);
                $foodItem = $ingredient->foodItem;
                $ingredientUnit = $ingredient->unit;
                $isOptional = (bool)$ingredient->is_optional;

                /** @var InventoryItem|null $inventoryItem */
                $inventoryItem = $lockedInventory->get($ingredient->food_item_id);

                $availableInIngredientUnit = 0.0;
                $canConvert = false;

                if ($inventoryItem && $inventoryItem->quantity > 0) {
                    if ($this->conversionService->canConvert($inventoryItem->unit, $ingredientUnit, $foodItem)) {
                        $canConvert = true;
                        $availableInIngredientUnit = $this->conversionService->convert(
                            (float)$inventoryItem->quantity,
                            $inventoryItem->unit,
                            $ingredientUnit,
                            $foodItem
                        );
                    }
                }

                // Check sufficiency
                if ($availableInIngredientUnit < ($neededQuantity - 0.0001)) {
                    if (!$isOptional) {
                        $shortages[] = [
                            'food_item_id' => $foodItem->id,
                            'food_item_name' => $foodItem->name,
                            'needed' => $this->conversionService->formatQuantity($neededQuantity, $ingredientUnit->symbol),
                            'available' => $this->conversionService->formatQuantity($availableInIngredientUnit, $ingredientUnit->symbol),
                            'shortage' => $this->conversionService->formatQuantity(max(0, $neededQuantity - $availableInIngredientUnit), $ingredientUnit->symbol),
                        ];
                    }

                    if ($allowShortage && $inventoryItem && $inventoryItem->quantity > 0) {
                        $deductionPlan[] = [
                            'inventory_item' => $inventoryItem,
                            'food_item' => $foodItem,
                            'ingredient_unit' => $ingredientUnit,
                            'needed_quantity' => $neededQuantity,
                            'deduct_quantity' => (float)$inventoryItem->quantity,
                        ];
                    }
                    continue;
                }

                // If sufficient, plan the deduction in the inventory item's unit
                if ($inventoryItem) {
                    $deductInInventoryUnit = $this->conversionService->convert(
                        $neededQuantity,
                        $ingredientUnit,
                        $inventoryItem->unit,
                        $foodItem
                    );

                    $deductionPlan[] = [
                        'inventory_item' => $inventoryItem,
                        'food_item' => $foodItem,
                        'ingredient_unit' => $ingredientUnit,
                        'needed_quantity' => $neededQuantity,
                        'deduct_quantity' => $deductInInventoryUnit,
                    ];
                }
            }

            // If any required ingredients are short and shortages not allowed, throw exception (Rollback!)
            if (!empty($shortages) && !$allowShortage) {
                throw new InsufficientInventoryException(
                    shortages: $shortages,
                    message: 'Insufficient inventory to prepare ' . $recipe->title . '.'
                );
            }

            // Phase 2: Create the Meal record
            $meal = Meal::create([
                'user_id' => $user->id,
                'recipe_id' => $recipe->id,
                'servings' => $servings,
                'meal_type' => $mealType,
                'eaten_at' => $eatenAt ?? Carbon::now(),
                'notes' => $notes,
            ]);

            // Phase 3: Execute deductions & audit logs
            foreach ($deductionPlan as $plan) {
                /** @var InventoryItem $invItem */
                $invItem = $plan['inventory_item'];
                $food = $plan['food_item'];
                $deduct = $plan['deduct_quantity'];

                $prev = (float)$invItem->quantity;
                $new = max(0.0, $prev - $deduct);

                $invItem->quantity = $new;
                $invItem->save();

                // Log inventory transaction (Requirement 58)
                $this->transactionService->log(
                    user: $user,
                    inventoryItem: $invItem,
                    foodItemId: $food->id,
                    previousQuantity: $prev,
                    changedQuantity: -$deduct,
                    newQuantity: $new,
                    unitId: $invItem->unit_id,
                    operation: 'consume',
                    reason: "Meal #{$meal->id} - {$recipe->title} ({$servings} servings)",
                    referenceType: Meal::class,
                    referenceId: $meal->id
                );

                // Record item in meal history
                MealItem::create([
                    'meal_id' => $meal->id,
                    'food_item_id' => $food->id,
                    'quantity_consumed' => $plan['needed_quantity'],
                    'unit_id' => $plan['ingredient_unit']->id,
                ]);
            }

            return $meal;
        });
    }
}
