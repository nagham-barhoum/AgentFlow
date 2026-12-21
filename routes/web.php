<?php

use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('dashboard');
    })->name('dashboard');
});

Route::middleware(['auth', 'can:create-staff'])->prefix('admin/staff')->name('admin.staff.')->group(function () {
    Route::get('create', [StaffController::class, 'create'])->name('create');
    Route::post('/', [StaffController::class, 'store'])->name('store');
});

Route::resource('customers', CustomerController::class)
    ->except('destroy')
    ->middleware(['auth', 'can:access-customers']);

Route::middleware(['auth', 'can:access-orders'])->prefix('orders')->name('orders.')->group(function () {
    Route::get('/', [OrderController::class, 'index'])->name('index');
    Route::get('create', [OrderController::class, 'create'])->name('create');
    Route::post('/', [OrderController::class, 'store'])->name('store');
    Route::get('{order}', [OrderController::class, 'show'])->name('show');
    Route::patch('{order}/status', [OrderController::class, 'updateStatus'])->name('status.update');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
