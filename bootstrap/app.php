<?php

use App\Http\Middleware\CachePublicPage;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\NoIndexDevHost;
use App\Http\Middleware\SyncMarkdownArticles;
use App\Http\Middleware\ThrottleAggressiveBots;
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
        $middleware->trustProxies(at: '*');
        $middleware->append(ForceHttps::class);
        $middleware->append(ThrottleAggressiveBots::class);
        $middleware->append(NoIndexDevHost::class);
        $middleware->append(SyncMarkdownArticles::class);
        $middleware->append(CachePublicPage::class);
        $middleware->redirectGuestsTo('/admin/login');
        $middleware->validateCsrfTokens(except: [
            'max/webhook',
            'tochka/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
