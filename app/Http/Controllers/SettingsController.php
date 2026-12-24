<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * إعدادات الشركة: بيانات المنشأة، الضريبة، العملة، وسياسة المخزون.
 */
class SettingsController extends Controller
{
    public function edit(Request $request, Company $company): View
    {
        $branches = $company->branches()->orderBy('name')->get();

        return view('company.settings.edit', compact('company', 'branches'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['nullable', 'string', 'max:150'],
            'vat_number' => ['nullable', 'string', 'max:20'],
            'cr_number' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'city' => ['nullable', 'string', 'max:50'],
            'street_name' => ['nullable', 'string', 'max:100'],
            'building_number' => ['nullable', 'string', 'max:10'],
            'district' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'additional_number' => ['nullable', 'string', 'max:10'],
            'currency' => ['required', 'string', 'max:5'],
            'vat_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'global_discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'allow_negative_stock' => ['nullable', 'boolean'],
        ]);

        $data['allow_negative_stock'] = $request->boolean('allow_negative_stock');

        $company->update($data);

        return back()->with('status', 'تم حفظ الإعدادات بنجاح.');
    }
}
