<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FoodItemController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MealPlannerController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureAuthenticated;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Authentication
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/login/demo', [AuthController::class, 'demoLogin'])->name('login.demo');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated Application
Route::middleware([EnsureAuthenticated::class])->group(function () {
    Route::get('/', function () {
        return redirect()->to('/dashboard');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Kitchen Inventory
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/create', [InventoryController::class, 'create'])->name('inventory.create');
    Route::get('/inventory/history', [InventoryController::class, 'history'])->name('inventory.history');
    Route::get('/inventory-history', [InventoryController::class, 'history'])->name('inventory.history.alias');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::get('/inventory/{inventory}/edit', [InventoryController::class, 'edit'])->name('inventory.edit');
    Route::put('/inventory/{inventory}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::delete('/inventory/{inventory}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
    Route::post('/inventory/{inventory}/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');

    // Recipes
    Route::get('/recipes', [RecipeController::class, 'index'])->name('recipes.index');
    Route::get('/recipes/create', [RecipeController::class, 'create'])->name('recipes.create');
    Route::post('/recipes', [RecipeController::class, 'store'])->name('recipes.store');
    Route::get('/recipes/{recipe}', [RecipeController::class, 'show'])->name('recipes.show');
    Route::get('/recipes/{recipe}/edit', [RecipeController::class, 'edit'])->name('recipes.edit');
    Route::put('/recipes/{recipe}', [RecipeController::class, 'update'])->name('recipes.update');
    Route::delete('/recipes/{recipe}', [RecipeController::class, 'destroy'])->name('recipes.destroy');
    Route::post('/recipes/{recipe}/duplicate', [RecipeController::class, 'duplicate'])->name('recipes.duplicate');
    Route::post('/recipes/{recipe}/clone', [RecipeController::class, 'duplicate'])->name('recipes.clone');

    // Smart Meal Planner ("What Can I Cook?")
    Route::get('/what-can-i-cook', [MealPlannerController::class, 'suggestions'])->name('meals.suggestions');
    Route::get('/recipes/{recipe}/cook', [MealPlannerController::class, 'confirmScreen'])->name('meals.confirm');
    Route::post('/recipes/{recipe}/cook', [MealPlannerController::class, 'consume'])->name('meals.store');
    Route::post('/recipes/{recipe}/consume', [MealPlannerController::class, 'consume'])->name('meals.consume');
    Route::get('/meal-history', [MealPlannerController::class, 'history'])->name('meals.history');

    // Food Helpers & Live Search
    Route::get('/foods/search', [FoodItemController::class, 'search'])->name('foods.search');
    Route::post('/foods', [FoodItemController::class, 'store'])->name('foods.store');
    Route::get('/foods/{foodItem}/units', [FoodItemController::class, 'showUnits'])->name('foods.units');

    // User Management
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggleActive');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});
