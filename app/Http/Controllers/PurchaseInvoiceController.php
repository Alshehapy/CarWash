<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Item;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Supplier;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * فواتير الشراء: إنشاء مسودة، ترحيل (يزيد المخزون ويعيد حساب WAC)،
 * وتسجيل دفعات المورد.
 */
class PurchaseInvoiceController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $invoices = PurchaseInvoice::query()
            ->with(['branch', 'supplier'])
            ->latest('date')
            ->paginate(20);

        return view('company.purchases.index', compact('invoices'));
    }

    public function create(Request $request, Company $company): View
    {
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();
        $suppliers = Supplier::query()->orderBy('name')->get();
        $items = Item::query()->where('is_active', true)->orderBy('name_ar')->get();

        return view('company.purchases.create', compact('branches', 'suppliers', 'items'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'supplier_id' => ['nullable', 'integer', 'exists:suppliers,id'],
            'date' => ['required', 'date'],
            'supplier_invoice_no' => ['nullable', 'string', 'max:50'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'rows.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'rows.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $invoice = DB::transaction(function () use ($data, $company, $request): PurchaseInvoice {
            $rows = collect($data['rows'])->filter(fn ($row) => (float) $row['quantity'] > 0);
            $subtotal = round($rows->sum(fn ($row) => (float) $row['quantity'] * (float) $row['unit_cost']), 2);
            $discount = min((float) ($data['discount_amount'] ?? 0), $subtotal);
            $net = round($subtotal - $discount, 2);
            $vatRate = (float) $company->vat_rate;
            $vat = round($net * $vatRate / 100, 2);

            $invoice = PurchaseInvoice::create([
                'company_id' => $company->id,
                'branch_id' => $data['branch_id'],
                'supplier_id' => $data['supplier_id'] ?? null,
                'number' => 'PUR-'.now()->year.'-'.str_pad((string) (PurchaseInvoice::query()->count() + 1), 5, '0', STR_PAD_LEFT),
                'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null,
                'date' => $data['date'],
                'subtotal' => $subtotal,
                'discount_type' => $discount > 0 ? 'fixed' : null,
                'discount_amount' => $discount,
                'vat_amount' => $vat,
                'total' => round($net + $vat, 2),
                'paid_amount' => 0,
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            foreach ($rows as $row) {
                PurchaseInvoiceItem::create([
                    'purchase_invoice_id' => $invoice->id,
                    'item_id' => $row['item_id'],
                    'quantity' => $row['quantity'],
                    'unit_cost' => $row['unit_cost'],
                    'subtotal' => round((float) $row['quantity'] * (float) $row['unit_cost'], 2),
                ]);
            }

            return $invoice;
        });

        return redirect()->route('company.purchases.show', ['company' => $company->slug, 'purchaseInvoice' => $invoice])->with('status', 'تم حفظ فاتورة الشراء كمسودة.');
    }

    public function show(Request $request, Company $company, PurchaseInvoice $purchaseInvoice): View
    {
        $purchaseInvoice->load(['branch', 'supplier', 'items.item']);

        return view('company.purchases.show', compact('purchaseInvoice'));
    }

    public function post(Request $request, Company $company, PurchaseInvoice $purchaseInvoice): RedirectResponse
    {
        if ($purchaseInvoice->status === 'posted') {
            return back()->withErrors(['invoice' => 'الفاتورة مرحّلة مسبقاً.']);
        }

        DB::transaction(function () use ($purchaseInvoice, $request): void {
            $branch = Branch::query()->findOrFail($purchaseInvoice->branch_id);

            $purchaseInvoice->load('items');

            $lineTotal = $purchaseInvoice->items->sum('subtotal');
            $discountShare = $lineTotal > 0 ? (float) $purchaseInvoice->discount_amount / $lineTotal : 0;

            foreach ($purchaseInvoice->items as $line) {
                $item = Item::query()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $netUnitCost = round((float) $line->unit_cost * (1 - $discountShare), 4);

                app(StockService::class)->receive(
                    $branch,
                    $item,
                    (float) $line->quantity,
                    'purchase',
                    $netUnitCost,
                    $purchaseInvoice,
                    $request->user(),
                    ['notes' => 'فاتورة شراء '.$purchaseInvoice->number],
                );

                $item->update(['cost_price' => $netUnitCost]);
            }

            $purchaseInvoice->update(['status' => 'posted']);

            app(AuditLogger::class)->log('purchase_posted', 'purchases', 'ترحيل فاتورة شراء '.$purchaseInvoice->number, $purchaseInvoice);
        });

        return redirect()->route('company.purchases.show', ['company' => $company->slug, 'purchaseInvoice' => $purchaseInvoice])->with('status', 'تم ترحيل الفاتورة وتحديث أرصدة المخزون ومتوسط التكلفة.');
    }

    public function pay(Request $request, Company $company, PurchaseInvoice $purchaseInvoice): RedirectResponse
    {
        if ($purchaseInvoice->status !== 'posted') {
            return back()->withErrors(['payment' => 'يجب ترحيل الفاتورة قبل تسجيل الدفع.']);
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'in:cash,bank_transfer'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $newPaid = round((float) $purchaseInvoice->paid_amount + (float) $data['amount'], 2);

        if ($newPaid > (float) $purchaseInvoice->total + 0.01) {
            return back()->withErrors(['amount' => 'المبلغ يتجاوز إجمالي الفاتورة.']);
        }

        $purchaseInvoice->update(['paid_amount' => $newPaid]);

        app(AuditLogger::class)->log('purchase_paid', 'purchases', 'دفعة على فاتورة '.$purchaseInvoice->number, $purchaseInvoice);

        return back()->with('status', 'تم تسجيل الدفعة.');
    }

    public function destroy(Request $request, Company $company, PurchaseInvoice $purchaseInvoice): RedirectResponse
    {
        if ($purchaseInvoice->status === 'posted') {
            return back()->withErrors(['invoice' => 'لا يمكن حذف فاتورة مرحّلة.']);
        }

        $purchaseInvoice->delete();

        return redirect()->route('company.purchases.index', ['company' => $company->slug])->with('status', 'تم حذف المسودة.');
    }
}
