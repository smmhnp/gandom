<x-layout title="موجودی انبار آشپزخانه">
    @php
        // 1. Build Category options & Descendant Hierarchy Map
        $categoryDescendantMap = [];
        $categoryOptions = [];

        foreach ($categories as $cat) {
            $childIds = $cat->children->pluck('id')->map(fn($id) => (string)$id)->all();
            $allIds = array_values(array_unique(array_merge([(string)$cat->id], $childIds)));
            $categoryDescendantMap[(string)$cat->id] = $allIds;

            $categoryOptions[] = [
                'value' => (string)$cat->id,
                'label' => $cat->persian_name ?? $cat->name,
                'sub_ids' => $allIds,
            ];

            foreach ($cat->children as $sub) {
                $categoryDescendantMap[(string)$sub->id] = [(string)$sub->id];
                $categoryOptions[] = [
                    'value' => (string)$sub->id,
                    'label' => '↳ ' . ($sub->persian_name ?? $sub->name),
                    'sub_ids' => [(string)$sub->id],
                ];
            }
        }

        // 2. Build itemsData with category_id, parent_category_id, and category_ids array
        $itemsData = $items->map(function ($item) {
            $food = $item->foodItem;
            $cat = $food?->category;
            $catId = $cat ? (string)$cat->id : null;
            $parentCatId = ($cat && $cat->parent_id) ? (string)$cat->parent_id : null;

            $catName = $cat?->persian_name ?? $cat?->name ?? 'سایر اقلام';
            $parentCatName = $cat?->parent?->persian_name ?? $cat?->parent?->name ?? null;

            $catIds = array_values(array_filter([$catId, $parentCatId]));

            return [
                'id' => $item->id,
                'food_item_id' => $item->food_item_id,
                'food_name' => $food?->name ?? 'کالا',
                'category_name' => $parentCatName ? "{$parentCatName} (↳ {$catName})" : $catName,
                'group_category_name' => $parentCatName ?? $catName,
                'category_id' => $catId,
                'parent_category_id' => $parentCatId,
                'category_ids' => $catIds,
                'category_icon' => $cat?->fa_icon ?? $cat?->parent?->fa_icon ?? 'fa-solid fa-bowl-food',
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

        // 3. Food options, foods grouped by category, and per-food metadata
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

        // 4. All available units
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
        :category-descendant-map='@json($categoryDescendantMap)'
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
