<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecipeRequest;
use App\Http\Requests\UpdateRecipeRequest;
use App\Models\FoodCategory;
use App\Models\FoodItem;
use App\Models\InventoryItem;
use App\Models\Recipe;
use App\Models\Unit;
use App\Services\RecipeAvailabilityService;
use App\Services\RecipeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RecipeController extends Controller
{
    public function __construct(
        protected RecipeService $recipeService,
        protected RecipeAvailabilityService $availabilityService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $user = Auth::user();

        $query = Recipe::where('user_id', $user->id)
            ->with(['ingredients.foodItem', 'ingredients.unit']);

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('difficulties')) {
            $diffs = array_filter((array)$request->input('difficulties'));
            if (!empty($diffs)) {
                $query->whereIn('difficulty', $diffs);
            }
        } elseif ($request->filled('difficulty')) {
            $query->where('difficulty', $request->input('difficulty'));
        }

        if ($request->filled('max_time')) {
            $maxTime = (int)$request->input('max_time');
            $query->whereRaw('(preparation_time + cooking_time) <= ?', [$maxTime]);
        }

        $recipes = $query->latest()->get();

        // Evaluate availability for each recipe against user inventory
        $inventory = InventoryItem::where('user_id', $user->id)->with('unit')->get();
        $evaluatedRecipes = $recipes->map(function ($recipe) use ($user, $inventory) {
            $availability = $this->availabilityService->evaluate($recipe, $user, $recipe->servings, $inventory);
            return [
                'recipe' => [
                    'id' => $recipe->id,
                    'title' => $recipe->title,
                    'description' => $recipe->description,
                    'servings' => (int)$recipe->servings,
                    'difficulty' => $recipe->difficulty,
                    'preparation_time' => (int)$recipe->preparation_time,
                    'cooking_time' => (int)$recipe->cooking_time,
                    'total_time_minutes' => (int)$recipe->total_time_minutes,
                    'ingredients_count' => $recipe->ingredients->count(),
                    'show_url' => route('recipes.show', $recipe),
                    'confirm_url' => route('meals.confirm', $recipe),
                ],
                'availability' => [
                    'isAvailable' => (bool)$availability->isAvailable,
                    'status' => $availability->status,
                    'score' => (int)$availability->score,
                    'missingCount' => (int)$availability->missingCount,
                    'shortages' => $availability->shortages,
                ],
            ];
        });

        // Filter by availability if requested
        if ($request->filled('availability')) {
            $avFilter = $request->input('availability');
            if ($avFilter === 'can_cook') {
                $evaluatedRecipes = $evaluatedRecipes->filter(fn ($item) => $item['availability']['isAvailable']);
            } elseif ($avFilter === 'almost_available') {
                $evaluatedRecipes = $evaluatedRecipes->filter(
                    fn ($item) => !$item['availability']['isAvailable'] && $item['availability']['status'] === 'almost_available'
                );
            }
        }

        $formattedRecipes = $evaluatedRecipes->values()->all();

        $filters = [
            'search' => $request->input('search', ''),
            'difficulty' => $request->input('difficulty', ''),
            'difficulties' => (array)$request->input('difficulties', []),
            'max_time' => $request->input('max_time', ''),
            'availability' => $request->input('availability', ''),
        ];

        if ($request->wantsJson() || $request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'recipes' => $formattedRecipes,
                'total' => count($formattedRecipes),
                'filters' => $filters,
            ]);
        }

        return view('recipes.index', [
            'recipes' => $formattedRecipes,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        $foodItems = FoodItem::with(['category', 'allowedUnits', 'defaultUnit'])->orderBy('name')->get();
        $categories = FoodCategory::roots()->with('children')->orderBy('name')->get();
        $units = Unit::orderBy('name')->get();

        return view('recipes.create', compact('foodItems', 'categories', 'units'));
    }

    public function store(StoreRecipeRequest $request): RedirectResponse
    {
        $user = Auth::user();

        $recipe = $this->recipeService->create(
            user: $user,
            data: $request->only([
                'title',
                'description',
                'servings',
                'preparation_time',
                'cooking_time',
                'difficulty',
                'instructions',
                'notes',
            ]),
            ingredients: $request->input('ingredients', []),
            steps: $request->input('steps', [])
        );

        return redirect()->route('recipes.show', $recipe)
            ->with('success', 'دستور پخت جدید با موفقیت ایجاد شد.');
    }

    public function show(Request $request, Recipe $recipe): View
    {
        Gate::authorize('view', $recipe);

        $user = Auth::user();
        $servings = $request->filled('servings') ? (int)$request->input('servings') : $recipe->servings;
        if ($servings <= 0) {
            $servings = $recipe->servings;
        }

        $recipe->load(['ingredients.foodItem.category', 'ingredients.unit', 'steps']);

        $availability = $this->availabilityService->evaluate($recipe, $user, $servings);

        return view('recipes.show', compact('recipe', 'availability', 'servings'));
    }

    public function edit(Recipe $recipe): View
    {
        Gate::authorize('update', $recipe);

        $recipe->load(['ingredients.foodItem', 'ingredients.unit', 'steps']);
        $foodItems = FoodItem::with(['category', 'allowedUnits', 'defaultUnit'])->orderBy('name')->get();
        $units = Unit::orderBy('name')->get();

        return view('recipes.edit', compact('recipe', 'foodItems', 'units'));
    }

    public function update(UpdateRecipeRequest $request, Recipe $recipe): RedirectResponse
    {
        Gate::authorize('update', $recipe);

        $this->recipeService->update(
            recipe: $recipe,
            data: $request->only([
                'title',
                'description',
                'servings',
                'preparation_time',
                'cooking_time',
                'difficulty',
                'instructions',
                'notes',
            ]),
            ingredients: $request->input('ingredients', []),
            steps: $request->input('steps', [])
        );

        return redirect()->route('recipes.show', $recipe)
            ->with('success', 'دستور پخت با موفقیت به‌روزرسانی شد.');
    }

    public function destroy(Recipe $recipe): RedirectResponse
    {
        Gate::authorize('delete', $recipe);

        $this->recipeService->delete($recipe);

        return redirect()->route('recipes.index')
            ->with('success', 'دستور پخت با موفقیت حذف شد.');
    }

    public function duplicate(Recipe $recipe): RedirectResponse
    {
        Gate::authorize('duplicate', $recipe);

        $user = Auth::user();
        $copy = $this->recipeService->duplicate($recipe, $user);

        return redirect()->route('recipes.edit', $copy)
            ->with('success', 'دستور شبیه‌سازی شد؛ اکنون می‌توانید نسخه اختصاصی خود را ویرایش کنید.');
    }
}
