<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\Meal;
use App\Models\Recipe;
use App\Models\User;
use App\Support\RecipeAvailabilityResult;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class MealSuggestionService
{
    public function __construct(
        protected RecipeAvailabilityService $availabilityService,
        protected InventoryService $inventoryService
    ) {}

    /**
     * Get sorted and prioritized suggestions for a user.
     *
     * @return array{can_cook: array, almost_available: array, all_ranked: array}
     */
    public function getSuggestions(User $user, ?int $targetServings = null): array
    {
        // 1. Fetch user inventory and recipes with relations
        $inventory = InventoryItem::where('user_id', $user->id)
            ->with(['unit', 'foodItem'])
            ->get();

        $recipes = Recipe::where('user_id', $user->id)
            ->with(['ingredients.foodItem', 'ingredients.unit', 'steps'])
            ->get();

        if ($recipes->isEmpty()) {
            return [
                'can_cook' => [],
                'almost_available' => [],
                'all_ranked' => [],
            ];
        }

        // 2. Fetch user's recent meals for penalty calculation
        $recentMeals = Meal::where('user_id', $user->id)
            ->where('eaten_at', '>=', Carbon::now()->subDays(14))
            ->orderBy('eaten_at', 'desc')
            ->get()
            ->groupBy('recipe_id');

        // 3. Find expiring food items to prioritize cooking them
        $expiringFoodIds = $inventory->filter(function ($item) {
            return $item->isExpiringSoon(4);
        })->pluck('food_item_id')->toArray();

        $rankedSuggestions = [];

        foreach ($recipes as $recipe) {
            $servings = $targetServings ?? $recipe->servings;
            $availability = $this->availabilityService->evaluate($recipe, $user, $servings, $inventory);

            // Calculate Recent Meal Penalty
            $lastMeal = $recentMeals->has($recipe->id) ? $recentMeals->get($recipe->id)->first() : null;
            $penaltyData = $this->calculateRecentMealPenalty($lastMeal);

            // Calculate Priority Score
            $priorityScore = $this->calculatePriorityScore(
                $recipe,
                $availability,
                $penaltyData['penalty'],
                $expiringFoodIds
            );

            $rankedSuggestions[] = [
                'recipe' => $recipe,
                'availability' => $availability,
                'target_servings' => $servings,
                'priority_score' => $priorityScore,
                'score' => $priorityScore,
                'last_eaten_at' => $lastMeal?->eaten_at,
                'last_eaten_human' => $lastMeal ? Carbon::parse($lastMeal->eaten_at)->diffForHumans() : null,
                'penalty' => $penaltyData['penalty'],
                'penalty_reason' => $penaltyData['reason'],
                'uses_expiring' => $this->recipeUsesExpiringIngredients($recipe, $expiringFoodIds),
            ];
        }

        // Sort all suggestions by priority score descending
        usort($rankedSuggestions, function ($a, $b) {
            if ($a['availability']->isAvailable !== $b['availability']->isAvailable) {
                return $a['availability']->isAvailable ? -1 : 1;
            }
            return $b['priority_score'] <=> $a['priority_score'];
        });

        $canCook = array_filter($rankedSuggestions, fn ($item) => $item['availability']->isAvailable);
        $almostAvailable = array_filter(
            $rankedSuggestions,
            fn ($item) => !$item['availability']->isAvailable && $item['availability']->status === 'almost_available'
        );

        // Sort almost available by score desc, then missing count asc
        usort($almostAvailable, function ($a, $b) {
            if ($a['availability']->score !== $b['availability']->score) {
                return $b['availability']->score <=> $a['availability']->score;
            }
            return $a['availability']->missingCount <=> $b['availability']->missingCount;
        });

        return [
            'can_cook' => array_values($canCook),
            'almost_available' => array_values($almostAvailable),
            'all_ranked' => $rankedSuggestions,
        ];
    }

    /**
     * Calculate penalty based on how recently the recipe was consumed.
     */
    protected function calculateRecentMealPenalty(?Meal $lastMeal): array
    {
        if (!$lastMeal || !$lastMeal->eaten_at) {
            return ['penalty' => 0, 'reason' => null];
        }

        $hoursAgo = Carbon::parse($lastMeal->eaten_at)->diffInHours(Carbon::now());

        if ($hoursAgo < 24) {
            return [
                'penalty' => 50,
                'reason' => 'Consumed in the last 24 hours',
            ];
        } elseif ($hoursAgo < 72) {
            return [
                'penalty' => 30,
                'reason' => 'Consumed in the last 3 days',
            ];
        } elseif ($hoursAgo < 168) { // 7 days
            return [
                'penalty' => 15,
                'reason' => 'Consumed in the last week',
            ];
        }

        return ['penalty' => 0, 'reason' => null];
    }

    /**
     * Compute comprehensive priority score.
     */
    protected function calculatePriorityScore(
        Recipe $recipe,
        RecipeAvailabilityResult $availability,
        int $penalty,
        array $expiringFoodIds
    ): float {
        // Base score is the availability score (0 - 100)
        $score = $availability->score;

        // Bonus for utilizing home ingredients (0 - 15)
        if ($availability->requiredCount > 0) {
            $utilizationRatio = $availability->satisfiedCount / $availability->requiredCount;
            $score += ($utilizationRatio * 15.0);
        }

        // Bonus if recipe utilizes ingredients expiring soon (+15)
        if ($this->recipeUsesExpiringIngredients($recipe, $expiringFoodIds)) {
            $score += 15.0;
        }

        // Quick meal bonus (up to 10 points for meals taking under 30 mins)
        $totalTime = $recipe->total_time_minutes;
        if ($totalTime > 0 && $totalTime <= 30) {
            $score += max(0, 10 - ($totalTime / 3));
        }

        // Subtract recent meal penalty
        $score -= $penalty;

        return round(max(0.0, $score), 2);
    }

    protected function recipeUsesExpiringIngredients(Recipe $recipe, array $expiringFoodIds): bool
    {
        if (empty($expiringFoodIds)) {
            return false;
        }

        foreach ($recipe->ingredients as $ingredient) {
            if (in_array($ingredient->food_item_id, $expiringFoodIds, true)) {
                return true;
            }
        }

        return false;
    }
}
