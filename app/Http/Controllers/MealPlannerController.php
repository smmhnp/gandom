<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientInventoryException;
use App\Http\Requests\ConfirmMealRequest;
use App\Models\Meal;
use App\Models\Recipe;
use App\Services\MealConsumptionService;
use App\Services\MealSuggestionService;
use App\Services\RecipeAvailabilityService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MealPlannerController extends Controller
{
    public function __construct(
        protected MealSuggestionService $suggestionService,
        protected MealConsumptionService $consumptionService,
        protected RecipeAvailabilityService $availabilityService
    ) {}

    /**
     * "What Can I Cook?" page.
     */
    public function suggestions(Request $request): View|JsonResponse
    {
        $user = Auth::user();
        $targetServings = $request->filled('servings') ? (int)$request->input('servings') : null;

        $suggestions = $this->suggestionService->getSuggestions($user, $targetServings);

        $canCook = $suggestions['can_cook'];
        $almostAvailable = $suggestions['almost_available'];
        $allRanked = $suggestions['all_ranked'];

        if ($request->filled('max_time')) {
            $maxTime = (int)$request->input('max_time');
            $canCook = array_values(array_filter($canCook, fn($s) => $s['recipe']->total_time_minutes <= $maxTime));
            $almostAvailable = array_values(array_filter($almostAvailable, fn($s) => $s['recipe']->total_time_minutes <= $maxTime));
            $allRanked = array_values(array_filter($allRanked, fn($s) => $s['recipe']->total_time_minutes <= $maxTime));
        }

        $sort = $request->input('sort');
        if ($sort === 'time') {
            $sortByTime = fn($a, $b) => $a['recipe']->total_time_minutes <=> $b['recipe']->total_time_minutes;
            usort($canCook, $sortByTime);
            usort($almostAvailable, $sortByTime);
            usort($allRanked, $sortByTime);
        } elseif ($sort === 'difficulty') {
            $diffWeights = ['easy' => 1, 'medium' => 2, 'hard' => 3];
            $sortByDiff = fn($a, $b) => ($diffWeights[$a['recipe']->difficulty] ?? 2) <=> ($diffWeights[$b['recipe']->difficulty] ?? 2);
            usort($canCook, $sortByDiff);
            usort($almostAvailable, $sortByDiff);
            usort($allRanked, $sortByDiff);
        }

        $formatSuggestion = function ($item) {
            $recipe = $item['recipe'];
            $avail = $item['availability'];
            return [
                'recipe' => [
                    'id' => $recipe->id,
                    'title' => $recipe->title,
                    'description' => $recipe->description,
                    'servings' => (int)$recipe->servings,
                    'difficulty' => $recipe->difficulty,
                    'total_time_minutes' => (int)$recipe->total_time_minutes,
                    'ingredients_count' => $recipe->ingredients?->count() ?? 0,
                    'show_url' => route('recipes.show', $recipe),
                    'confirm_url' => route('meals.confirm', $recipe),
                ],
                'availability' => [
                    'isAvailable' => (bool)$avail->isAvailable,
                    'status' => $avail->status,
                    'score' => (int)$avail->score,
                    'missingCount' => (int)$avail->missingCount,
                    'shortages' => $avail->shortages,
                ],
                'uses_expiring' => (bool)($item['uses_expiring'] ?? false),
                'penalty' => (float)($item['penalty'] ?? 0),
                'penalty_reason' => (string)($item['penalty_reason'] ?? ''),
                'score' => (float)($item['score'] ?? 0),
            ];
        };

        $canCookFormatted = array_map($formatSuggestion, $canCook);
        $almostAvailableFormatted = array_map($formatSuggestion, $almostAvailable);

        $filters = [
            'meal_type' => $request->input('meal_type', ''),
            'max_time' => $request->input('max_time', ''),
            'sort' => $request->input('sort', 'smart_score'),
        ];

        if ($request->wantsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'canCook' => $canCookFormatted,
                'almostAvailable' => $almostAvailableFormatted,
                'filters' => $filters,
            ]);
        }

        return view('meals.suggestions', [
            'canCook' => $canCookFormatted,
            'canCookSuggestions' => $canCookFormatted,
            'almostAvailable' => $almostAvailableFormatted,
            'almostAvailableSuggestions' => $almostAvailableFormatted,
            'allRanked' => $allRanked,
            'targetServings' => $targetServings,
            'filters' => $filters,
        ]);
    }

    /**
     * Meal Confirmation Screen (Requirement 21).
     */
    public function confirmScreen(Request $request, Recipe $recipe): View
    {
        Gate::authorize('view', $recipe);

        $user = Auth::user();
        $servings = $request->filled('servings') ? (int)$request->input('servings') : $recipe->servings;
        if ($servings <= 0) {
            $servings = $recipe->servings;
        }

        $mealType = $request->input('meal_type', 'dinner');

        $recipe->load(['ingredients.foodItem', 'ingredients.unit']);

        $availability = $this->availabilityService->evaluate($recipe, $user, $servings);

        return view('meals.confirm', compact('recipe', 'availability', 'servings', 'mealType'));
    }

    /**
     * Execute confirmed meal: Deduct inventory transactionally.
     */
    public function consume(ConfirmMealRequest $request): RedirectResponse|JsonResponse
    {
        $user = Auth::user();
        $recipe = Recipe::findOrFail($request->input('recipe_id'));

        Gate::authorize('view', $recipe);

        try {
            $eatenAt = $request->filled('eaten_at') ? \Carbon\Carbon::parse($request->input('eaten_at')) : null;

            $meal = $this->consumptionService->consume(
                user: $user,
                recipe: $recipe,
                servings: (int)$request->input('servings'),
                mealType: $request->input('meal_type'),
                notes: $request->input('notes'),
                allowShortage: $request->boolean('allow_shortage'),
                eatenAt: $eatenAt
            );

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => "پخت وعده غذایی ({$recipe->title}) با موفقیت ثبت شد و مقادیر از موجودی انبار کسر گردید.",
                    'redirect_url' => route('meals.history'),
                ]);
            }

            return redirect()->route('meals.history')
                ->with('success', "پخت وعده غذایی ({$recipe->title}) با موفقیت ثبت شد و مقادیر از موجودی انبار کسر گردید.");
        } catch (InsufficientInventoryException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'shortages' => $e->getShortages(),
                ], 422);
            }

            return back()->withInput()->with('insufficient_error', [
                'message' => $e->getMessage(),
                'shortages' => $e->getShortages(),
            ]);
        } catch (Exception $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Meal History (Requirement 23).
     */
    public function history(Request $request): View
    {
        $user = Auth::user();

        $query = Meal::where('user_id', $user->id)
            ->with(['recipe', 'items.foodItem', 'items.unit'])
            ->orderBy('eaten_at', 'desc');

        if ($request->filled('recipe_id')) {
            $query->where('recipe_id', $request->input('recipe_id'));
        }

        if ($request->filled('meal_type')) {
            $query->where('meal_type', $request->input('meal_type'));
        }

        if ($request->filled('date')) {
            $query->whereDate('eaten_at', $request->input('date'));
        }

        if ($request->filled('from')) {
            $query->whereDate('eaten_at', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('eaten_at', '<=', $request->input('to'));
        }

        $meals = $query->paginate(15)->withQueryString();
        $recipes = Recipe::where('user_id', $user->id)->orderBy('title')->get();

        return view('meals.history', compact('meals', 'recipes'));
    }
}
