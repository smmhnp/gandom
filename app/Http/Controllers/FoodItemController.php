<?php

namespace App\Http\Controllers;

use App\Models\FoodItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FoodItemController extends Controller
{
    /**
     * Search foods for interactive AJAX/live selectors.
     */
    public function search(Request $request): JsonResponse
    {
        $q = trim($request->input('q', ''));
        $categoryId = $request->input('category_id');

        $query = FoodItem::with(['category', 'defaultUnit', 'allowedUnits'])
            ->orderBy('name');

        if ($q !== '') {
            $query->where('name', 'like', "%{$q}%");
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        $items = $query->limit(50)->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->name,
                'slug' => $item->slug,
                'category_name' => $item->category?->name,
                'default_unit' => [
                    'id' => $item->defaultUnit?->id,
                    'symbol' => $item->defaultUnit?->symbol,
                    'name' => $item->defaultUnit?->name,
                ],
                'allowed_units' => $item->allowedUnits->map(fn ($u) => [
                    'id' => $u->id,
                    'symbol' => $u->symbol,
                    'name' => $u->name,
                ]),
            ];
        });

        return response()->json($items);
    }

    /**
     * Get allowed units for a specific food item.
     */
    public function showUnits(FoodItem $foodItem): JsonResponse
    {
        $foodItem->load(['allowedUnits', 'defaultUnit']);

        return response()->json([
            'default_unit_id' => $foodItem->default_unit_id,
            'allowed_units' => $foodItem->allowedUnits->map(fn ($u) => [
                'id' => $u->id,
                'symbol' => $u->symbol,
                'name' => $u->name,
            ]),
        ]);
    }
}
