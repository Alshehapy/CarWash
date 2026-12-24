<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Shift;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * تجهيز شاشة الكاشير: اختيار الفرع المتاح للمستخدم
 * والبحث عن ورديته المفتوحة، ثم عرض مكوّن Livewire (Terminal).
 */
class PosController extends Controller
{
    public function __invoke(Request $request, Company $company): View
    {
        $user = $request->user();

        $branchQuery = Branch::query()->where('type', 'branch')->where('is_active', true);

        $accessible = $user->accessibleBranchIds();
        if (! $user->all_branches) {
            $branchQuery->whereIn('id', $accessible ?: [0]);
        }

        $branches = $branchQuery->orderBy('name')->get();

        $branchId = (int) ($request->query('branch') ?? $user->default_branch_id ?? $branches->first()?->id);

        if ($branches->isNotEmpty() && ! $branches->contains('id', $branchId)) {
            $branchId = $branches->first()->id;
        }

        $branch = $branches->firstWhere('id', $branchId) ?? $branches->first();

        $openShift = $branch
            ? Shift::query()
                ->where('branch_id', $branch->id)
                ->where('user_id', $user->id)
                ->where('status', 'open')
                ->latest('starts_at')
                ->first()
            : null;

        return view('company.pos', compact('company', 'branches', 'branch', 'openShift'));
    }
}
