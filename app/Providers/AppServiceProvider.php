<?php

namespace App\Providers;

use App\Http\Middleware\EnsureCompanyUser;
use App\Http\Middleware\ResolveCompany;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * مزوّد الخدمات العام.
 * أهم وظيفة هنا: تسجيل وسيطات الشركة كـ Persistent Middleware في Livewire،
 * حتى تعمل صلاحيات can: بشكل صحيح أثناء تحديثات المكوّنات (مثل شاشة الكاشير).
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Livewire re-runs some of the original route middleware (including
        // `can:` / Authorize) on every update request. We make sure the tenant
        // (company) context and the company-access guard run first, otherwise
        // permission checks fail with a 403 because the active company is unset.
        Livewire::addPersistentMiddleware([
            ResolveCompany::class,
            EnsureCompanyUser::class,
        ]);
    }
}
