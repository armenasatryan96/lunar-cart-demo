<?php

use App\Http\Controllers\CartController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web'])->group(function () {
    Route::post('/cart/lines', [CartController::class, 'store'])->name('cart.lines.store');
    Route::patch('/cart/lines/{line}', [CartController::class, 'update'])->name('cart.lines.update');
    Route::delete('/cart/lines/{line}', [CartController::class, 'destroyLine'])->name('cart.lines.destroy');
    Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');
    Route::get('/cart/summary', [CartController::class, 'summary'])->name('cart.summary');
});
