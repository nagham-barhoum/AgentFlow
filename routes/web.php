<?php

use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SupportTicketController;
use App\Models\Document;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('welcome');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::get('documents/create', [DocumentController::class, 'create'])->can('create', Document::class)->name('documents.create');
    Route::get('documents/{document}', [DocumentController::class, 'show'])
        ->can('view', 'document')->name('documents.show');
    Route::get('documents/{document}/versions/{version}/preview', [DocumentController::class, 'previewVersion'])
        ->scopeBindings()->can('view', 'document')->name('documents.versions.preview');
    Route::get('documents/{document}/versions/{version}/download', [DocumentController::class, 'downloadVersion'])
        ->scopeBindings()->can('view', 'document')->name('documents.versions.download');
    Route::get('documents/{document}/preview', [DocumentController::class, 'preview'])
        ->can('view', 'document')->name('documents.preview');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])
        ->can('view', 'document')->name('documents.download');
    Route::patch('documents/{document}/status', [DocumentController::class, 'updateStatus'])->name('documents.status.update');
    Route::post('documents/{document}/versions', [DocumentController::class, 'storeVersion'])->name('documents.versions.store');
    Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');

    Route::get('dashboard', DashboardController::class)->name('dashboard');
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

Route::middleware(['auth', 'can:access-support-tickets'])->prefix('support-tickets')->name('support-tickets.')->group(function () {
    Route::get('/', [SupportTicketController::class, 'index'])->name('index');
    Route::get('create', [SupportTicketController::class, 'create'])->name('create');
    Route::post('/', [SupportTicketController::class, 'store'])->name('store');
    Route::get('{supportTicket}', [SupportTicketController::class, 'show'])->name('show');
    Route::post('{supportTicket}/comments', [SupportTicketController::class, 'comment'])->name('comments.store');
    Route::patch('{supportTicket}/status', [SupportTicketController::class, 'updateStatus'])->name('status.update');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
