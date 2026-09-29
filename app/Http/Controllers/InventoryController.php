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
use Exception;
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

        $stats = [
            'total_items' => $items->count(),
            'low_stock_count' => $items->filter->isLowStock()->count(),
            'expiring_count' => $items->filter->isExpiringSoon(7)->count(),
        ];

        return view('inventory.index', compact('items', 'groupedItems', 'categories', 'filters', 'stats'));
    }

    public function create(): View
    {
        $categories = FoodCategory::roots()->with('children')->orderBy('name')->get();
        $foodItems = FoodItem::with(['allowedUnits', 'defaultUnit', 'category'])->orderBy('name')->get();
        $units = Unit::orderBy('name')->get();

        return view('inventory.create', compact('categories', 'foodItems', 'units'));
    }

    public function store(StoreInventoryItemRequest $request): RedirectResponse
    {
        $user = Auth::user();

        try {
            $this->inventoryService->addOrIncrease(
                user: $user,
                foodItemId: (int)$request->input('food_item_id'),
                quantity: (float)$request->input('quantity'),
                unitId: (int)$request->input('unit_id'),
                minQuantity: $request->filled('minimum_quantity') ? (float)$request->input('minimum_quantity') : 0.0,
                expirationDate: $request->input('expiration_date'),
                notes: $request->input('notes'),
                reason: 'افزودن به موجودی انبار'
            );

            return redirect()->route('inventory.index')
                ->with('success', 'ماده غذایی با موفقیت به انبار اضافه شد.');
        } catch (Exception $e) {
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

    public function update(UpdateInventoryItemRequest $request, InventoryItem $inventory): RedirectResponse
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

            return redirect()->route('inventory.index')
                ->with('success', 'موجودی انبار با موفقیت به‌روزرسانی شد.');
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy(InventoryItem $inventory): RedirectResponse
    {
        Gate::authorize('delete', $inventory);

        $foodName = $inventory->foodItem?->name ?? 'کالا';
        $this->inventoryService->delete($inventory, 'حذف از انبار آشپزخانه');

        return redirect()->route('inventory.index')
            ->with('success', "«{$foodName}» با موفقیت از انبار حذف شد.");
    }

    public function adjust(AdjustInventoryQuantityRequest $request, InventoryItem $inventory): RedirectResponse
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

            return back()->with('success', $msg);
        } catch (Exception $e) {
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
