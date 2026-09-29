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

        $foodsData = $allFoodItems->map(function ($food) {
            return [
                'id' => $food->id,
                'name' => $food->name,
                'category' => [
                    'id' => $food->category_id,
                    'name' => $food->category?->persian_name ?? $food->category?->name,
                ],
                'default_unit_id' => $food->default_unit_id,
                'allowed_units' => $food->allowedUnits->map(fn ($u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'symbol' => $u->symbol,
                ])->values()->all(),
            ];
        })->values()->all();

        $unitsData = $allUnits->map(function ($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'symbol' => $u->symbol,
            ];
        })->values()->all();
    @endphp

    <!-- Dynamic Vue 3 Composition API Inventory Manager -->
    <inventory-manager
        :initial-items='@json($itemsData)'
        :categories='@json($categoriesData)'
        :available-foods='@json($foodsData)'
        :all-units='@json($unitsData)'
        csrf-token="{{ csrf_token() }}"
        history-url="{{ route('inventory.history') }}"
    ></inventory-manager>
</x-layout>
