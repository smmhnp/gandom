<?php

namespace Database\Seeders;

use App\Models\FoodItem;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\Meal;
use App\Models\MealItem;
use App\Models\Recipe;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

class UserAndInventorySeeder extends Seeder
{
    public function run(?User $user = null): void
    {
        if (! $user) {
            throw new InvalidArgumentException('Inventory seeding requires an explicitly selected user.');
        }

        $foodMap = FoodItem::all()->keyBy('slug');
        $unitMap = Unit::all()->keyBy('symbol');

        $startingInventory = [
            ['slug' => 'rice', 'qty' => 2.0, 'unit' => 'kg', 'min' => 1.0, 'exp' => null, 'notes' => 'شیشه برنج انبار'],
            ['slug' => 'chicken', 'qty' => 1200.0, 'unit' => 'g', 'min' => 400.0, 'exp' => Carbon::now()->addDays(5)->toDateString(), 'notes' => 'تازه در یخچال'],
            ['slug' => 'onion', 'qty' => 8.0, 'unit' => 'piece', 'min' => 3.0, 'exp' => null, 'notes' => 'سبد انبار'],
            ['slug' => 'potato', 'qty' => 3.0, 'unit' => 'kg', 'min' => 1.0, 'exp' => null, 'notes' => null],
            ['slug' => 'tomato', 'qty' => 1.5, 'unit' => 'kg', 'min' => 0.5, 'exp' => Carbon::now()->addDays(4)->toDateString(), 'notes' => null],
            ['slug' => 'egg', 'qty' => 12.0, 'unit' => 'piece', 'min' => 4.0, 'exp' => Carbon::now()->addDays(12)->toDateString(), 'notes' => 'تخم‌مرغ محلی تازه'],
            ['slug' => 'butter', 'qty' => 250.0, 'unit' => 'g', 'min' => 50.0, 'exp' => Carbon::now()->addDays(20)->toDateString(), 'notes' => null],
            ['slug' => 'saffron', 'qty' => 2.0, 'unit' => 'g', 'min' => 0.5, 'exp' => null, 'notes' => 'زعفران سرگل قائنات'],
            ['slug' => 'salt', 'qty' => 750.0, 'unit' => 'g', 'min' => 200.0, 'exp' => null, 'notes' => null],
            ['slug' => 'black-pepper', 'qty' => 50.0, 'unit' => 'g', 'min' => 10.0, 'exp' => null, 'notes' => null],
            ['slug' => 'turmeric', 'qty' => 80.0, 'unit' => 'g', 'min' => 20.0, 'exp' => null, 'notes' => null],
            ['slug' => 'vegetable-oil', 'qty' => 900.0, 'unit' => 'ml', 'min' => 250.0, 'exp' => null, 'notes' => null],
            ['slug' => 'olive-oil', 'qty' => 500.0, 'unit' => 'ml', 'min' => 150.0, 'exp' => null, 'notes' => 'روغن زیتون فرابکر'],
            ['slug' => 'beef', 'qty' => 700.0, 'unit' => 'g', 'min' => 300.0, 'exp' => Carbon::now()->addDays(4)->toDateString(), 'notes' => null],
            ['slug' => 'kidney-beans', 'qty' => 400.0, 'unit' => 'g', 'min' => 100.0, 'exp' => null, 'notes' => null],
            ['slug' => 'dried-herbs', 'qty' => 120.0, 'unit' => 'g', 'min' => 50.0, 'exp' => null, 'notes' => null],
            ['slug' => 'lemon', 'qty' => 4.0, 'unit' => 'piece', 'min' => 2.0, 'exp' => Carbon::now()->addDays(10)->toDateString(), 'notes' => null],
            ['slug' => 'oats', 'qty' => 500.0, 'unit' => 'g', 'min' => 200.0, 'exp' => null, 'notes' => null],
            ['slug' => 'honey', 'qty' => 250.0, 'unit' => 'g', 'min' => 50.0, 'exp' => null, 'notes' => null],
            ['slug' => 'walnut', 'qty' => 150.0, 'unit' => 'g', 'min' => 50.0, 'exp' => null, 'notes' => null],
            ['slug' => 'spaghetti', 'qty' => 500.0, 'unit' => 'g', 'min' => 200.0, 'exp' => null, 'notes' => null],
            ['slug' => 'tomato-paste', 'qty' => 350.0, 'unit' => 'g', 'min' => 100.0, 'exp' => Carbon::now()->addDays(45)->toDateString(), 'notes' => null],
            ['slug' => 'lentils', 'qty' => 400.0, 'unit' => 'g', 'min' => 100.0, 'exp' => null, 'notes' => null],
            ['slug' => 'carrot', 'qty' => 1.0, 'unit' => 'kg', 'min' => 0.5, 'exp' => Carbon::now()->addDays(8)->toDateString(), 'notes' => null],
            ['slug' => 'cumin', 'qty' => 30.0, 'unit' => 'g', 'min' => 10.0, 'exp' => null, 'notes' => null],
            ['slug' => 'flour', 'qty' => 1.5, 'unit' => 'kg', 'min' => 0.5, 'exp' => null, 'notes' => null],
            ['slug' => 'mozzarella-cheese', 'qty' => 300.0, 'unit' => 'g', 'min' => 100.0, 'exp' => Carbon::now()->addDays(7)->toDateString(), 'notes' => null],
            // Low Stock example:
            ['slug' => 'garlic', 'qty' => 2.0, 'unit' => 'piece', 'min' => 5.0, 'exp' => null, 'notes' => 'نیاز به خرید سیر بیشتر'],
            // Expiring Soon example (expires in 2 days):
            ['slug' => 'milk', 'qty' => 1.0, 'unit' => 'l', 'min' => 0.5, 'exp' => Carbon::now()->addDays(2)->toDateString(), 'notes' => 'نزدیک به انقضا، مناسب برای پخت اوتمیل!'],
            // Authentic Iranian items:
            ['slug' => 'barberry', 'qty' => 200.0, 'unit' => 'g', 'min' => 50.0, 'exp' => null, 'notes' => 'زرشک پفکی قائنات'],
            ['slug' => 'kashk', 'qty' => 400.0, 'unit' => 'g', 'min' => 100.0, 'exp' => Carbon::now()->addDays(30)->toDateString(), 'notes' => 'کشک سنتی سمیه'],
            ['slug' => 'reshteh', 'qty' => 500.0, 'unit' => 'g', 'min' => 200.0, 'exp' => null, 'notes' => 'رشته آشی سنتی'],
            ['slug' => 'split-peas', 'qty' => 450.0, 'unit' => 'g', 'min' => 150.0, 'exp' => null, 'notes' => 'لپه آذرشهر'],
            ['slug' => 'pinto-beans', 'qty' => 500.0, 'unit' => 'g', 'min' => 200.0, 'exp' => null, 'notes' => 'لوبیا چیتی خمین'],
            ['slug' => 'pomegranate-molasses', 'qty' => 300.0, 'unit' => 'g', 'min' => 100.0, 'exp' => null, 'notes' => 'رب انار ترش و ملس ساوه'],
            ['slug' => 'dried-mint', 'qty' => 60.0, 'unit' => 'g', 'min' => 20.0, 'exp' => null, 'notes' => 'نعنا خشک معطر خانگی'],
            ['slug' => 'dried-lime', 'qty' => 12.0, 'unit' => 'piece', 'min' => 4.0, 'exp' => null, 'notes' => 'لیمو عمانی جهرم'],
            ['slug' => 'cinnamon', 'qty' => 60.0, 'unit' => 'g', 'min' => 15.0, 'exp' => null, 'notes' => 'پودر دارچین هندی'],
            ['slug' => 'green-beans', 'qty' => 500.0, 'unit' => 'g', 'min' => 200.0, 'exp' => Carbon::now()->addDays(6)->toDateString(), 'notes' => 'لوبیا سبز تازه خردشده'],
            ['slug' => 'kookoo-herbs', 'qty' => 500.0, 'unit' => 'g', 'min' => 200.0, 'exp' => Carbon::now()->addDays(4)->toDateString(), 'notes' => 'سبزی کوکو تازه ساطوری'],
            ['slug' => 'aash-herbs', 'qty' => 500.0, 'unit' => 'g', 'min' => 200.0, 'exp' => Carbon::now()->addDays(5)->toDateString(), 'notes' => 'سبزی آش تازه'],
            ['slug' => 'raisins', 'qty' => 300.0, 'unit' => 'g', 'min' => 100.0, 'exp' => null, 'notes' => 'کشمش پلویی آفتابی'],
            ['slug' => 'dates', 'qty' => 24.0, 'unit' => 'piece', 'min' => 6.0, 'exp' => null, 'notes' => 'خرمای مضافتی درجه یک بم'],
        ];

        foreach ($startingInventory as $row) {
            $food = $foodMap->get($row['slug']);
            $unit = $unitMap->get($row['unit']);

            if (!$food || !$unit) {
                continue;
            }

            $invItem = InventoryItem::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'food_item_id' => $food->id,
                ],
                [
                    'quantity' => $row['qty'],
                    'unit_id' => $unit->id,
                    'minimum_quantity' => $row['min'],
                    'expiration_date' => $row['exp'],
                    'notes' => $row['notes'],
                ]
            );

