<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * إدارة الشركات من لوحة المنصة:
 * إنشاء شركة (مع فرع ومالك وأدوار تلقائيًا)، تفعيل/تعليق،
 * وعرض تفاصيلها، والدخول بالنيابة (Impersonation).
 */
class CompanyController extends Controller
{
    public function index(): View
    {
        $companies = Company::query()
            ->withCount(['branches', 'users', 'invoices'])
            ->withSum(['invoices as revenue' => fn ($query) => $query->where('status', 'paid')], 'total')
            ->latest()
            ->paginate(15);

        return view('platform.companies.index', compact('companies'));
    }

    public function create(): View
    {
        return view('platform.companies.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('companies', 'slug')],
            'vat_number' => ['nullable', 'string', 'max:20'],
            'cr_number' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'status' => ['required', 'in:active,trial,suspended'],
            'owner_name' => ['required', 'string', 'max:100'],
            'owner_email' => ['required', 'email', 'max:100'],
            'owner_password' => ['required', 'string', 'min:6'],
            'branch_name' => ['required', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($data) {
            $company = Company::create([
                'name_ar' => $data['name_ar'],
                'name_en' => $data['name_en'] ?? null,
                'slug' => $data['slug'],
                'vat_number' => $data['vat_number'] ?? null,
                'cr_number' => $data['cr_number'] ?? null,
                'city' => $data['city'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'status' => $data['status'],
                'trial_ends_at' => $data['status'] === 'trial' ? now()->addDays(14) : null,
            ]);

            $context = app(TenantContext::class);
            $previous = $context->id();
            $context->set($company->id);
            app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);

            foreach (config('lamaa.roles') as $roleName => $permissions) {
                $role = Role::query()->firstOrCreate([
                    'name' => $roleName,
                    'guard_name' => 'web',
                    'company_id' => $company->id,
                ]);

                $role->syncPermissions($permissions === ['*'] ? Permission::all() : $permissions);
            }

            $branch = Branch::create([
                'company_id' => $company->id,
                'name' => $data['branch_name'],
                'code' => Str::upper(Str::substr(Str::slug($company->slug, ''), 0, 4)) ?: 'MAIN',
                'type' => 'branch',
                'invoice_prefix' => Str::upper(Str::substr(Str::slug($company->slug, ''), 0, 3)) ?: 'INV',
                'capacity' => 4,
                'is_active' => true,
            ]);

            $owner = User::create([
                'company_id' => $company->id,
                'name' => $data['owner_name'],
                'email' => $data['owner_email'],
                'password' => Hash::make($data['owner_password']),
                'all_branches' => true,
                'max_discount_percent' => 30,
                'is_active' => true,
                'default_branch_id' => $branch->id,
            ]);
            $owner->syncRoles(['owner']);

            $context->set($previous);
            app(PermissionRegistrar::class)->setPermissionsTeamId($previous);
        });

        return redirect()->route('platform.companies.index')
            ->with('status', 'تم إنشاء الشركة بنجاح.');
    }

    public function show(Company $company): View
    {
        $company->loadCount(['branches', 'users', 'customers', 'invoices', 'employees']);
        $company->loadSum(['invoices as revenue' => fn ($query) => $query->where('status', 'paid')], 'total');

        $users = User::query()
            ->where('company_id', $company->id)
            ->with('roles')
            ->get();

        $branches = Branch::query()->where('company_id', $company->id)->get();

        return view('platform.companies.show', compact('company', 'users', 'branches'));
    }

    public function updateStatus(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,trial,suspended'],
        ]);

        $company->update(['status' => $data['status']]);

        return back()->with('status', 'تم تحديث حالة الشركة.');
    }

    public function impersonate(Request $request, Company $company): RedirectResponse
    {
        $platformUser = Auth::guard('platform')->user();

        if (! $platformUser) {
            abort(403);
        }

        $user = User::query()
            ->where('company_id', $company->id)
            ->orderByDesc('id')
            ->first();

        if (! $user) {
            return back()->withErrors(['impersonate' => 'لا يوجد مستخدمون في هذه الشركة.']);
        }

        Auth::guard('web')->login($user);
        $request->session()->put('impersonator_id', $platformUser->id);
        $request->session()->put('impersonating_company_id', $company->id);

        return redirect()->route('company.dashboard', ['company' => $company->slug])
            ->with('status', 'أنت تتصفح الآن بصفتك الشركة: '.$company->name_ar);
    }

    public function stopImpersonation(Request $request): RedirectResponse
    {
        $companyId = $request->session()->pull('impersonating_company_id');
        $request->session()->forget('impersonator_id');

        Auth::guard('web')->logout();
        $request->session()->regenerate();

        $company = $companyId ? Company::find($companyId) : null;

        return $company
            ? redirect()->route('platform.companies.show', $company)
            : redirect()->route('platform.dashboard');
    }
}
