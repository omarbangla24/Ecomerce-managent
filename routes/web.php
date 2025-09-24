<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\ManualOrderController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderActionController;
use App\Http\Controllers\CourierController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\OrderTaskController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OrderBulkController;
use App\Http\Controllers\SavedViewController;
use App\Http\Controllers\Webhooks\WooWebhookController;
use App\Http\Controllers\SiteSyncController; // <-- add this
use App\Http\Controllers\LabelController;

Route::get('/', fn () => view('welcome'));

Route::get('/dashboard', fn () => view('dashboard'))
    ->middleware(['auth','verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
// আগে যেগুলো ছিল:
Route::post('/orders/notes', [OrderActionController::class, 'addNote'])->name('orders.notes.add');
Route::get('/orders/{order}/notes', [OrderActionController::class, 'list'])->name('orders.notes.list');

// নতুন দুইটা:
Route::patch('/orders/notes/{note}', [OrderActionController::class, 'updateNote'])->name('orders.notes.update');
Route::delete('/orders/notes/{note}', [OrderActionController::class, 'deleteNote'])->name('orders.notes.delete');
// Manage saved label templates (optional UI)
    Route::get('/labels', [LabelController::class,'index'])->name('labels.index');
    Route::post('/labels', [LabelController::class,'store'])->name('labels.store');
    Route::patch('/labels/{labelTemplate}', [LabelController::class,'update'])->name('labels.update');
    Route::delete('/labels/{labelTemplate}', [LabelController::class,'destroy'])->name('labels.destroy');

    // Bulk print labels for selected orders
    Route::post('/orders/labels/print', [LabelController::class,'print'])->name('orders.labels.print');

    // Quick import from Woo (per site)
Route::post('/sites/{site}/import-recent', [SiteSyncController::class, 'importRecent'])
    ->name('sites.import.recent');

Route::post('/sites/{site}/import-one', [SiteSyncController::class, 'importOne'])
    ->name('sites.import.one');
    // Sites
    Route::resource('sites', SiteController::class);

    // Orders
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/export', [OrderController::class, 'exportCsv'])->name('orders.export.csv');
    Route::post('/orders/print', [OrderController::class, 'print'])->name('orders.print');
    Route::get('/orders/{order}/invoice', [InvoiceController::class,'show'])->name('orders.invoice');

    // Manual orders
    Route::get('/orders/create', [ManualOrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [ManualOrderController::class, 'store'])->name('orders.store');
    Route::get('/sites/{site}/products', [ManualOrderController::class, 'siteProducts'])->name('sites.products');
    Route::get('/sites/{site}/shipping-charge', [ManualOrderController::class, 'siteShipping'])->name('sites.shipping');

    // Inline actions
    Route::post('/orders/notes', [OrderActionController::class, 'addNote'])->name('orders.notes.add');
    Route::patch('/orders/{order}/status', [OrderActionController::class, 'updateStatus'])->name('orders.status.update');

    // Bulk status
    Route::post('/orders/bulk-status', [OrderBulkController::class,'bulkStatus'])->name('orders.bulk.status');

    // Tasks
    Route::get('/orders/{order}/tasks', [OrderTaskController::class,'index'])->name('orders.tasks.index');
    Route::post('/orders/{order}/tasks', [OrderTaskController::class,'store'])->name('orders.tasks.store');
    Route::patch('/orders/tasks/{task}', [OrderTaskController::class,'update'])->name('orders.tasks.update');

    // Analytics
    Route::get('/analytics/geo', [AnalyticsController::class,'geo'])->name('analytics.geo');
    Route::get('/analytics/geo/data', [AnalyticsController::class,'geoData'])->name('analytics.geo.data');

    // Customer history
    Route::get('/customers/history', [CustomerController::class, 'history'])->name('customers.history');
    Route::get('/customers/history/search', [CustomerController::class, 'search'])->name('customers.history.search');

    // Couriers
    Route::get('/couriers', [CourierController::class, 'index'])->name('couriers.index');
    Route::post('/couriers', [CourierController::class, 'store'])->name('couriers.store');
    Route::patch('/couriers/{courier}', [CourierController::class, 'update'])->name('couriers.update');

    // Saved views
    Route::post('/views', [SavedViewController::class,'store'])->name('views.store');
    Route::get('/views',  [SavedViewController::class,'list'])->name('views.list');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
