<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\ManualOrderController;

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
