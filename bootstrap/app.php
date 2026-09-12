<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\TrustRealClientIp;
use App\Http\Middleware\RedirectIfSuspended;
use App\Http\Middleware\ForcePasswordChange;
use App\Http\Middleware\AntiDebuggerMiddleware;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->prepend(TrustRealClientIp::class);
        $middleware->encryptCookies(except: [
            'theme',
        ]);
        $middleware->web(append: [
            RedirectIfSuspended::class,
            ForcePasswordChange::class,
            AntiDebuggerMiddleware::class,
            SetLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
