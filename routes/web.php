<?php

use Illuminate\Support\Facades\Route;
use App\Livewire\Products;
use App\Livewire\Cart;


Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::middleware('auth')->group(function () {
    Route::get('/products', Products::class)->name('products');
    Route::get('/cart', Cart::class)->name('cart');
});

require __DIR__ . '/auth.php';
