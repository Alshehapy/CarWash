<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Supplier;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * إدارة الموردين (CRUD) المستخدمين في فواتير الشراء.
 */
class SupplierController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $suppliers = Supplier::query()->withCount('purchaseInvoices')->orderBy('name')->paginate(20);

        return view('company.suppliers.index', compact('suppliers'));
    }

    public function create(Request $request, Company $company): View
    {
        return view('company.suppliers.form', ['supplier' => new Supplier]);
    }

    public function edit(Request $request, Company $company, Supplier $supplier): View
    {
        return view('company.suppliers.form', compact('supplier'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $this->persist($request, new Supplier, $company);

        return redirect()->route('company.suppliers.index', ['company' => $company->slug])->with('status', 'تم إنشاء المورد.');
    }

    public function update(Request $request, Company $company, Supplier $supplier): RedirectResponse
    {
        $this->persist($request, $supplier, $company);

        return redirect()->route('company.suppliers.index', ['company' => $company->slug])->with('status', 'تم تحديث المورد.');
    }

    public function destroy(Request $request, Company $company, Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchaseInvoices()->exists()) {
            return back()->withErrors(['supplier' => 'لا يمكن حذف مورد مرتبط بفواتير شراء.']);
        }

        app(AuditLogger::class)->log('supplier_deleted', 'purchases', 'حذف مورد: '.$supplier->name, $supplier);
        $supplier->delete();

        return back()->with('status', 'تم حذف المورد.');
    }

    protected function persist(Request $request, Supplier $supplier, Company $company): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
            'vat_number' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        $supplier->fill($data + ['company_id' => $supplier->company_id ?: $company->id])->save();

        app(AuditLogger::class)->log($supplier->wasRecentlyCreated ? 'supplier_created' : 'supplier_updated', 'purchases', 'حفظ مورد: '.$supplier->name, $supplier);
    }
}
