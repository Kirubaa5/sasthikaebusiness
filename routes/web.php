<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogController::class, 'home'])->name('home');
Route::get('/shop', [CatalogController::class, 'shop'])->name('shop');
Route::get('/products/{slug}', [CatalogController::class, 'show'])->name('products.show');
Route::get('/blogs', [BlogController::class, 'index'])->name('blogs.index');
Route::get('/blogs/{slug}', [BlogController::class, 'show'])->name('blogs.show');
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');

// Cart & Shop
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::get('/cart/drawer', [CartController::class, 'drawer'])->name('cart.drawer');

// Authentication via Google OAuth
Route::get('/login', fn() => view('pages.login'))->name('login');
Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
Route::match(['get', 'post'], '/logout', [GoogleController::class, 'logout'])->name('logout');

// Customer Account & Orders (requires authentication)
Route::middleware(['auth'])->group(function (): void {
    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::post('/account/addresses', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::put('/account/addresses/{address}', [AccountController::class, 'updateAddress'])->name('account.addresses.update');
    Route::delete('/account/addresses/{address}', [AccountController::class, 'deleteAddress'])->name('account.addresses.delete');
    Route::get('/account/orders/{order}', [AccountController::class, 'orderShow'])->name('account.orders.show');

    // Checkout
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout/apply-coupon', [CheckoutController::class, 'applyCoupon'])->name('checkout.coupon.apply');
    Route::post('/checkout/remove-coupon', [CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.remove');
    Route::post('/checkout/place-order', [CheckoutController::class, 'placeOrder'])->name('checkout.order.place');
});

Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');

Route::get('/policies/{slug}', [PageController::class, 'policy'])
    ->whereIn('slug', ['privacy', 'terms', 'shipping-returns'])
    ->name('policies.show');

Route::post('/contact', [\App\Http\Controllers\SubmissionController::class, 'contact'])->middleware('throttle:5,1')->name('contact.store');
Route::post('/newsletter', [\App\Http\Controllers\SubmissionController::class, 'newsletter'])->middleware('throttle:5,1')->name('newsletter.store');

require __DIR__.'/admin.php';
