<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * حارس مستخدم الشركة.
 *
 * بعد تسجيل الدخول، يتأكد من:
 * 1) وجود مستخدم مسجّل.
 * 2) أن المستخدم ينتمي فعلًا لنفس الشركة الموجودة في الرابط (منع التنقل بين الشركات).
 * 3) أن الحساب ما زال نشطًا (is_active)؛ وإن عُطّل يتم إنهاء جلسته فورًا.
 *
 * عند الفشل: يسجّل الخروج ويُبطل الجلسة ثم يُرجع 403.
 */
class EnsureCompanyUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $company = $request->attributes->get('tenant_company');

        if (! $user) {
            abort(403, 'يجب تسجيل الدخول');
        }

        // اختلاف شركة المستخدم عن شركة الرابط = محاولة وصول غير مصرّح بها.
        if ($company instanceof Company && (int) $user->company_id !== (int) $company->id) {
            $this->logout($request);

            abort(403, 'غير مصرح لك بالوصول إلى بيانات هذه الشركة');
        }

        // الحساب المعطّل ينهي جلسته مباشرة (متطلب أمني في النظام).
        if (! $user->is_active) {
            $this->logout($request);

            abort(403, 'تم تعطيل هذا الحساب. يرجى التواصل مع مدير النظام.');
        }

        return $next($request);
    }

    /** إنهاء الجلسة الحالية وتجديد رمز CSRF. */
    protected function logout(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
