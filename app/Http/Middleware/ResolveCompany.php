<?php

namespace App\Http\Middleware;

use App\Models\Company;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\Response;

/**
 * وسيط حلّ الشركة (Tenant).
 *
 * يعمل على كل مسارات الشركة التي تبدأ بـ company.*، ومهمته:
 * 1) قراءة {company:slug} من الرابط وإيجاد الشركة.
 * 2) تثبيت سياق الشركة في TenantContext.
 * 3) مزامنة "فريق الصلاحيات" في Spatie مع نفس الشركة.
 * 4) مشاركة الشركة مع كل الواجهات (view share) للاستخدام في القوالب.
 * 5) منع الشركات الموقوفة من الدخول.
 *
 * ترتيب التنفيذ مهم:
 * - هذا الوسيط مُدرج في بداية مجموعة web (prepend) حتى يعمل "قبل"
 *   SubstituteBindings، فيصبح ربط الموديلات (مثل Invoice) مقيّدًا بالشركة
 *   تلقائيًا ولا يمكن الوصول لفاتورة شركة أخرى بمعرّفها.
 * - وأُضيف أيضًا كـ Persistent Middleware في Livewire (انظر AppServiceProvider)
 *   لأن Livewire يعيد تشغيل وسيطات المسار (مثل can:) عند كل تحديث.
 */
class ResolveCompany
{
    public function handle(Request $request, Closure $next): Response
    {
        // تجاهل أي مسار ليس تابعًا لشركة (المنصة، الحجز العام، Livewire...).
        if (! $request->routeIs('company.*')) {
            return $next($request);
        }

        // قد يكون المعامل موديلًا (بعد الربط) أو نصًا (slug) قبل الربط.
        $param = $request->route('company');
        $slug = $param instanceof Company ? $param->slug : $param;

        $company = Company::query()->where('slug', $slug)->first();

        if (! $company) {
            abort(404, 'الشركة غير موجودة');
        }

        // تثبيت سياق الشركة (يقرأه BelongsToCompany في كل الاستعلامات).
        app(TenantContext::class)->set($company->id);

        // مزامنة فريق الصلاحيات مع الشركة، وتفريغ الكاش لضمان أدوار صحيحة.
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // إتاحة الشركة للمتحكمات والقوالب.
        $request->attributes->set('tenant_company', $company);
        view()->share('currentCompany', $company);
        view()->share('tenant', $company);

        // منع الدخول للشركات الموقوفة (عدا صفحة تسجيل الدخول لإظهار السبب).
        if ($company->status === 'suspended' && ! $request->routeIs('company.login*')) {
            abort(403, 'هذا الحساب موقوف حالياً. يرجى التواصل مع الدعم الفني.');
        }

        return $next($request);
    }
}
