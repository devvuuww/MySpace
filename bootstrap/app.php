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
        // Percayai header dari proxy (Cloudflare tunnel) supaya Laravel tahu request asli memakai HTTPS
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'active' => \App\Http\Middleware\EnsureActiveUser::class,
            'role' => \App\Http\Middleware\EnsureRole::class,
            'profile.complete' => \App\Http\Middleware\EnsureProfileComplete::class,
            'not_blacklisted' => \App\Http\Middleware\EnsureNotBlacklisted::class,
        ]);

        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureActiveUser::class);
        $middleware->appendToGroup('web', \App\Http\Middleware\EnsureProfileComplete::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();