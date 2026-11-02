<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class InventoryItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'food_item_id',
        'quantity',
        'unit_id',
        'minimum_quantity',
        'expiration_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'minimum_quantity' => 'float',
            'expiration_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (InventoryItem $item): void {
            foreach (['quantity', 'minimum_quantity'] as $field) {
                $value = (float) $item->{$field};
                if (! is_finite($value) || $value < 0 || $value > 99999999.9999 || abs(round($value, 4) - $value) > 0.00000001) {
                    throw new InvalidArgumentException("Inventory {$field} must be non-negative, finite, and have at most four decimal places.");
                }
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function foodItem(): BelongsTo
    {
        return $this->belongsTo(FoodItem::class)->withTrashed();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function isLowStock(): bool
    {
        return $this->minimum_quantity > 0 && $this->quantity <= $this->minimum_quantity;
    }

    public function isExpiringSoon(int $days = 7): bool
    {
        if (!$this->expiration_date) {
            return false;
        }

        $now = Carbon::now()->startOfDay();
        $target = Carbon::now()->addDays($days)->endOfDay();

        return $this->expiration_date->betweenIncluded($now, $target);
    }

    public function daysUntilExpiration(): ?int
    {
        if (!$this->expiration_date) {
            return null;
        }

        $now = Carbon::now()->startOfDay();
        $target = Carbon::parse($this->expiration_date)->startOfDay();

        return (int) round($now->diffInDays($target, false));
    }

    public function isExpired(): bool
    {
        if (!$this->expiration_date) {
            return false;
        }

        return $this->expiration_date->lt(Carbon::now()->startOfDay());
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('minimum_quantity', '>', 0)
            ->whereColumn('quantity', '<=', 'minimum_quantity');
    }

    public function scopeExpiringSoon(Builder $query, int $days = 7): Builder
    {
        $today = Carbon::now()->startOfDay()->toDateString();
        $future = Carbon::now()->addDays($days)->endOfDay()->toDateString();

        return $query->whereNotNull('expiration_date')
            ->whereBetween('expiration_date', [$today, $future]);
    }

    public function scopeExpired(Builder $query): Builder
    {
        $today = Carbon::now()->startOfDay()->toDateString();

        return $query->whereNotNull('expiration_date')
            ->where('expiration_date', '<', $today);
    }
}
