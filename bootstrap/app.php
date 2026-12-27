<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'ability' => \Laravel\Sanctum\Http\Middleware\CheckForAnyAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // API selalu menjawab galat dengan JSON (misalnya 401), kecuali kartu dan sertifikat yang dibuka lewat peramban.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson()
            || ($request->is('api/*') && ! $request->is('api/card/*', 'api/certificate/*')));
    })->create();
