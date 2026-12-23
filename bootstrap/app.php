<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\StoreOpen;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Admin pages send guests to the admin login; everything else to the customer login.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('admin', 'admin/*') ? route('admin.login') : route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()?->isStaff() ? route('admin.dashboard') : route('account.dashboard'));
        $middleware->web(append: [StoreOpen::class]);
        $middleware->alias(['admin' => AdminMiddleware::class]);
        // Razorpay and the couriers prove themselves; they cannot send a CSRF token.
        $middleware->preventRequestForgery(except: ['webhooks/razorpay', 'webhooks/courier']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
