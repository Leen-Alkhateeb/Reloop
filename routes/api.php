<?php

use App\Http\Controllers\Api\AdminAdjustmentController;
use App\Http\Controllers\Api\AdminCategoryController;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\AdminHubController;
use App\Http\Controllers\Api\AdminInspectionController;
use App\Http\Controllers\Api\AdminListingController;
use App\Http\Controllers\Api\AdminOrderController;
use App\Http\Controllers\Api\AdminReportController;
use App\Http\Controllers\Api\AdminRewardController;
use App\Http\Controllers\Api\AdminUserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'active', 'verified', 'role:admin'])
    ->prefix('admin')
    ->name('api.admin.')
    ->group(function (): void {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

        Route::apiResource('categories', AdminCategoryController::class);
        Route::apiResource('listings', AdminListingController::class)
            ->parameters(['listings' => 'product']);
        Route::apiResource('hubs', AdminHubController::class);
        Route::apiResource('rewards', AdminRewardController::class);

        Route::get('/inspections', [AdminInspectionController::class, 'index'])->name('inspections.index');
        Route::get('/inspections/{submission}', [AdminInspectionController::class, 'show'])->name('inspections.show');
        Route::patch('/inspections/{submission}/read', [AdminInspectionController::class, 'markRead'])->name('inspections.read');
        Route::patch('/inspections/{submission}/review', [AdminInspectionController::class, 'review'])
            ->name('inspections.review');
        Route::post('/inspections/{submission}/visit', [AdminInspectionController::class, 'confirmDropOffVisit'])
            ->name('inspections.visit');

        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.role');
        Route::patch('/users/{user}/active', [AdminUserController::class, 'updateActive'])->name('users.active');

        Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::patch('/orders/{order}/reviewed', [AdminOrderController::class, 'markReviewed'])->name('orders.reviewed');
        Route::post('/orders/{order}/note', [AdminOrderController::class, 'sendNote'])->name('orders.note');
        Route::patch('/orders/{order}/approve', [AdminOrderController::class, 'approve'])->name('orders.approve');
        Route::get('/sales', [AdminOrderController::class, 'sales'])->name('sales.index');
        Route::post('/wallet-adjustments', [AdminAdjustmentController::class, 'wallet'])->name('wallet-adjustments.store');
        Route::post('/sales/{sale}/adjustments', [AdminAdjustmentController::class, 'sale'])->name('sales.adjustments.store');

        Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::patch('/reports/{report}', [AdminReportController::class, 'update'])->name('reports.update');
    });
