<?php

namespace App\Services;

use App\Models\FoodItem;
use App\Models\InventoryItem;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class InventoryService
{
    public function __construct(
        protected UnitConversionService $conversionService,
        protected InventoryTransactionService $transactionService
    ) {}

    /**
     * Get user inventory items with filters and sorting.
     */
    public function getUserInventory(User $user, array $filters = []): Collection
    {
        $query = InventoryItem::where('user_id', $user->id)
            ->with(['foodItem.category.parent', 'foodItem.allowedUnits', 'unit']);

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->whereHas('foodItem', function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('category', function (Builder $catQ) use ($search) {
                        $catQ->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if (!empty($filters['categories'])) {
            $catIds = array_filter((array)$filters['categories']);
            if (!empty($catIds)) {
                $query->whereHas('foodItem.category', function (Builder $q) use ($catIds) {
                    $q->whereIn('id', $catIds)->orWhereIn('parent_id', $catIds);
                });
            }
        } elseif (!empty($filters['category'])) {
            $cat = $filters['category'];
            $query->whereHas('foodItem.category', function (Builder $q) use ($cat) {
                if (is_numeric($cat)) {
                    $q->where('id', (int)$cat)->orWhere('parent_id', (int)$cat);
                } else {
                    $q->where('slug', $cat);
                }
            });
        }

        if (!empty($filters['low_stock'])) {
            $query->lowStock();
        }

        if (!empty($filters['expiring_soon'])) {
            $days = isset($filters['days']) ? (int)$filters['days'] : 7;
            $query->expiringSoon($days);
        }

        if (!empty($filters['expired'])) {
            $query->expired();
        }

        $sort = $filters['sort'] ?? 'category';
        switch ($sort) {
            case 'name_asc':
                $query->join('food_items', 'inventory_items.food_item_id', '=', 'food_items.id')
                    ->orderBy('food_items.name', 'asc')
                    ->select('inventory_items.*');
                break;
            case 'name_desc':
                $query->join('food_items', 'inventory_items.food_item_id', '=', 'food_items.id')
                    ->orderBy('food_items.name', 'desc')
                    ->select('inventory_items.*');
                break;
            case 'quantity_asc':
                $query->orderBy('quantity', 'asc');
                break;
            case 'quantity_desc':
                $query->orderBy('quantity', 'desc');
                break;
            case 'expiring_first':
                $query->orderByRaw('expiration_date IS NULL, expiration_date ASC');
                break;
            case 'category':
            default:
                $query->join('food_items', 'inventory_items.food_item_id', '=', 'food_items.id')
                    ->join('food_categories', 'food_items.category_id', '=', 'food_categories.id')
                    ->orderBy('food_categories.name', 'asc')
                    ->orderBy('food_items.name', 'asc')
                    ->select('inventory_items.*');
                break;
        }

        return $query->get();
    }

    /**
     * Group inventory items by category for display.
     */
    public function getGroupedByCategory(Collection $items): array
    {
        $grouped = [];
        foreach ($items as $item) {
            $catName = $item->foodItem?->category?->name ?? 'Uncategorized';
            $grouped[$catName][] = $item;
        }
        return $grouped;
    }

    /**
     * Add or increase an inventory item.
     */
    public function addOrIncrease(
        User $user,
        int $foodItemId,
        float $quantity,
        int $unitId,
        ?float $minQuantity = 0,
        ?string $expirationDate = null,
        ?string $notes = null,
        string $reason = 'Manual addition'
    ): InventoryItem {
        return DB::transaction(function () use ($user, $foodItemId, $quantity, $unitId, $minQuantity, $expirationDate, $notes, $reason) {
            if ($quantity <= 0) {
                throw new InvalidArgumentException('Quantity must be greater than zero.');
            }

            $foodItem = FoodItem::findOrFail($foodItemId);
            $unit = Unit::findOrFail($unitId);

            if (!$foodItem->allowsUnit($unit)) {
                throw new InvalidArgumentException("Unit '{$unit->symbol}' is not allowed for '{$foodItem->name}'.");
            }

            $quantity = round($quantity, 4);
            if ($quantity <= 0) {
                throw new InvalidArgumentException('Quantity is below the supported storage precision.');
            }

            // Check for existing inventory row for this food item
            $existing = InventoryItem::where('user_id', $user->id)
                ->where('food_item_id', $foodItemId)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                // Convert quantity if units differ but are compatible
                $convertedQuantity = $quantity;
                if ($existing->unit_id !== $unit->id) {
                    $convertedQuantity = $this->conversionService->convert(
                        $quantity,
                        $unit,
                        $existing->unit,
                        $foodItem
                    );
                }

                $convertedQuantity = round($convertedQuantity, 4);
                if ($convertedQuantity <= 0) {
                    throw new InvalidArgumentException('Converted quantity is below the supported storage precision.');
                }
                $prevQty = (float)$existing->quantity;
                $newQty = round($prevQty + $convertedQuantity, 4);

                $existing->quantity = $newQty;
                if ($minQuantity !== null && $minQuantity > 0) {
                    $existing->minimum_quantity = $minQuantity;
                }
                if ($expirationDate !== null) {
                    $existing->expiration_date = $expirationDate;
                }
                if ($notes !== null) {
                    $existing->notes = $notes;
                }
                $existing->save();

                $this->transactionService->log(
                    $user,
                    $existing,
                    $foodItemId,
                    $prevQty,
                    $convertedQuantity,
                    $newQty,
                    $existing->unit_id,
                    'increase',
                    $reason
                );

                return $existing;
            }

            // Create new item
            $item = InventoryItem::create([
                'user_id' => $user->id,
                'food_item_id' => $foodItemId,
                'quantity' => $quantity,
                'unit_id' => $unitId,
                'minimum_quantity' => $minQuantity ?? 0,
                'expiration_date' => $expirationDate,
                'notes' => $notes,
            ]);

            $this->transactionService->log(
                $user,
                $item,
                $foodItemId,
                0.0,
                $quantity,
                $quantity,
                $unitId,
                'manual_add',
                $reason
            );

            return $item;
        }, attempts: 3);
    }

    /**
     * Update an inventory item's properties.
     */
    public function update(
        InventoryItem $item,
        float $newQuantity,
        int $unitId,
        ?float $minQuantity = 0,
        ?string $expirationDate = null,
        ?string $notes = null,
        string $reason = 'Manual update'
    ): InventoryItem {
        return DB::transaction(function () use ($item, $newQuantity, $unitId, $minQuantity, $expirationDate, $notes, $reason) {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($item->getKey());
            if (! is_finite($newQuantity) || $newQuantity < 0) {
                throw new InvalidArgumentException('Quantity must be finite and non-negative.');
            }
            $newQuantity = round($newQuantity, 4);

            $unit = Unit::findOrFail($unitId);
            if (!$item->foodItem->allowsUnit($unit)) {
                throw new InvalidArgumentException("Unit '{$unit->symbol}' is not allowed for '{$item->foodItem->name}'.");
            }

            $prevQty = (float)$item->quantity;
            $prevUnitId = $item->unit_id;

            // If unit changed, convert previous quantity to new unit for delta calculation
            $prevQtyInNewUnit = $prevQty;
            if ($prevUnitId !== $unit->id) {
                $prevQtyInNewUnit = $this->conversionService->convert($prevQty, $item->unit, $unit, $item->foodItem);
            }

            $prevQtyInNewUnit = round($prevQtyInNewUnit, 4);
            $change = round($newQuantity - $prevQtyInNewUnit, 4);

            $item->quantity = $newQuantity;
            $item->unit_id = $unitId;
            $item->minimum_quantity = $minQuantity ?? 0;
            $item->expiration_date = $expirationDate;
            $item->notes = $notes;
            $item->save();

            $this->transactionService->log(
                $item->user,
                $item,
                $item->food_item_id,
                $prevQtyInNewUnit,
                $change,
                $newQuantity,
                $unitId,
                'manual_update',
                $reason
            );

            return $item;
        }, attempts: 3);
    }

    /**
     * Quick increase quantity.
     */
    public function increaseQuantity(
        InventoryItem $item,
        float $amount,
        ?int $unitId = null,
        string $reason = 'Quick increase'
    ): InventoryItem {
        return DB::transaction(function () use ($item, $amount, $unitId, $reason) {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($item->getKey());
            if ($amount <= 0) {
                throw new InvalidArgumentException('Amount must be greater than zero.');
            }

            $unit = $unitId ? Unit::findOrFail($unitId) : $item->unit;
            $convertedAmount = $amount;
            if ($unit->id !== $item->unit_id) {
                $convertedAmount = $this->conversionService->convert($amount, $unit, $item->unit, $item->foodItem);
            }

            $convertedAmount = round($convertedAmount, 4);
            if ($convertedAmount <= 0) {
                throw new InvalidArgumentException('Converted amount is below the supported storage precision.');
            }

            $prev = (float)$item->quantity;
            $new = round($prev + $convertedAmount, 4);

            $item->quantity = $new;
            $item->save();

            $this->transactionService->log(
                $item->user,
                $item,
                $item->food_item_id,
                $prev,
                $convertedAmount,
                $new,
                $item->unit_id,
                'increase',
                $reason
            );

            return $item;
        }, attempts: 3);
    }

    /**
     * Quick decrease quantity (preventing negative inventory).
     */
    public function decreaseQuantity(
        InventoryItem $item,
        float $amount,
        ?int $unitId = null,
        string $reason = 'Quick decrease'
    ): InventoryItem {
        return DB::transaction(function () use ($item, $amount, $unitId, $reason) {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($item->getKey());
            if ($amount <= 0) {
                throw new InvalidArgumentException('Amount must be greater than zero.');
            }

            $unit = $unitId ? Unit::findOrFail($unitId) : $item->unit;
            $convertedAmount = $amount;
            if ($unit->id !== $item->unit_id) {
                $convertedAmount = $this->conversionService->convert($amount, $unit, $item->unit, $item->foodItem);
            }
            $convertedAmount = round($convertedAmount, 4);
            if ($convertedAmount <= 0) {
                throw new InvalidArgumentException('Converted amount is below the supported storage precision.');
            }

            $prev = (float)$item->quantity;
            if ($prev < $convertedAmount) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Cannot reduce by %s. Current inventory is only %s.',
                        $this->conversionService->formatQuantity($amount, $unit->symbol),
                        $this->conversionService->formatQuantity($prev, $item->unit->symbol)
                    )
                );
            }

            $new = round(max(0.0, $prev - $convertedAmount), 4);

            $item->quantity = $new;
            $item->save();

            $this->transactionService->log(
                $item->user,
                $item,
                $item->food_item_id,
                $prev,
                -$convertedAmount,
                $new,
                $item->unit_id,
                'decrease',
                $reason
            );

            return $item;
        }, attempts: 3);
    }

    /**
     * Delete an inventory item.
     */
    public function delete(InventoryItem $item, string $reason = 'Manual deletion'): void
    {
        DB::transaction(function () use ($item, $reason) {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($item->getKey());
            $prev = (float)$item->quantity;
            $user = $item->user;
            $foodItemId = $item->food_item_id;
            $unitId = $item->unit_id;

            $item->delete();

            $this->transactionService->log(
                $user,
                null,
                $foodItemId,
                $prev,
                -$prev,
                0.0,
                $unitId,
                'delete',
                $reason
            );
        }, attempts: 3);
    }

    public function getLowStockItems(User $user): Collection
    {
        return InventoryItem::where('user_id', $user->id)
            ->with(['foodItem.category', 'unit'])
            ->lowStock()
            ->get();
    }

    public function getExpiringSoonItems(User $user, int $days = 7): Collection
    {
        return InventoryItem::where('user_id', $user->id)
            ->with(['foodItem.category', 'unit'])
            ->expiringSoon($days)
            ->orderBy('expiration_date', 'asc')
            ->get();
    }
}
