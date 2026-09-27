<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeIngredient extends Model
{
    use HasFactory;

    protected $fillable = [
        'recipe_id',
        'food_item_id',
        'quantity',
        'unit_id',
        'is_optional',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'float',
            'is_optional' => 'boolean',
        ];
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    public function foodItem(): BelongsTo
    {
        return $this->belongsTo(FoodItem::class)->withTrashed();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function getScaledQuantity(int $targetServings, ?int $baseServings = null): float
    {
        $base = $baseServings ?? ($this->recipe ? $this->recipe->servings : 1);
        if ($base <= 0) {
            $base = 1;
        }

        return round(($this->quantity / $base) * $targetServings, 4);
    }
}
