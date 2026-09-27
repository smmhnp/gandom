<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\User;

class InventoryTransactionService
{
    /**
     * Log an inventory transaction.
     */
    public function log(
        User $user,
        ?InventoryItem $inventoryItem,
        int $foodItemId,
        float $previousQuantity,
        float $changedQuantity,
        float $newQuantity,
        int $unitId,
        string $operation,
        ?string $reason = null,
        ?string $referenceType = null,
        ?int $referenceId = null
    ): InventoryTransaction {
        return InventoryTransaction::create([
            'user_id' => $user->id,
            'inventory_item_id' => $inventoryItem?->id,
            'food_item_id' => $foodItemId,
            'previous_quantity' => $previousQuantity,
            'changed_quantity' => $changedQuantity,
            'new_quantity' => $newQuantity,
            'unit_id' => $unitId,
            'operation' => $operation,
            'reason' => $reason,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
        ]);
    }
}
