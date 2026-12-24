<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * حارس مستخدمي لوحة المنصة.
 *
 * المنصة تستخدم حارسًا منفصلًا (platform) وليس حارس الشركات (web)،
 * حتى لا يستطيع أي مستخدم شركة الوصول لإدارة المنصة حتى لو تلاعب بالصلاحيات.
 * يتأكد أن الحساب موجود ونشط، وإلا يسجّل خروجه.
 */
class EnsurePlatformUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('platform')->user();

        if (! $user || ! $user->is_active) {
            Auth::guard('platform')->logout();

            abort(403, 'حساب المنصة غير فعال');
        }

        return $next($request);
    }
}
