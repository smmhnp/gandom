<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FoodCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'description',
        'parent_id',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(FoodCategory::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(FoodCategory::class, 'parent_id');
    }

    public function foodItems(): HasMany
    {
        return $this->hasMany(FoodItem::class, 'category_id');
    }

    public function getFaIconAttribute(): string
    {
        $map = [
            '🥕' => 'fa-solid fa-carrot',
            '🍎' => 'fa-solid fa-apple-whole',
            '🥩' => 'fa-solid fa-drumstick-bite',
            '🐟' => 'fa-solid fa-fish',
            '🧀' => 'fa-solid fa-cheese',
            '🌾' => 'fa-solid fa-wheat-awn',
            '🫘' => 'fa-solid fa-seedling',
            '🧂' => 'fa-solid fa-mortar-pestle',
            '🫒' => 'fa-solid fa-bottle-droplet',
            '🥜' => 'fa-solid fa-bowl-rice',
            '🍯' => 'fa-solid fa-jar',
            '🥫' => 'fa-solid fa-box-archive',
            '📁' => 'fa-solid fa-folder',
            '🥗' => 'fa-solid fa-bowl-food',
        ];

        $icon = $this->icon ?? '';
        if (isset($map[$icon])) {
            return $map[$icon];
        }

        if (str_starts_with($icon, 'fa-')) {
            return $icon;
        }

        $slugMap = [
            'vegetables' => 'fa-solid fa-carrot',
            'fruits' => 'fa-solid fa-apple-whole',
            'meat-poultry' => 'fa-solid fa-drumstick-bite',
            'seafood' => 'fa-fish',
            'dairy' => 'fa-solid fa-cheese',
            'grains-bread' => 'fa-solid fa-wheat-awn',
            'legumes' => 'fa-solid fa-seedling',
            'spices-seasonings' => 'fa-solid fa-mortar-pestle',
            'oils-fats' => 'fa-solid fa-bottle-droplet',
            'nuts-seeds' => 'fa-solid fa-bowl-rice',
            'sweeteners' => 'fa-solid fa-jar',
            'canned-preserved' => 'fa-solid fa-box-archive',
        ];

        return $slugMap[$this->slug] ?? 'fa-solid fa-bowl-food';
    }

    public function getIconHtmlAttribute(): string
    {
        return '<i class="' . $this->fa_icon . '"></i>';
    }

    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    public function getPersianNameAttribute(): string
    {
        return $this->name;
    }
}
