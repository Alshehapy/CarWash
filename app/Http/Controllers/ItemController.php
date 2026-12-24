<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Unit;
use App\Services\Audit\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * إدارة أصناف المخزون (CRUD): مواد رئيسية، عُهد، ومنتجات تجزئة.
 */
class ItemController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $items = Item::query()
            ->with(['category', 'unit'])
            ->orderByRaw("FIELD(item_class, 'main', 'simple', 'retail')")
            ->orderBy('name_ar')
            ->get();

        return view('company.items.index', compact('items'));
    }

    public function create(Request $request, Company $company): View
    {
        return $this->form(new Item(['item_class' => 'main', 'is_active' => true]), $company);
    }

    public function edit(Request $request, Company $company, Item $item): View
    {
        return $this->form($item, $company);
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $this->persist($request, new Item);

        return redirect()->route('company.items.index', ['company' => $company->slug])->with('status', 'تم إنشاء الصنف.');
    }

    public function update(Request $request, Company $company, Item $item): RedirectResponse
    {
        $this->persist($request, $item);

        return redirect()->route('company.items.index', ['company' => $company->slug])->with('status', 'تم تحديث الصنف.');
    }

    public function destroy(Request $request, Company $company, Item $item): RedirectResponse
    {
        if ($item->stockBalances()->where('quantity', '>', 0)->exists()) {
            return back()->withErrors(['item' => 'لا يمكن حذف صنف له رصيد قائم.']);
        }

        app(AuditLogger::class)->log('deleted', 'inventory', 'حذف صنف: '.$item->name_ar, $item);
        $item->delete();

        return back()->with('status', 'تم حذف الصنف.');
    }

    protected function form(Item $item, Company $company): View
    {
        $categories = ItemCategory::query()->orderBy('name')->get();
        $units = Unit::query()->orderBy('name')->get();

        return view('company.items.form', compact('item', 'categories', 'units'));
    }

    protected function persist(Request $request, Item $item): void
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('items', 'code')->where('company_id', $request->attributes->get('tenant_company')->id)->ignore($item->id)],
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'item_class' => ['required', 'in:main,simple,retail'],
            'category_id' => ['nullable', 'integer', 'exists:item_categories,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'reorder_qty' => ['nullable', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'dilution_water_parts' => ['nullable', 'numeric', 'min:0'],
            'is_diluted' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $item->fill([
            'company_id' => $item->company_id ?: app(TenantContext::class)->id(),
            'code' => $data['code'],
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'] ?? null,
            'item_class' => $data['item_class'],
            'category_id' => $data['category_id'] ?? null,
            'unit_id' => $data['unit_id'] ?? null,
            'min_stock' => $data['min_stock'] ?? 0,
            'reorder_qty' => $data['reorder_qty'] ?? 0,
            'cost_price' => $data['cost_price'] ?? 0,
            'sale_price' => $data['sale_price'] ?? 0,
            'is_diluted' => $request->boolean('is_diluted'),
            'dilution_water_parts' => $data['dilution_water_parts'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ])->save();

        app(AuditLogger::class)->log($item->wasRecentlyCreated ? 'created' : 'updated', 'inventory', 'حفظ صنف: '.$item->name_ar, $item);
    }
}
