<?php

use App\Http\Middleware\CaptureAttribution;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['locale' => SetLocale::class]);
        // the {locale} prefix must be removed before route-model binding runs
        $middleware->prependToPriorityList(SubstituteBindings::class, SetLocale::class);
        $middleware->web(append: [SecurityHeaders::class, CaptureAttribution::class]);
        $middleware->redirectGuestsTo(fn () => route('portal.login'));
        $middleware->trustProxies(at: '*'); // behind Cloudflare / load balancer in production
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
