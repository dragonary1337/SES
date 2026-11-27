<?php

use App\Http\Controllers\AcademicCatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnrollmentController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SwitchUserController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::post('switch-user', SwitchUserController::class)->name('switch-user');

Route::get('dashboard', DashboardController::class)->name('dashboard');

Route::get('reports', [ReportsController::class, 'index'])->name('reports.index');
Route::get('reports/export', [ReportsController::class, 'export'])->name('reports.export');

foreach (['departments', 'programs', 'subjects', 'instructors', 'sections', 'payment-methods', 'students'] as $catalog) {
    Route::prefix($catalog)->name($catalog.'.')->controller(AcademicCatalogController::class)->group(function () use ($catalog): void {
        Route::get('/', 'index')->name('index')->defaults('catalog', $catalog);
        Route::get('create', 'create')->name('create')->defaults('catalog', $catalog)->middleware('staff');
        Route::post('/', 'store')->name('store')->defaults('catalog', $catalog)->middleware('staff');
        Route::get('{record}', 'show')->name('show')->defaults('catalog', $catalog);
        Route::get('{record}/edit', 'edit')->name('edit')->defaults('catalog', $catalog)->middleware('staff');
        Route::put('{record}', 'update')->name('update')->defaults('catalog', $catalog)->middleware('staff');
        Route::delete('{record}', 'destroy')->name('destroy')->defaults('catalog', $catalog)->middleware('staff');
    });
}

Route::get('enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');

Route::middleware('staff')->group(function (): void {
    Route::get('enrollments/create', [EnrollmentController::class, 'create'])->name('enrollments.create');
    Route::post('enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
    Route::post('enrollments/{enrollment}/drop', [EnrollmentController::class, 'drop'])->name('enrollments.drop');
    Route::get('payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
});

Route::middleware('admin')->group(function (): void {
    Route::get('users', [UserManagementController::class, 'index'])->name('users.index');
    Route::post('users', [UserManagementController::class, 'store'])->name('users.store');
    Route::patch('users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    Route::delete('users/{user}', [UserManagementController::class, 'destroy'])->name('users.destroy');
});
