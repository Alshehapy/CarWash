<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\DiscountCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * إدارة أكواد الخصم الترويجية (نسبة/مبلغ، حد أدنى، عدد استخدام، صلاحية).
 */
class DiscountController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $discounts = DiscountCode::query()->latest()->paginate(20);

        return view('company.discounts.index', compact('discounts'));
    }

    public function create(Request $request, Company $company): View
    {
        return view('company.discounts.create');
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('discount_codes', 'code')->where('company_id', $company->id)],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'min:0.01'],
            'min_order' => ['nullable', 'numeric', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        DiscountCode::create([
            'company_id' => $company->id,
            'code' => strtoupper($data['code']),
            'type' => $data['type'],
            'value' => $data['value'],
            'min_order' => $data['min_order'] ?? 0,
            'max_uses' => $data['max_uses'] ?? null,
            'starts_at' => $data['starts_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('company.discounts.index', ['company' => $company->slug])->with('status', 'تم إنشاء كود الخصم.');
    }

    public function destroy(Request $request, Company $company, DiscountCode $discount): RedirectResponse
    {
        $discount->delete();

        return back()->with('status', 'تم حذف كود الخصم.');
    }
}
