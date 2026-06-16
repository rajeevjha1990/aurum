<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Aurum middleware aliases
        $middleware->alias([
            'aurum.auth' => \App\Http\Middleware\EnsureAurumAuth::class,
            'aurum.role' => \App\Http\Middleware\EnsureRole::class,
            'aurum.permission' => \App\Http\Middleware\EnsurePermission::class,
        ]);
        
        // System Monitor: Log slow requests and errors
        $middleware->append(\App\Http\Middleware\LogApiRequests::class);
        
        // Disable CSRF for MT5 API endpoints (EA can't send CSRF tokens)
        $middleware->validateCsrfTokens(except: [
            'api/mt5/*',
            'api/mobile/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
