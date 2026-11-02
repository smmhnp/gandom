<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class FoodUnitConversion extends Model
{
    use HasFactory;

    protected $fillable = [
        'food_item_id',
        'from_unit_id',
        'to_unit_id',
        'factor',
    ];

    protected function casts(): array
    {
        return [
            'factor' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (FoodUnitConversion $conversion): void {
            $factor = (float) $conversion->factor;
            if (! is_finite($factor) || $factor <= 0) {
                throw new InvalidArgumentException('Food unit conversion factor must be finite and greater than zero.');
            }
            if ((int) $conversion->from_unit_id === (int) $conversion->to_unit_id) {
                throw new InvalidArgumentException('A unit cannot be converted to itself using a custom factor.');
            }
        });
    }

    public function foodItem(): BelongsTo
    {
        return $this->belongsTo(FoodItem::class);
    }

    public function fromUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'from_unit_id');
    }

    public function toUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'to_unit_id');
    }
}
