<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * تسجيل دخول مستخدمي الشركات عبر حارس web.
 * يتحقق من البريد داخل نفس الشركة فقط، ومن نشاط الحساب.
 */
class CompanyLoginController extends Controller
{
    public function create(Request $request, Company $company): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect()->route('company.dashboard', ['company' => $company->slug]);
        }

        return view('auth.company-login', compact('company'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->where('company_id', $company->id)
            ->where('email', $credentials['email'])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'بيانات الدخول غير صحيحة.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'تم تعطيل هذا الحساب. يرجى التواصل مع مدير النظام.',
            ]);
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('company.dashboard', ['company' => $company->slug]));
    }

    public function destroy(Request $request, Company $company): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('company.login', ['company' => $company->slug]);
    }
}
