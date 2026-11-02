<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdjustInventoryQuantityRequest;
use App\Http\Requests\StoreInventoryItemRequest;
use App\Http\Requests\UpdateInventoryItemRequest;
use App\Models\FoodCategory;
use App\Models\FoodItem;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\Unit;
use App\Services\InventoryService;
use InvalidArgumentException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        $filters = [
            'search' => $request->input('search'),
            'category' => $request->input('category'),
            'categories' => $request->input('categories'),
            'low_stock' => $request->boolean('low_stock'),
            'expiring_soon' => $request->boolean('expiring_soon'),
            'expired' => $request->boolean('expired'),
            'sort' => $request->input('sort', 'category'),
        ];

        $items = $this->inventoryService->getUserInventory($user, $filters);
        $groupedItems = $this->inventoryService->getGroupedByCategory($items);
        $categories = FoodCategory::roots()->with('children')->orderBy('name')->get();

        $allFoodItems = FoodItem::with(['allowedUnits', 'defaultUnit', 'category'])->orderBy('name')->get();
        $allUnits = Unit::orderBy('name')->get();

        $stats = [
            'total_items' => $items->count(),
            'low_stock_count' => $items->filter->isLowStock()->count(),
            'expiring_count' => $items->filter->isExpiringSoon(7)->count(),
        ];

        return view('inventory.index', compact('items', 'groupedItems', 'categories', 'filters', 'stats', 'allFoodItems', 'allUnits'));
    }

    public function create(): View
    {
        $categories = FoodCategory::roots()->with('children')->orderBy('name')->get();
        $foodItems = FoodItem::with(['allowedUnits', 'defaultUnit', 'category'])->orderBy('name')->get();
        $units = Unit::orderBy('name')->get();

        return view('inventory.create', compact('categories', 'foodItems', 'units'));
    }

    public function store(StoreInventoryItemRequest $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();

        try {
            $catInput = $request->input('category_id');
            $category = null;

            if ($catInput) {
                if (is_numeric($catInput)) {
                    $category = FoodCategory::find($catInput);
                } else {
                    $category = FoodCategory::where('name', $catInput)->orWhere('slug', $catInput)->first();
                    if (!$category) {
                        $category = FoodCategory::create([
                            'name' => (string)$catInput,
                            'slug' => \Illuminate\Support\Str::slug((string)$catInput, '-', null) ?: 'cat-' . uniqid(),
                            'icon' => 'fa-solid fa-folder',
                            'description' => 'دسته‌بندی سفارشی',
                        ]);
                    }
                }
            }

            $foodInput = $request->input('food_item_id');
            $foodItem = null;

            if (is_numeric($foodInput)) {
                $foodItem = FoodItem::find($foodInput);
            } else {
                $foodItem = FoodItem::where('name', $foodInput)->first();
                if (!$foodItem) {
                    $unit = Unit::findOrFail((int)$request->input('unit_id'));
                    $type = $unit->type ?? 'weight';
                    $defaultCatId = $category?->id ?? (FoodCategory::first()?->id ?? 1);

                    $foodItem = FoodItem::create([
                        'category_id' => $defaultCatId,
                        'name' => (string)$foodInput,
                        'slug' => \Illuminate\Support\Str::slug((string)$foodInput, '-', null) ?: 'food-' . uniqid(),
                        'default_unit_id' => $unit->id,
                        'inventory_type' => $type,
                        'is_countable' => $type === 'count',
                        'is_weighable' => $type === 'weight',
                        'is_volumetric' => $type === 'volume',
                    ]);

                    $foodItem->allowedUnits()->syncWithoutDetaching([$unit->id]);
                }
            }

            if (!$foodItem) {
                throw new Exception('ماده غذایی یافت نشد.');
            }

            $inventoryItem = $this->inventoryService->addOrIncrease(
                user: $user,
                foodItemId: $foodItem->id,
                quantity: (float)$request->input('quantity'),
                unitId: (int)$request->input('unit_id'),
                minQuantity: $request->filled('minimum_quantity') ? (float)$request->input('minimum_quantity') : 0.0,
                expirationDate: $request->input('expiration_date'),
                notes: $request->input('notes'),
                reason: 'افزودن به موجودی انبار'
            );

            if ($request->wantsJson() || $request->ajax()) {
                $inventoryItem->refresh()->load(['foodItem.category', 'unit']);
                return response()->json([
                    'success' => true,
                    'message' => "«{$foodItem->name}» با موفقیت به انبار اضافه شد.",
                    'item' => [
                        'id' => $inventoryItem->id,
                        'food_item_id' => $inventoryItem->food_item_id,
                        'food_name' => $foodItem->name,
                        'category_name' => $foodItem->category?->persian_name ?? 'سایر',
                        'category_id' => $foodItem->category_id,
                        'category_icon' => $foodItem->category?->fa_icon ?? 'fa-solid fa-bowl-food',
                        'quantity' => (float)$inventoryItem->quantity,
                        'unit_id' => $inventoryItem->unit_id,
                        'unit_symbol' => $inventoryItem->unit?->symbol,
                        'unit_name' => $inventoryItem->unit?->name,
                        'minimum_quantity' => (float)$inventoryItem->minimum_quantity,
                        'expiration_date' => $inventoryItem->expiration_date?->format('Y-m-d'),
                        'formatted_expiration' => $inventoryItem->expiration_date?->format('Y/m/d'),
                        'notes' => $inventoryItem->notes,
                        'is_low_stock' => $inventoryItem->isLowStock(),
                        'is_expired' => $inventoryItem->isExpired(),
                        'is_expiring_soon' => $inventoryItem->isExpiringSoon(7),
                    ],
                ]);
            }

            return redirect()->route('inventory.index')
                ->with('success', "«{$foodItem->name}» با موفقیت به انبار اضافه شد.");
        } catch (InvalidArgumentException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function edit(InventoryItem $inventory): View
    {
        Gate::authorize('update', $inventory);

        $inventory->load(['foodItem.allowedUnits', 'unit']);
        $units = $inventory->foodItem->allowedUnits;

        return view('inventory.edit', compact('inventory', 'units'));
    }

    public function update(UpdateInventoryItemRequest $request, InventoryItem $inventory): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $inventory);

        try {
            $this->inventoryService->update(
                item: $inventory,
                newQuantity: (float)$request->input('quantity'),
                unitId: (int)$request->input('unit_id'),
                minQuantity: $request->filled('minimum_quantity') ? (float)$request->input('minimum_quantity') : 0.0,
                expirationDate: $request->input('expiration_date'),
                notes: $request->input('notes'),
                reason: 'ویرایش مشخصات کالا'
            );

            if ($request->wantsJson() || $request->ajax()) {
                $inventory->refresh()->load(['foodItem.category', 'unit']);
                return response()->json([
                    'success' => true,
                    'message' => 'موجودی انبار با موفقیت به‌روزرسانی شد.',
                    'item' => [
                        'id' => $inventory->id,
                        'food_item_id' => $inventory->food_item_id,
                        'food_name' => $inventory->foodItem?->name,
                        'category_name' => $inventory->foodItem?->category?->persian_name ?? 'سایر',
                        'category_id' => $inventory->foodItem?->category_id,
                        'category_icon' => $inventory->foodItem?->category?->fa_icon ?? 'fa-solid fa-bowl-food',
                        'quantity' => (float)$inventory->quantity,
                        'unit_id' => $inventory->unit_id,
                        'unit_symbol' => $inventory->unit?->symbol,
                        'unit_name' => $inventory->unit?->name,
                        'minimum_quantity' => (float)$inventory->minimum_quantity,
                        'expiration_date' => $inventory->expiration_date?->format('Y-m-d'),
                        'formatted_expiration' => $inventory->expiration_date?->format('Y/m/d'),
                        'notes' => $inventory->notes,
                        'is_low_stock' => $inventory->isLowStock(),
                        'is_expired' => $inventory->isExpired(),
                        'is_expiring_soon' => $inventory->isExpiringSoon(7),
                    ],
                ]);
            }

            return redirect()->route('inventory.index')
                ->with('success', 'موجودی انبار با موفقیت به‌روزرسانی شد.');
        } catch (InvalidArgumentException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy(Request $request, InventoryItem $inventory): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $inventory);

        $foodName = $inventory->foodItem?->name ?? 'کالا';
        $itemId = $inventory->id;
        $this->inventoryService->delete($inventory, 'حذف از انبار آشپزخانه');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "«{$foodName}» با موفقیت از انبار حذف شد.",
                'id' => $itemId,
            ]);
        }

        return redirect()->route('inventory.index')
            ->with('success', "«{$foodName}» با موفقیت از انبار حذف شد.");
    }

    public function adjust(AdjustInventoryQuantityRequest $request, InventoryItem $inventory): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $inventory);

        $action = $request->input('action');
        $amount = (float)$request->input('amount');
        $unitId = $request->filled('unit_id') ? (int)$request->input('unit_id') : null;
        $reason = $request->input('reason', $action === 'increase' ? 'افزایش سریع موجودی' : 'کاهش سریع موجودی');

        try {
            if ($action === 'increase') {
                $this->inventoryService->increaseQuantity($inventory, $amount, $unitId, $reason);
                $msg = 'موجودی با موفقیت افزایش یافت.';
            } else {
                $this->inventoryService->decreaseQuantity($inventory, $amount, $unitId, $reason);
                $msg = 'موجودی با موفقیت کاهش یافت.';
            }

            if ($request->wantsJson() || $request->ajax()) {
                $inventory->refresh()->load(['foodItem.category', 'unit']);
                return response()->json([
                    'success' => true,
                    'message' => $msg,
                    'item' => [
                        'id' => $inventory->id,
                        'quantity' => (float)$inventory->quantity,
                        'unit_symbol' => $inventory->unit?->symbol,
                        'is_low_stock' => $inventory->isLowStock(),
                        'is_expired' => $inventory->isExpired(),
                        'is_expiring_soon' => $inventory->isExpiringSoon(7),
                    ],
                ]);
            }

            return back()->with('success', $msg);
        } catch (InvalidArgumentException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    public function history(Request $request): View
    {
        $user = Auth::user();

        $query = InventoryTransaction::where('user_id', $user->id)
            ->with(['foodItem.category', 'unit'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('food_item_id')) {
            $query->where('food_item_id', $request->input('food_item_id'));
        }

        if ($request->filled('operation')) {
            $query->where('operation', $request->input('operation'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->input('to'));
        }

        $transactions = $query->paginate(20)->withQueryString();
        $foodItems = FoodItem::orderBy('name')->get();

        return view('inventory.history', compact('transactions', 'foodItems'));
    }
}
