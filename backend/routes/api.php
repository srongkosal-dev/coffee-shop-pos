<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DiningTableController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\ExpenseCategoryController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\IngredientController;
use App\Http\Controllers\Api\V1\ModifierGroupController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\PurchaseController;
use App\Http\Controllers\Api\V1\RecipeController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SaleController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\StockController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Coffee Shop POS API — version 1  (every URL starts with /api/v1)
|--------------------------------------------------------------------------
| Access levels:
|   any logged-in, active user  → middleware 'role'
|   admin + manager             → middleware 'role:admin,manager'
|   admin only                  → middleware 'role:admin'
*/

Route::prefix('v1')->group(function () {

    // Public: login (max 10 attempts per minute per IP).
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'role'])->group(function () {

        // ---- Everyone (admin, manager, cashier) ----
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::get('categories', [CategoryController::class, 'index']);
        Route::get('categories/{category}', [CategoryController::class, 'show']);
        Route::get('products', [ProductController::class, 'index']);
        Route::get('products/{product}', [ProductController::class, 'show']);
        Route::get('dining-tables', [DiningTableController::class, 'index']);
        Route::get('payment-methods', [PaymentController::class, 'methods']);
        Route::get('settings', [SettingController::class, 'index']);

        // POS and sales
        Route::get('sales', [SaleController::class, 'index']);
        Route::post('sales', [SaleController::class, 'store']);
        Route::get('sales/{sale}', [SaleController::class, 'show']);
        Route::patch('sales/{sale}/status', [SaleController::class, 'updateStatus']);
        Route::post('sales/{sale}/cancel', [SaleController::class, 'cancel']);   // SalePolicy: admin/manager
        Route::post('sales/{sale}/payments', [PaymentController::class, 'store']);
        Route::get('payments', [PaymentController::class, 'index']);

        // ---- Admin + Manager ----
        Route::middleware('role:admin,manager')->group(function () {
            Route::get('dashboard', [DashboardController::class, 'index']);

            Route::apiResource('employees', EmployeeController::class);

            Route::post('categories', [CategoryController::class, 'store']);
            Route::put('categories/{category}', [CategoryController::class, 'update']);
            Route::delete('categories/{category}', [CategoryController::class, 'destroy']);

            Route::post('products', [ProductController::class, 'store']);
            Route::post('products/{product}', [ProductController::class, 'update']); // POST so images can be uploaded
            Route::put('products/{product}', [ProductController::class, 'update']);
            Route::delete('products/{product}', [ProductController::class, 'destroy']);

            Route::post('dining-tables', [DiningTableController::class, 'store']);
            Route::put('dining-tables/{diningTable}', [DiningTableController::class, 'update']);
            Route::delete('dining-tables/{diningTable}', [DiningTableController::class, 'destroy']);

            Route::apiResource('modifier-groups', ModifierGroupController::class);
            Route::apiResource('ingredients', IngredientController::class);
            Route::post('ingredients/{ingredient}', [IngredientController::class, 'update']); // POST so images can be uploaded
            Route::get('products/{product}/recipe', [RecipeController::class, 'show']);
            Route::put('products/{product}/recipe', [RecipeController::class, 'update']);
            Route::get('stock-movements', [StockController::class, 'movements']);
            Route::post('ingredients/{ingredient}/adjust', [StockController::class, 'adjust']);

            Route::apiResource('suppliers', SupplierController::class);
            Route::apiResource('purchases', PurchaseController::class)->except('destroy');
            Route::post('purchases/{purchase}/receive', [PurchaseController::class, 'receive']);
            Route::post('purchases/{purchase}/cancel', [PurchaseController::class, 'cancel']);

            Route::apiResource('expense-categories', ExpenseCategoryController::class)->except('show');
            Route::apiResource('expenses', ExpenseController::class);

            Route::get('reports/daily', [ReportController::class, 'daily']);
            Route::get('reports/monthly', [ReportController::class, 'monthly']);
            Route::get('reports/yearly', [ReportController::class, 'yearly']);
        });

        // ---- Admin only ----
        Route::middleware('role:admin')->group(function () {
            Route::get('roles', [UserController::class, 'roles']);
            Route::apiResource('users', UserController::class);
            Route::put('settings', [SettingController::class, 'update']);
            Route::get('audit-logs', [AuditLogController::class, 'index']);
        });
    });
});
