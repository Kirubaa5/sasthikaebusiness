<?php

use App\Http\Middleware\StorefrontHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        then: function () {
            require __DIR__.'/../routes/payment.php';
        },
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(StorefrontHeaders::class);
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.home'));
        $middleware->validateCsrfTokens(except: [
            '/webhook/razorpay',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Laravel renders resources/views/errors/{status}.blade.php when present.
    })->create();