            // Create initial audit log
            InventoryTransaction::create([
                'user_id' => $user->id,
                'inventory_item_id' => $invItem->id,
                'food_item_id' => $food->id,
                'previous_quantity' => 0.0,
                'changed_quantity' => $row['qty'],
                'new_quantity' => $row['qty'],
                'unit_id' => $unit->id,
                'operation' => 'manual_add',
                'reason' => 'شارژ اولیه موجودی انبار',
            ]);
        }

        // Seed 1 recent meal (املت سنتی گوجه‌فرنگی eaten today, 3 hours ago)
        $omelette = Recipe::where('user_id', $user->id)
            ->where(function ($q) {
                $q->where('title', 'املت سنتی گوجه‌فرنگی')
                  ->orWhere('title', 'Classic Persian Omelette');
            })
            ->first();

        if ($omelette) {
            $meal = Meal::create([
                'user_id' => $user->id,
                'recipe_id' => $omelette->id,
                'recipe_name_snapshot' => $omelette->title,
                'servings' => 2,
                'meal_type' => 'breakfast',
                'eaten_at' => Carbon::now()->subHours(3),
                'notes' => 'صبحانه لذیذ قبل از کار',
            ]);

            $eggFood = $foodMap->get('egg');
            $tomatoFood = $foodMap->get('tomato');
            $pieceUnit = $unitMap->get('piece');
            $gUnit = $unitMap->get('g');

            if ($eggFood && $pieceUnit) {
                MealItem::create([
                    'meal_id' => $meal->id,
                    'food_item_id' => $eggFood->id,
                    'quantity_consumed' => 4.0,
                    'unit_id' => $pieceUnit->id,
                ]);
            }
            if ($tomatoFood && $gUnit) {
                MealItem::create([
                    'meal_id' => $meal->id,
                    'food_item_id' => $tomatoFood->id,
                    'quantity_consumed' => 400.0,
                    'unit_id' => $gUnit->id,
                ]);
            }
        }
    }
}
