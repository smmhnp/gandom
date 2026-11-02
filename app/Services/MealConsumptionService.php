<?php

namespace App\Services;

use App\Exceptions\InsufficientInventoryException;
use App\Models\InventoryItem;
use App\Models\Meal;
use App\Models\MealItem;
use App\Models\Recipe;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MealConsumptionService
{
    public function __construct(
        protected UnitConversionService $conversionService,
        protected InventoryTransactionService $transactionService
    ) {}

    /**
     * Atomically consume a meal from inventory and persist its history.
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
        if ($allowShortage) {
            throw new InvalidArgumentException('Partial meal consumption is not supported.');
        }

        return DB::transaction(function () use ($user, $recipe, $servings, $mealType, $notes, $eatenAt): Meal {
            $lockedRecipe = Recipe::query()->lockForUpdate()->findOrFail($recipe->getKey());
            if ((int) $lockedRecipe->user_id !== (int) $user->getKey()) {
                throw new AuthorizationException('You are not allowed to consume another user’s recipe.');
            }

            $lockedRecipe->load(['ingredients.foodItem', 'ingredients.unit']);
            if ($lockedRecipe->ingredients->isEmpty()) {
                throw new InvalidArgumentException('Cannot consume a recipe with no ingredients.');
            }

            // Convert duplicate ingredient rows to one stable per-food requirement.
            $requirements = [];
            foreach ($lockedRecipe->ingredients as $ingredient) {
                $foodId = (int) $ingredient->food_item_id;
                $unit = $ingredient->unit;
                $needed = $ingredient->getScaledQuantity($servings, $lockedRecipe->servings);

                if (! isset($requirements[$foodId])) {
                    $requirements[$foodId] = [
                        'food_item' => $ingredient->foodItem,
                        'unit' => $unit,
                        'required' => 0.0,
                        'optional' => 0.0,
                        'ingredients' => [],
                    ];
                }

                $group = &$requirements[$foodId];
                if ($unit->isNot($group['unit'])) {
                    $needed = $this->conversionService->convert($needed, $unit, $group['unit'], $ingredient->foodItem);
                }
                if ($ingredient->is_optional) {
                    $group['optional'] += $needed;
                } else {
                    $group['required'] += $needed;
                }
                $group['ingredients'][] = $ingredient;
                unset($group);
            }

            foreach ($requirements as &$requirement) {
                $requirement['required'] = round($requirement['required'], 4);
                $requirement['optional'] = round($requirement['optional'], 4);
            }
            unset($requirement);

            $foodItemIds = array_keys($requirements);
            sort($foodItemIds, SORT_NUMERIC);
            $lockedInventory = InventoryItem::query()
                ->where('user_id', $user->getKey())
                ->whereIn('food_item_id', $foodItemIds)
                ->orderBy('food_item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('food_item_id');

            $shortages = [];
            $deductions = [];
            $optionalConsumption = [];

            foreach ($requirements as $foodId => $requirement) {
                /** @var InventoryItem|null $inventoryItem */
                $inventoryItem = $lockedInventory->get($foodId);
                $available = 0.0;
                if ($inventoryItem) {
                    $available = $this->conversionService->convert(
                        (float) $inventoryItem->quantity,
                        $inventoryItem->unit,
                        $requirement['unit'],
                        $requirement['food_item']
                    );
                }

                $required = $requirement['required'];
                if ($available + 0.0001 < $required) {
                    $shortages[] = [
                        'food_item_id' => $foodId,
                        'food_item_name' => $requirement['food_item']->name,
                        'needed' => $this->conversionService->formatQuantity($required, $requirement['unit']->symbol),
                        'available' => $this->conversionService->formatQuantity($available, $requirement['unit']->symbol),
                        'shortage' => $this->conversionService->formatQuantity(max(0.0, $required - $available), $requirement['unit']->symbol),
                    ];
                    continue;
                }

                if (! $inventoryItem || $required + $requirement['optional'] <= 0) {
                    $optionalConsumption[$foodId] = false;
                    continue;
                }

                $consumeOptional = $requirement['optional'] > 0
                    && $available + 0.0001 >= $required + $requirement['optional'];
                $optionalConsumption[$foodId] = $consumeOptional;
                $quantityToConsume = $required + ($consumeOptional ? $requirement['optional'] : 0.0);

                if ($quantityToConsume > 0) {
                    $deduct = round($this->conversionService->convert(
                        $quantityToConsume,
                        $requirement['unit'],
                        $inventoryItem->unit,
                        $requirement['food_item']
                    ), 4);
                    $deductions[$foodId] = [
                        'inventory' => $inventoryItem,
                        'food_item' => $requirement['food_item'],
                        'quantity' => $deduct,
                    ];
                }
            }

            if ($shortages !== []) {
                throw new InsufficientInventoryException(
                    shortages: $shortages,
                    message: 'Insufficient inventory to prepare '.$lockedRecipe->title.'.'
                );
            }

            $meal = Meal::create([
                'user_id' => $user->getKey(),
                'recipe_id' => $lockedRecipe->getKey(),
                'servings' => $servings,
                'meal_type' => $mealType,
                'eaten_at' => $eatenAt ?? Carbon::now(),
                'notes' => $notes,
            ]);

            foreach ($deductions as $foodId => $deduction) {
                /** @var InventoryItem $inventoryItem */
                $inventoryItem = $deduction['inventory'];
                $previous = (float) $inventoryItem->quantity;
                $new = $previous - $deduction['quantity'];
                if ($new < -0.0001) {
                    throw new InsufficientInventoryException(
                        shortages: [],
                        message: 'Inventory changed while confirming the meal.'
                    );
                }
                $new = round(max(0.0, $new), 4);
                $inventoryItem->quantity = $new;
                $inventoryItem->save();

                $this->transactionService->log(
                    user: $user,
                    inventoryItem: $inventoryItem,
                    foodItemId: $deduction['food_item']->id,
                    previousQuantity: $previous,
                    changedQuantity: -$deduction['quantity'],
                    newQuantity: $new,
                    unitId: $inventoryItem->unit_id,
                    operation: 'consume',
                    reason: "Meal #{$meal->id} - {$lockedRecipe->title} ({$servings} servings)",
                    referenceType: Meal::class,
                    referenceId: $meal->id
                );
            }

            foreach ($lockedRecipe->ingredients as $ingredient) {
                $foodId = (int) $ingredient->food_item_id;
                if ($ingredient->is_optional && ! ($optionalConsumption[$foodId] ?? false)) {
                    continue;
                }
                MealItem::create([
                    'meal_id' => $meal->id,
                    'food_item_id' => $foodId,
                    'quantity_consumed' => $ingredient->getScaledQuantity($servings, $lockedRecipe->servings),
                    'unit_id' => $ingredient->unit_id,
                ]);
            }

            return $meal;
        }, attempts: 3);
    }
}
