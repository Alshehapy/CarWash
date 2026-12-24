<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/**
 * إدارة مستخدمي الشركة: الأدوار، الفروع، حد الخصم، وحالة الحساب.
 * يمنع منح حد خصم أعلى من حد المستخدم الحالي، ويمنع حذف الحساب الذاتي.
 */
class UserController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $users = User::query()
            ->with(['roles', 'branches'])
            ->orderBy('name')
            ->paginate(20);

        return view('company.users.index', compact('users'));
    }

    public function create(Request $request, Company $company): View
    {
        return $this->form(new User(['is_active' => true]), $company);
    }

    public function edit(Request $request, Company $company, User $user): View
    {
        return $this->form($user->load(['roles', 'branches']), $company);
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $this->persist($request, new User, $company);

        return redirect()->route('company.users.index', ['company' => $company->slug])->with('status', 'تم إنشاء المستخدم.');
    }

    public function update(Request $request, Company $company, User $user): RedirectResponse
    {
        $this->persist($request, $user, $company);

        return redirect()->route('company.users.index', ['company' => $company->slug])->with('status', 'تم تحديث المستخدم.');
    }

    public function destroy(Request $request, Company $company, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'لا يمكنك حذف حسابك الحالي.']);
        }

        app(AuditLogger::class)->log('user_deleted', 'users', 'حذف مستخدم: '.$user->name, $user);
        $user->delete();

        return back()->with('status', 'تم حذف المستخدم.');
    }

    protected function form(User $user, Company $company): View
    {
        $branches = Branch::query()->orderBy('name')->get();
        $roles = array_keys(config('lamaa.roles'));

        // أسماء الوحدات بالعربية لعرض مصفوفة الصلاحيات.
        $moduleLabels = [
            'dashboard' => 'لوحة التحكم', 'pos' => 'نقطة البيع', 'invoices' => 'الفواتير',
            'customers' => 'العملاء', 'vehicles' => 'السيارات', 'services' => 'الخدمات',
            'bundles' => 'الباقات', 'inventory' => 'المخزون', 'purchases' => 'المشتريات',
            'transfers' => 'النقل', 'expenses' => 'المصروفات', 'incomes' => 'الإيرادات',
            'shifts' => 'الورديات', 'employees' => 'الموظفون', 'payroll' => 'الرواتب',
            'advances' => 'السلف', 'commissions' => 'العمولات', 'subscriptions' => 'الاشتراكات',
            'bookings' => 'الحجوزات', 'discounts' => 'كوبونات الخصم', 'reports' => 'التقارير',
            'accounting' => 'الفترات المحاسبية', 'users' => 'المستخدمون', 'branches' => 'الفروع',
            'settings' => 'الإعدادات', 'audit' => 'سجل النشاط', 'support' => 'الدعم الفني',
        ];

        $actionLabels = [
            'view' => 'عرض', 'create' => 'إضافة', 'update' => 'تعديل', 'delete' => 'حذف',
            'post' => 'ترحيل', 'cancel' => 'إلغاء', 'print' => 'طباعة', 'refund' => 'استرداد',
            'issue' => 'صرف', 'receive' => 'استلام', 'open' => 'فتح', 'close' => 'إغلاق',
            'approve' => 'اعتماد', 'reopen' => 'إعادة فتح', 'set_discount_limit' => 'ضبط حد الخصم',
        ];

        // تجميع الصلاحيات حسب الوحدة: module => [action => permission].
        $byModule = [];
        foreach (config('lamaa.permissions') as $permission) {
            [$module, $action] = array_pad(explode('.', $permission, 2), 2, '');
            $byModule[$module][$action] = $permission;
        }

        $matrix = [];
        foreach ($byModule as $module => $actions) {
            $row = ['module' => $module, 'label' => $moduleLabels[$module] ?? $module];

            foreach (['view', 'create', 'update', 'delete'] as $standard) {
                $row[$standard] = $actions[$standard] ?? null;
            }

            $row['extras'] = [];
            foreach ($actions as $action => $permission) {
                if (! in_array($action, ['view', 'create', 'update', 'delete'], true)) {
                    $row['extras'][] = ['name' => $permission, 'label' => $actionLabels[$action] ?? $action];
                }
            }

            $matrix[] = $row;
        }

        // صلاحيات كل عمود (تُستخدم في "تحديد الكل" برأس الجدول).
        $columnPermissions = ['view' => [], 'create' => [], 'update' => [], 'delete' => []];
        foreach ($matrix as $row) {
            foreach (array_keys($columnPermissions) as $action) {
                if ($row[$action]) {
                    $columnPermissions[$action][] = $row[$action];
                }
            }
        }

        // صلاحيات كل دور حاليًا (لتعليمها تلقائيًا عند اختيار الدور).
        $rolePermissions = [];
        foreach ($roles as $roleName) {
            $role = Role::query()->where('name', $roleName)->where('company_id', $company->id)->first();
            $rolePermissions[$roleName] = $role ? $role->permissions()->pluck('name')->all() : [];
        }

        $currentRole = old('role', $user->roles->first()?->name ?? 'cashier');

        // بعد محاولة حفظ مرفوضة نعرض ما أدخله المستخدم فعليًا (وقد يكون فارغًا)،
        // وعند فتح الصفحة أولًا نعرض الصلاحيات الافتراضية للدور.
        $selectedPermissions = old('permissions_present')
            ? (old('permissions', []) ?: [])
            : ($rolePermissions[$currentRole] ?? []);

        return view('company.users.form', compact(
            'user', 'branches', 'roles', 'matrix', 'columnPermissions',
            'rolePermissions', 'currentRole', 'selectedPermissions',
        ));
    }

    protected function persist(Request $request, User $user, Company $company): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->where('company_id', $company->id)->ignore($user->id)],
            'password' => [$user->exists ? 'nullable' : 'required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:20'],
            'job_title' => ['nullable', 'string', 'max:50'],
            'role' => ['required', 'string', Rule::in(array_keys(config('lamaa.roles')))],
            'all_branches' => ['nullable', 'boolean'],
            'branches' => ['nullable', 'array'],
            'branches.*' => ['integer', 'exists:branches,id'],
            'max_discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $maxDiscount = (float) ($data['max_discount_percent'] ?? 0);

        if ($maxDiscount > (float) $request->user()->max_discount_percent) {
            throw ValidationException::withMessages([
                'max_discount_percent' => 'لا يمكنك منح حد خصم أعلى من حدّك الشخصي ('.(float) $request->user()->max_discount_percent.'%).',
            ]);
        }

        $isNew = ! $user->exists;

        $user->fill([
            'company_id' => $user->company_id ?: $company->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'all_branches' => $request->boolean('all_branches'),
            'max_discount_percent' => $maxDiscount,
            'is_active' => $request->boolean('is_active'),
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        $user->syncRoles([$data['role']]);

        if (! $user->all_branches) {
            $user->branches()->sync($data['branches'] ?? []);
        } else {
            $user->branches()->sync([]);
        }

        // تحديث صلاحيات الدور المختار (إضافة/إلغاء) — مالك الشركة فقط.
        if ($request->boolean('permissions_present') && $request->user()->hasRole('owner')) {
            $allowed = config('lamaa.permissions');
            $selected = collect($request->input('permissions', []))
                ->intersect($allowed)
                ->values()
                ->all();

            // حماية: لا نسمح بإزالة صلاحيات إدارة المستخدمين/الإعدادات من دور المالك.
            if ($data['role'] === 'owner') {
                $required = ['users.view', 'users.update', 'settings.update', 'dashboard.view'];

                if (array_diff($required, $selected) !== []) {
                    throw ValidationException::withMessages([
                        'permissions' => 'لا يمكن إزالة صلاحيات إدارة المستخدمين/الإعدادات من دور المالك (لتجنب فقدان الوصول).',
                    ]);
                }
            }

            $roleModel = Role::query()->where('name', $data['role'])->where('company_id', $company->id)->first();

            if ($roleModel) {
                $before = $roleModel->permissions()->pluck('name')->all();
                $roleModel->syncPermissions($selected);

                app(AuditLogger::class)->log(
                    'role_permissions_updated',
                    'users',
                    'تحديث صلاحيات الدور: '.$data['role'],
                    null,
                    ['permissions' => $before],
                    ['permissions' => $selected],
                );
            }
        }

        app(AuditLogger::class)->log($isNew ? 'user_created' : 'user_updated', 'users', 'حفظ مستخدم: '.$user->name, $user);
    }
}
