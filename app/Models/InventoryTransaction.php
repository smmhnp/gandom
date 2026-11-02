<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class InventoryTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'inventory_item_id',
        'food_item_id',
        'previous_quantity',
        'changed_quantity',
        'new_quantity',
        'unit_id',
        'operation',
        'reason',
        'reference_type',
        'reference_id',
    ];

    protected function casts(): array
    {
        return [
            'previous_quantity' => 'float',
            'changed_quantity' => 'float',
            'new_quantity' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (InventoryTransaction $transaction): void {
            foreach (['previous_quantity', 'changed_quantity', 'new_quantity'] as $field) {
                $value = (float) $transaction->{$field};
                if (! is_finite($value) || abs($value) > 99999999.9999 || abs(round($value, 4) - $value) > 0.00000001) {
                    throw new InvalidArgumentException("Inventory transaction {$field} must be finite and have at most four decimal places.");
                }
            }
            if ((float) $transaction->previous_quantity < 0 || (float) $transaction->new_quantity < 0) {
                throw new InvalidArgumentException('Inventory transaction before and after quantities cannot be negative.');
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function foodItem(): BelongsTo
    {
        return $this->belongsTo(FoodItem::class)->withTrashed();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function isAddition(): bool
    {
        return $this->changed_quantity > 0;
    }

    public function isReduction(): bool
    {
        return $this->changed_quantity < 0;
    }
}
