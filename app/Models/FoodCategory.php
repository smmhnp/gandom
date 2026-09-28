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

    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    public function getPersianNameAttribute(): string
    {
        return match ($this->slug) {
            'vegetables' => 'سبزیجات و صیفی‌جات',
            'fruits' => 'میوه‌ها',
            'meat-poultry' => 'گوشت و مرغ',
            'seafood' => 'آبزیان و ماهی',
            'dairy-eggs' => 'لبنیات و تخم‌مرغ',
            'grains-pasta' => 'غلات، برنج و پاستا',
            'legumes-beans' => 'حبوبات',
            'oils-fats' => 'روغن‌ها و چربی‌ها',
            'spices-seasonings' => 'ادویه‌جات و چاشنی‌ها',
            'baking-pantry' => 'آرد و اقلام قنادی',
            'nuts-seeds' => 'آجیل و خشکبار',
            'herbs' => 'سبزیجات معطر',
            default => $this->name,
        };
    }
}
