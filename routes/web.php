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

// Commerce and customer accounts remain outside Phase 2.
Route::post('/contact', [\App\Http\Controllers\SubmissionController::class, 'contact'])->middleware('throttle:5,1')->name('contact.store');
Route::post('/newsletter', [\App\Http\Controllers\SubmissionController::class, 'newsletter'])->middleware('throttle:5,1')->name('newsletter.store');
require __DIR__.'/admin.php';
