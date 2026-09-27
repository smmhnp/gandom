<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meal extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'recipe_id',
        'servings',
        'meal_type', // breakfast, lunch, dinner, snack, other
        'eaten_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'servings' => 'integer',
            'eaten_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(MealItem::class);
    }
}
