<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/shop', [CatalogController::class, 'shop'])->name('shop');
Route::get('/products/{slug}', [CatalogController::class, 'show'])->name('products.show');
Route::get('/blogs', [BlogController::class, 'index'])->name('blogs.index');
Route::get('/blogs/{slug}', [BlogController::class, 'show'])->name('blogs.show');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/cart', [PageController::class, 'cart'])->name('cart');
Route::get('/login', [PageController::class, 'login'])->name('login');
Route::get('/checkout', [PageController::class, 'checkout'])->name('checkout');
Route::get('/account', [PageController::class, 'account'])->name('account');
Route::get('/policies/{slug}', [PageController::class, 'policy'])
    ->whereIn('slug', ['privacy', 'terms', 'shipping-returns'])
    ->name('policies.show');

// Commerce, authentication, newsletter and contact submissions are not implemented.
// These informational GET pages must not imply successful account creation or purchases.
