<?php

use App\Http\Middleware\PreventIndexing;
use App\Http\Middleware\SetLocaleFromUrl;
use App\Http\Middleware\SpamProtection;
use App\Support\LocalizedUrl;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRoutes;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // X-Forwarded-For is not trusted: Nginx already resolves the visitor into
        // REMOTE_ADDR, and the chain ends in an address shared by many visitors.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_HOST | Request::HEADER_X_FORWARDED_PORT | Request::HEADER_X_FORWARDED_PROTO,
        );
        $middleware->append(PreventIndexing::class);

        $middleware->alias([
            'localize' => LaravelLocalizationRoutes::class,
            'setLocaleFromUrl' => SetLocaleFromUrl::class,
            'localeSessionRedirect' => LocaleSessionRedirect::class,
            'localeViewPath' => LaravelLocalizationViewPath::class,
            'localizationRedirect' => LaravelLocalizationRedirectFilter::class,
            'spam' => SpamProtection::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*', 'mcp'),
        );

        // Newsletters sent before links were signed must still offer a way out.
        $exceptions->render(
            fn (InvalidSignatureException $exception, Request $request) => $request->isMethod('GET') && $request->is('unsubscribe/*', '*/unsubscribe/*')
                ? redirect()->to(LocalizedUrl::path('/newsletter/unsubscribe'))
                : null,
        );
    })->create();
