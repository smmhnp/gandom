<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Meal;
use App\Models\Recipe;
use App\Services\InventoryService;
use App\Services\MealSuggestionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected MealSuggestionService $suggestionService
    ) {}

    public function index(Request $request): View
    {
        $user = Auth::user();
        if (!$user) {
            $user = User::first() ?? User::findOrCreateDemoUser();
            Auth::login($user);
        }

        // Stats
        $totalIngredients = InventoryItem::where('user_id', $user->id)
            ->where('quantity', '>', 0)
            ->count();

        $lowStockItems = $this->inventoryService->getLowStockItems($user);
        $expiringSoonItems = $this->inventoryService->getExpiringSoonItems($user, 7);

        $totalRecipes = Recipe::where('user_id', $user->id)->count();

        $startOfWeek = Carbon::now()->startOfWeek();
        $mealsThisWeek = Meal::where('user_id', $user->id)
            ->where('eaten_at', '>=', $startOfWeek)
            ->count();

        $recentMeals = Meal::where('user_id', $user->id)
            ->with(['recipe', 'items.foodItem', 'items.unit'])
            ->orderBy('eaten_at', 'desc')
            ->limit(5)
            ->get();

        // Meal suggestions
        $suggestions = $this->suggestionService->getSuggestions($user);
        $canCookCount = count($suggestions['can_cook']);
        $almostAvailableCount = count($suggestions['almost_available']);

        // Top 3 suggestions for dashboard
        $topSuggestions = array_slice($suggestions['can_cook'], 0, 3);
        $topAlmost = array_slice($suggestions['almost_available'], 0, 2);

        return view('dashboard.index', compact(
            'totalIngredients',
            'lowStockItems',
            'expiringSoonItems',
            'totalRecipes',
            'mealsThisWeek',
            'recentMeals',
            'canCookCount',
            'almostAvailableCount',
            'topSuggestions',
            'topAlmost'
        ));
    }
}
