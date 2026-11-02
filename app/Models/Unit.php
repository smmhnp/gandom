<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use InvalidArgumentException;

class Unit extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'symbol',
        'type', // weight, volume, count
        'base_unit',
        'base_conversion_factor',
    ];

    protected function casts(): array
    {
        return [
            'base_conversion_factor' => 'float',
        ];
    }

    public function foodItems(): BelongsToMany
    {
        return $this->belongsToMany(FoodItem::class, 'food_item_units');
    }

    protected static function booted(): void
    {
        static::saving(function (Unit $unit): void {
            if (! in_array($unit->type, ['weight', 'volume', 'count'], true)) {
                throw new InvalidArgumentException('Unit type must be weight, volume, or count.');
            }

            $factor = (float) $unit->base_conversion_factor;
            if (! is_finite($factor) || $factor <= 0) {
                throw new InvalidArgumentException('Unit conversion factor must be finite and greater than zero.');
            }
        });
    }

    public function isWeight(): bool
    {
        return $this->type === 'weight';
    }

    public function isVolume(): bool
    {
        return $this->type === 'volume';
    }

    public function isCount(): bool
    {
        return $this->type === 'count';
    }

    public function isCompatibleWith(Unit $other): bool
    {
        return $this->type === $other->type;
    }

    public function getPersianNameAttribute(): string
    {
        return $this->name;
    }
}
