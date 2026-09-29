<x-layout title="موجودی انبار آشپزخانه">
    @php
        $itemsData = $items->map(function ($item) {
            return [
                'id' => $item->id,
                'food_item_id' => $item->food_item_id,
                'food_name' => $item->foodItem?->name ?? 'کالا',
                'category_name' => $item->foodItem?->category?->persian_name ?? 'سایر اقلام',
                'category_id' => $item->foodItem?->category_id,
                'category_icon' => $item->foodItem?->category?->fa_icon ?? 'fa-solid fa-bowl-food',
                'quantity' => (float)$item->quantity,
                'unit_id' => $item->unit_id,
                'unit_symbol' => $item->unit?->symbol,
                'unit_name' => $item->unit?->name,
                'minimum_quantity' => (float)$item->minimum_quantity,
                'expiration_date' => $item->expiration_date?->format('Y-m-d'),
                'formatted_expiration' => $item->expiration_date?->format('Y/m/d'),
                'notes' => $item->notes,
                'is_low_stock' => $item->isLowStock(),
                'is_expired' => $item->isExpired(),
                'is_expiring_soon' => $item->isExpiringSoon(7),
            ];
        })->values()->all();

        $categoriesData = $categories->map(function ($cat) {
            return [
                'id' => $cat->id,
                'name' => $cat->name,
                'persian_name' => $cat->persian_name ?? $cat->name,
                'icon' => $cat->fa_icon,
            ];
        })->values()->all();

        // Category options with hierarchy (matching inventory/create.blade.php)
        $categoryOptions = [];
        foreach ($categories as $cat) {
            $categoryOptions[] = [
                'value' => (string)$cat->id,
                'label' => $cat->persian_name ?? $cat->name,
            ];
            foreach ($cat->children as $sub) {
                $categoryOptions[] = [
                    'value' => (string)$sub->id,
                    'label' => '↳ ' . ($sub->persian_name ?? $sub->name),
                ];
            }
        }

        // Food options, foods grouped by category, and per-food metadata
        $allFoodOptions = [];
        $foodsByCategory = [];
        $foodDataMap = [];

        foreach ($allFoodItems as $food) {
            $catLabel = $food->category?->persian_name ?? $food->category?->name ?? 'سایر';
            $catId = (string)$food->category_id;
            $opt = [
                'value' => (string)$food->id,
                'label' => "{$food->name} ({$catLabel})",
                'category_id' => $catId,
            ];
            $allFoodOptions[] = $opt;
            $foodsByCategory[$catId][] = $opt;
            $foodDataMap[$food->id] = [
                'category_id' => $catId,
                'default_unit' => (string)$food->default_unit_id,
                'allowed_units' => $food->allowedUnits->map(fn($u) => [
                    'value' => (string)$u->id,
                    'label' => ($u->persian_name ?? $u->name) . " ({$u->symbol})",
                ])->values()->all(),
            ];
        }

        // All available units
        $unitOptions = $allUnits->map(fn($u) => [
            'value' => (string)$u->id,
            'label' => ($u->persian_name ?? $u->name) . " ({$u->symbol})",
        ])->values()->all();
    @endphp

    <!-- Dynamic Vue 3 Composition API Inventory Manager -->
    <inventory-manager
        :initial-items='@json($itemsData)'
        :categories='@json($categoriesData)'
        :category-options='@json($categoryOptions)'
        :food-options='@json($allFoodOptions)'
        :foods-by-category='@json($foodsByCategory)'
        :food-data-map='@json($foodDataMap)'
        :unit-options='@json($unitOptions)'
        :available-foods='@json($allFoodOptions)'
        :all-units='@json($unitOptions)'
        csrf-token="{{ csrf_token() }}"
        history-url="{{ route('inventory.history') }}"
    ></inventory-manager>
</x-layout>
