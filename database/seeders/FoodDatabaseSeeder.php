<?php

namespace Database\Seeders;

use App\Models\FoodCategory;
use App\Models\FoodItem;
use App\Models\FoodUnitConversion;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class FoodDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = database_path('data/foods.json');
        if (!File::exists($jsonPath)) {
            $this->command->error("foods.json not found at {$jsonPath}");
            return;
        }

        $data = json_decode(File::get($jsonPath), true);

        // 1. Seed Units
        $unitMap = [];
        foreach ($data['units'] as $u) {
            $unit = Unit::updateOrCreate(
                ['symbol' => $u['symbol']],
                [
                    'name' => $u['name'],
                    'type' => $u['type'],
                    'base_unit' => $u['base_unit'],
                    'base_conversion_factor' => $u['base_conversion_factor'],
                ]
            );
            $unitMap[$u['symbol']] = $unit;
        }

        // 2. Seed Categories and Food Items
        foreach ($data['categories'] as $catData) {
            $category = FoodCategory::updateOrCreate(
                ['slug' => $catData['slug']],
                [
                    'name' => $catData['name'],
                    'icon' => $catData['icon'] ?? null,
                    'parent_id' => null,
                ]
            );

            if (!empty($catData['subcategories'])) {
                foreach ($catData['subcategories'] as $subCatData) {
                    $subCategory = FoodCategory::updateOrCreate(
                        ['slug' => $subCatData['slug']],
                        [
                            'name' => $subCatData['name'],
                            'parent_id' => $category->id,
                        ]
                    );

                    $this->seedFoodItems($subCatData['items'], $subCategory, $unitMap);
                }
            }

            if (!empty($catData['items'])) {
                $this->seedFoodItems($catData['items'], $category, $unitMap);
            }
        }
    }

    protected function seedFoodItems(array $items, FoodCategory $category, array $unitMap): void
    {
        foreach ($items as $itemData) {
            $defaultUnit = $unitMap[$itemData['default_unit']] ?? null;
            if (!$defaultUnit) {
                continue;
            }

            $foodItem = FoodItem::updateOrCreate(
                ['slug' => $itemData['slug']],
                [
                    'category_id' => $category->id,
                    'name' => $itemData['name'],
                    'default_unit_id' => $defaultUnit->id,
                    'inventory_type' => $itemData['inventory_type'] ?? 'weight',
                    'is_countable' => $itemData['is_countable'] ?? false,
                    'is_weighable' => $itemData['is_weighable'] ?? true,
                    'is_volumetric' => $itemData['is_volumetric'] ?? false,
                    'piece_weight_g' => $itemData['piece_weight_g'] ?? null,
                    'description' => $itemData['description'] ?? null,
                ]
            );

            // Sync Allowed Units
            $allowedUnitIds = [];
            foreach ($itemData['allowed_units'] as $symbol) {
                if (isset($unitMap[$symbol])) {
                    $allowedUnitIds[] = $unitMap[$symbol]->id;
                }
            }
            if (!empty($allowedUnitIds)) {
                $foodItem->allowedUnits()->sync($allowedUnitIds);
            }

            // Seed Item-Specific Conversions
            if (!empty($itemData['conversions'])) {
                foreach ($itemData['conversions'] as $conv) {
                    $fromUnit = $unitMap[$conv['from_unit']] ?? null;
                    $toUnit = $unitMap[$conv['to_unit']] ?? null;

                    if ($fromUnit && $toUnit) {
                        FoodUnitConversion::updateOrCreate(
                            [
                                'food_item_id' => $foodItem->id,
                                'from_unit_id' => $fromUnit->id,
                                'to_unit_id' => $toUnit->id,
                            ],
                            [
                                'factor' => $conv['factor'],
                            ]
                        );
                    }
                }
            }
        }
    }
}
