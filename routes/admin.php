<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ResourceController;
use Illuminate\Support\Facades\Route;

// Required from routes/web.php so all actions receive sessions and CSRF protection.
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'can:manage-content'])->group(function (): void {
        Route::get('/', [ResourceController::class, 'home'])->name('home');
        Route::get('/{resource}', [ResourceController::class, 'index'])->name('resources.index');
        Route::get('/{resource}/create', [ResourceController::class, 'create'])->name('resources.create');
        Route::post('/{resource}', [ResourceController::class, 'store'])->name('resources.store');
        Route::get('/{resource}/{record}/edit', [ResourceController::class, 'edit'])->whereNumber('record')->name('resources.edit');
        Route::put('/{resource}/{record}', [ResourceController::class, 'update'])->whereNumber('record')->name('resources.update');
        Route::delete('/{resource}/{record}', [ResourceController::class, 'destroy'])->whereNumber('record')->name('resources.destroy');
    });
});
