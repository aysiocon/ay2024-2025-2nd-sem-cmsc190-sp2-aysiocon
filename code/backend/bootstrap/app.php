<?php

use App\Http\Middleware\DynamicCors;
use App\Http\Middleware\VerifyAPIKey;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
        $middleware->statefulApi();
        $middleware->append(DynamicCors::class);
        $middleware->append(VerifyAPIKey::class);
        
         $middleware->validateCsrfTokens(except: [
            'login',    // Exclude login route from CSRF protection
            'logout',   // Exclude logout route from CSRF protection
            'api/*'
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
