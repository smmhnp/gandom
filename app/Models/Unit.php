<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
