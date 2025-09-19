<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\ManualOrderController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderActionController;
use App\Http\Controllers\CourierController;

// Orders index + export + print
Route::middleware('auth')->group(function () {
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/export', [OrderController::class, 'exportCsv'])->name('orders.export.csv'); // CSV
    Route::post('/orders/print', [OrderController::class, 'print'])->name('orders.print');         // printable view

    // Inline actions (AJAX)
    Route::post('/orders/notes', [OrderActionController::class, 'addNote'])->name('orders.notes.add');
    Route::patch('/orders/{order}/status', [OrderActionController::class, 'updateStatus'])->name('orders.status.update');

    // Courier (Steadfast) single/bulk
    Route::post('/shipments/send', [CourierController::class, 'send'])->name('shipments.send');          // bulk
    Route::post('/shipments/{order}/send', [CourierController::class, 'sendSingle'])->name('shipments.send.single');

    // Courier settings (basic)
    Route::get('/couriers', [CourierController::class, 'index'])->name('couriers.index');
    Route::post('/couriers', [CourierController::class, 'store'])->name('couriers.store');
    Route::patch('/couriers/{courier}', [CourierController::class, 'update'])->name('couriers.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/orders/create', [ManualOrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [ManualOrderController::class, 'store'])->name('orders.store');

    // Ajax endpoints
    Route::get('/sites/{site}/products', [ManualOrderController::class, 'siteProducts'])->name('sites.products');
    Route::get('/sites/{site}/shipping-charge', [ManualOrderController::class, 'siteShipping'])->name('sites.shipping');
});

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
Route::resource('sites', SiteController::class)->middleware(['auth']);
require __DIR__.'/auth.php';
