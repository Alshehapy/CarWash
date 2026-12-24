<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Invoice;
use App\Services\Invoices\InvoiceService;
use App\Services\Zatca\ZatcaQrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * الفواتير: عرضها وتصفيتها، عرض فاتورة، طباعة حرارية مع رمز ZATCA،
 * وإلغاء الفاتورة عبر إشعار دائن (لا حذف بعد الترحيل).
 */
class InvoiceController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $query = Invoice::query()
            ->with(['customer', 'branch', 'cashier'])
            ->where('type', 'sale');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($branchId = $request->query('branch_id')) {
            $query->where('branch_id', $branchId);
        }

        if ($from = $request->query('from')) {
            $query->whereDate('issued_at', '>=', $from);
        }

        if ($to = $request->query('to')) {
            $query->whereDate('issued_at', '<=', $to);
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search): void {
                $q->where('number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"));
            });
        }

        $invoices = $query->latest('issued_at')->paginate(20)->withQueryString();

        $summary = [
            'count' => (clone $query)->count(),
            'total' => (float) (clone $query)->where('status', 'paid')->sum('total'),
        ];

        $branches = Branch::query()->orderBy('name')->get();

        return view('company.invoices.index', compact('invoices', 'summary', 'branches'));
    }

    public function show(Request $request, Company $company, Invoice $invoice): View
    {
        $invoice->load(['items.service', 'items.employee', 'payments', 'customer', 'vehicle', 'branch.company', 'cashier']);

        $qrSvg = $invoice->qr_payload
            ? app(ZatcaQrService::class)->svg($invoice->qr_payload, 170)
            : null;

        return view('company.invoices.show', compact('invoice', 'qrSvg'));
    }

    public function print(Request $request, Company $company, Invoice $invoice): View
    {
        $invoice->load(['items', 'payments', 'customer', 'vehicle', 'branch.company', 'cashier']);

        $qrSvg = $invoice->qr_payload
            ? app(ZatcaQrService::class)->svg($invoice->qr_payload, 150)
            : null;

        $invoice->increment('printed_count');

        return view('company.invoices.receipt', compact('invoice', 'qrSvg'));
    }

    public function cancel(Request $request, Company $company, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $credit = app(InvoiceService::class)->cancel($invoice, $data['reason'], $request->user());

        return redirect()
            ->route('company.invoices.show', ['company' => $company->slug, 'invoice' => $credit->id])
            ->with('status', 'تم إلغاء الفاتورة وإنشاء إشعار دائن رقم '.$credit->number);
    }
}
