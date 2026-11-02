<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FoodItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'default_unit_id',
        'inventory_type',
        'is_countable',
        'is_weighable',
        'is_volumetric',
        'piece_weight_g',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'is_countable' => 'boolean',
            'is_weighable' => 'boolean',
            'is_volumetric' => 'boolean',
            'piece_weight_g' => 'float',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FoodCategory::class, 'category_id');
    }

    public function defaultUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'default_unit_id');
    }

    public function allowedUnits(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'food_item_units');
    }

    public function conversions(): HasMany
    {
        return $this->hasMany(FoodUnitConversion::class);
    }

    public function inventoryItems(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }

    public function recipeIngredients(): HasMany
    {
        return $this->hasMany(RecipeIngredient::class);
    }

    public function allowsUnit(Unit|int|string $unit): bool
    {
        $unitId = $unit instanceof Unit ? $unit->id : (is_numeric($unit) ? (int)$unit : null);
        $unitSymbol = is_string($unit) && !is_numeric($unit) ? $unit : ($unit instanceof Unit ? $unit->symbol : null);

        if ($this->relationLoaded('allowedUnits')) {
            return $this->allowedUnits->contains(function ($u) use ($unitId, $unitSymbol) {
                return ($unitId !== null && $u->id === $unitId) || ($unitSymbol !== null && $u->symbol === $unitSymbol);
            });
        }

        $query = $this->allowedUnits();
        if ($unitId !== null) {
            return $query->where('units.id', $unitId)->exists();
        }

        return $query->where('units.symbol', $unitSymbol)->exists();
    }

    public static array $englishToPersian = [
        'Potato' => 'سیب‌زمینی',
        'Onion' => 'پیاز',
        'Garlic' => 'سیر',
        'Carrot' => 'هویج',
        'Tomato' => 'گوجه‌فرنگی',
        'Bell Pepper' => 'فلفل دلمه‌ای',
        'Eggplant' => 'بادمجان',
        'Cucumber' => 'خیار',
        'Mushroom' => 'قارچ',
        'Spinach' => 'اسفناج تازه',
        'Lettuce' => 'کاهو',
        'Apple' => 'سیب',
        'Banana' => 'موز',
        'Orange' => 'پرتقال',
        'Lemon' => 'لیمو ترش',
        'Beef' => 'گوشت خورشتی',
        'Ground Beef' => 'گوشت چرخ‌کرده',
        'Chicken' => 'سینه و فیله مرغ',
        'Chicken Breast' => 'سینه و فیله مرغ',
        'Salmon' => 'فیله سالمون',
        'Milk' => 'شیر تازه',
        'Butter' => 'کره حیوانی',
        'Eggs' => 'تخم‌مرغ',
        'Basmati Rice' => 'برنج طارم و باسماتی',
        'Flour' => 'آرد گندم',
        'Rolled Oats' => 'جو دوسر پرک',
        'Spaghetti' => 'اسپاگتی',
        'Kidney Beans' => 'لوبیا قرمز',
        'Lentils' => 'عدس',
        'Chickpeas' => 'نخود',
        'Table Salt' => 'نمک خوراکی',
        'Black Pepper' => 'فلفل سیاه',
        'Turmeric Powder' => 'زردچوبه ممتاز',
        'Saffron' => 'زعفران سرگل قائنات',
        'Cinnamon Powder' => 'دارچین',
        'Tomato Paste' => 'رب گوجه‌فرنگی',
        'Natural Honey' => 'عسل طبیعی',
        'Walnut' => 'مغز گردو',
        'Olive Oil' => 'روغن زیتون',
        'Vegetable Oil' => 'روغن مایع',
        'Dried Herb Mix (Ghormeh Sabzi)' => 'سبزی قرمه',
    ];

    public function scopeByNameOrAlias($query, string $name)
    {
        $persian = self::$englishToPersian[$name] ?? $name;
        return $query->where(function ($q) use ($name, $persian) {
            $q->where('name', $name)->orWhere('name', $persian);
        });
    }
}
