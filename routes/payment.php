<?php

use App\Http\Controllers\CheckoutController;
use Illuminate\Support\Facades\Route;

Route::post('/payment/verify', [CheckoutController::class, 'verifyPayment'])->name('payment.verify');
Route::post('/webhook/razorpay', [CheckoutController::class, 'webhook'])->name('webhook.razorpay');
