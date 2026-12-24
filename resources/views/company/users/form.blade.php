@extends('layouts.app')

@section('title', $user->exists ? 'تعديل مستخدم' : 'مستخدم جديد')

@section('content')
    @php
        $alpineConfig = [
            'allBranches' => (bool) old('all_branches', $user->all_branches),
            'role' => $currentRole,
            'roleMap' => $rolePermissions,
            'initial' => array_values($selectedPermissions),
            'columns' => $columnPermissions,
        ];
    @endphp

    <script>
        // إدارة مصفوفة الصلاحيات: عند تغيير الدور تُعلَّم صلاحياته تلقائيًا،
        // ويمكن للمالك إضافة/إلغاء أي صلاحية قبل الحفظ.
        window.userForm = function (config) {
            return {
                allBranches: config.allBranches,
                role: config.role,
                roleMap: config.roleMap || {},
                selected: Array.isArray(config.initial) ? [...config.initial] : [],
                columns: config.columns || {},
                selectRole() {
                    this.selected = Array.isArray(this.roleMap[this.role]) ? [...this.roleMap[this.role]] : [];
                },
                allSelected(action) {
                    const perms = this.columns[action] || [];
                    return perms.length > 0 && perms.every((p) => this.selected.includes(p));
                },
                toggleColumn(action) {
                    const perms = this.columns[action] || [];
                    const all = perms.length > 0 && perms.every((p) => this.selected.includes(p));
                    if (all) {
                        this.selected = this.selected.filter((p) => !perms.includes(p));
                    } else {
                        this.selected = Array.from(new Set([...this.selected, ...perms]));
                    }
                },
            };
        };
    </script>

    <form method="POST" action="{{ $user->exists ? route('company.users.update', ['company' => $currentCompany->slug, 'user' => $user]) : route('company.users.store', ['company' => $currentCompany->slug]) }}" class="grid gap-4 lg:grid-cols-3" x-data='userForm(@json($alpineConfig))'>
        @csrf
        @if ($user->exists) @method('PUT') @endif

        <input type="hidden" name="permissions_present" value="1">

        <div class="card p-5 lg:col-span-2">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">الاسم *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="input" required>
                </div>
                <div>
                    <label class="label">البريد الإلكتروني *</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="input" dir="ltr" required>
                </div>
                <div>
                    <label class="label">كلمة المرور {{ $user->exists ? '(اتركها فارغة للإبقاء)' : '*' }}</label>
                    <input type="password" name="password" class="input" dir="ltr" {{ $user->exists ? '' : 'required' }}>
                </div>
                <div>
                    <label class="label">الجوال</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="input" dir="ltr">
                </div>
                <div>
                    <label class="label">المسمى الوظيفي</label>
                    <input type="text" name="job_title" value="{{ old('job_title', $user->job_title) }}" class="input">
                </div>
                <div>
                    <label class="label">الدور *</label>
                    <select name="role" class="input" required x-model="role" @change="selectRole()">
                        @foreach ($roles as $role)
                            <option value="{{ $role }}" @selected($currentRole === $role)>{{ ['owner' => 'مالك الشركة', 'branch_manager' => 'مدير فرع', 'cashier' => 'كاشير', 'accountant' => 'محاسب', 'storekeeper' => 'أمين مخزن'][$role] ?? $role }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-[11px] text-slate-400">عند تغيير الدور تُحدَّث الصلاحيات المعروضة أدناه.</p>
                </div>
                <div>
                    <label class="label">حد الخصم المسموح %</label>
                    <input type="number" step="0.01" min="0" max="100" name="max_discount_percent" value="{{ old('max_discount_percent', $user->max_discount_percent ?? 0) }}" class="input">
                    <p class="mt-1 text-[11px] text-slate-400">لا يمكنك منح حد أعلى من حدّك ({{ (float) auth()->user()->max_discount_percent }}%).</p>
                </div>
                <label class="flex items-end gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true)) class="h-4 w-4 rounded border-slate-300 text-brand-600"> نشط</label>
            </div>

            <div class="mt-4 border-t border-slate-100 pt-4">
                <label class="flex items-center gap-2 text-sm font-medium text-slate-600">
                    <input type="checkbox" name="all_branches" value="1" x-model="allBranches" class="h-4 w-4 rounded border-slate-300 text-brand-600">
                    الوصول لكافة الفروع
                </label>
                <div class="mt-3 grid gap-2 sm:grid-cols-3" x-show="!allBranches">
                    @foreach ($branches as $branch)
                        <label class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                            <input type="checkbox" name="branches[]" value="{{ $branch->id }}" @checked(in_array($branch->id, old('branches', $user->branches->pluck('id')->all()))) class="h-4 w-4 rounded border-slate-300 text-brand-600">
                            {{ $branch->name }}
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <button type="submit" class="btn btn-primary w-full py-3">حفظ المستخدم</button>
            <a href="{{ route('company.users.index', ['company' => $currentCompany->slug]) }}" class="btn btn-ghost w-full">رجوع</a>
            <div class="card p-4 text-xs text-slate-500">
                <p class="font-semibold text-slate-600">ملاحظة</p>
                <p class="mt-1">تعديل الصلاحيات يطبّق على <span class="font-semibold">كل مستخدمي هذا الدور</span>، وليس هذا المستخدم فقط.</p>
            </div>
        </div>

        {{-- مصفوفة الصلاحيات --}}
        <div class="card p-5 lg:col-span-3">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h3 class="font-bold text-slate-800">صلاحيات الدور</h3>
                    <p class="text-xs text-slate-400">علّم الصلاحيات الممنوحة لهذا الدور. استخدم رؤوس الأعمدة لتحديد/إلغاء عمود كامل.</p>
                </div>
                <span class="badge bg-brand-50 text-brand-700">
                    المحدد: <span x-text="selected.length"></span> صلاحية
                </span>
            </div>

            @error('permissions')
                <div class="mt-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-700">
                    {{ $message }}
                </div>
            @enderror

            <div class="mt-3 max-h-[540px] overflow-auto rounded-xl border border-slate-200">
                <table class="min-w-full text-sm">
                    <thead class="sticky top-0 z-10 bg-slate-50">
                        <tr>
                            <th class="table-th text-right">الوحدة</th>
                            @foreach (['view' => 'عرض', 'create' => 'إضافة', 'update' => 'تعديل', 'delete' => 'حذف'] as $action => $label)
                                <th class="table-th text-center">
                                    <label class="flex cursor-pointer flex-col items-center gap-1">
                                        <input type="checkbox" :checked="allSelected('{{ $action }}')" @change="toggleColumn('{{ $action }}')" class="h-4 w-4 rounded border-slate-300 text-brand-600">
                                        <span>{{ $label }}</span>
                                    </label>
                                </th>
                            @endforeach
                            <th class="table-th text-right">إجراءات إضافية</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($matrix as $row)
                            <tr class="hover:bg-slate-50/60">
                                <td class="table-td font-semibold text-slate-700">{{ $row['label'] }}</td>
                                @foreach (['view', 'create', 'update', 'delete'] as $action)
                                    <td class="table-td text-center">
                                        @if ($row[$action])
                                            <input type="checkbox" name="permissions[]" value="{{ $row[$action] }}" x-model="selected" @checked(in_array($row[$action], $selectedPermissions)) class="h-4 w-4 rounded border-slate-300 text-brand-600">
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="table-td">
                                    <div class="flex flex-wrap gap-x-3 gap-y-1">
                                        @forelse ($row['extras'] as $extra)
                                            <label class="flex items-center gap-1 text-xs text-slate-600">
                                                <input type="checkbox" name="permissions[]" value="{{ $extra['name'] }}" x-model="selected" @checked(in_array($extra['name'], $selectedPermissions)) class="h-4 w-4 rounded border-slate-300 text-brand-600">
                                                {{ $extra['label'] }}
                                            </label>
                                        @empty
                                            <span class="text-slate-300">—</span>
                                        @endforelse
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </form>
@endsection