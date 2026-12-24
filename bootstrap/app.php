<?php

use App\Http\Middleware\EnsureCompanyUser;
use App\Http\Middleware\EnsurePlatformUser;
use App\Http\Middleware\ResolveCompany;
use App\Models\Company;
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
        // Resolve the tenant before SubstituteBindings so that implicit model
        // binding is automatically scoped to the active company.
        $middleware->prependToGroup('web', ResolveCompany::class);

        $middleware->alias([
            'tenant' => ResolveCompany::class,
            'company.user' => EnsureCompanyUser::class,
            'platform.active' => EnsurePlatformUser::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request): string {
            if ($request->is('platform') || $request->is('platform/*')) {
                return route('platform.login');
            }

            $company = $request->route('company');
            $slug = $company instanceof Company ? $company->slug : $company;

            return $slug
                ? route('company.login', ['company' => $slug])
                : route('landing');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
