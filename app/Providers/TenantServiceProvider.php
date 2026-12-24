<?php

namespace App\Providers;

use App\Support\Tenancy\TenantContext;
use Illuminate\Support\ServiceProvider;

/**
 * يسجّل TenantContext ككائن واحد (Singleton) لكل الطلب،
 * ليبقى معرّف الشركة الحالي متاحًا لكل النماذج والخدمات.
 */
class TenantServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn (): TenantContext => new TenantContext);
    }

    public function boot(): void
    {
        //
    }
}
