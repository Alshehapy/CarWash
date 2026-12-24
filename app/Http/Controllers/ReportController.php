<?php

namespace App\Http\Controllers;

use App\Models\Commission;
use App\Models\Company;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payslip;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * مركز التقارير: قائمة الدخل P&L، المبيعات حسب الخدمة/الفرع،
 * المصروفات حسب التصنيف، وتصدير المبيعات CSV.
 */
class ReportController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        $fromAt = Carbon::parse($from)->startOfDay();
        $toAt = Carbon::parse($to)->endOfDay();

        $salesQuery = Invoice::query()
            ->where('type', 'sale')
            ->where('status', 'paid')
            ->whereBetween('issued_at', [$fromAt, $toAt]);

        $salesTotal = (float) (clone $salesQuery)->sum('total');
        $salesCount = (clone $salesQuery)->count();
        $vatTotal = (float) (clone $salesQuery)->sum('vat_amount');
        $discountTotal = (float) (clone $salesQuery)->sum('discount_amount');
        $salesCost = (float) (clone $salesQuery)->sum('estimated_cost');

        $incomeTotal = (float) Income::query()->whereBetween('income_date', [$from, $to])->sum('amount');
        $expenseTotal = (float) Expense::query()->whereBetween('expense_date', [$from, $to])->sum('amount');

        $payrollTotal = (float) Payslip::query()
            ->whereIn('status', ['approved', 'partial', 'paid'])
            ->whereBetween('period_start', [$from, $to])
            ->sum('net_amount');

        $commissionTotal = (float) Commission::query()
            ->whereIn('status', ['approved', 'paid'])
            ->whereBetween('created_at', [$fromAt, $toAt])
            ->sum('amount');

        $countConsumption = (float) StockMovement::query()
            ->whereIn('type', ['count_consumption'])
            ->whereBetween('occurred_at', [$fromAt, $toAt])
            ->sum('total_cost');

        $wastage = (float) StockMovement::query()
            ->where('type', 'wastage')
            ->whereBetween('occurred_at', [$fromAt, $toAt])
            ->sum('total_cost');

        $revenue = round($salesTotal + $incomeTotal, 2);
        $cogs = round($salesCost + $countConsumption, 2);
        $grossProfit = round($revenue - $cogs, 2);
        $opex = round($expenseTotal + $payrollTotal + $commissionTotal + $wastage, 2);
        $netProfit = round($grossProfit - $opex, 2);

        $salesByService = InvoiceItem::query()
            ->selectRaw('service_id, COUNT(*) as sold, SUM(invoice_items.subtotal) as revenue')
            ->whereNotNull('service_id')
            ->whereHas('invoice', function ($query) use ($fromAt, $toAt): void {
                $query->where('type', 'sale')->where('status', 'paid')->whereBetween('issued_at', [$fromAt, $toAt]);
            })
            ->with('service')
            ->groupBy('service_id')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        $expensesByCategory = Expense::query()
            ->selectRaw('category_id, SUM(amount) as total')
            ->whereBetween('expense_date', [$from, $to])
            ->with('category')
            ->groupBy('category_id')
            ->orderByDesc('total')
            ->get();

        $salesByBranch = Invoice::query()
            ->selectRaw('branch_id, COUNT(*) as invoices, SUM(total) as total')
            ->where('type', 'sale')
            ->where('status', 'paid')
            ->whereBetween('issued_at', [$fromAt, $toAt])
            ->with('branch')
            ->groupBy('branch_id')
            ->orderByDesc('total')
            ->get();

        return view('company.reports.index', compact(
            'from', 'to',
            'salesTotal', 'salesCount', 'vatTotal', 'discountTotal',
            'incomeTotal', 'expenseTotal', 'payrollTotal', 'commissionTotal',
            'countConsumption', 'wastage',
            'revenue', 'cogs', 'grossProfit', 'opex', 'netProfit',
            'salesByService', 'expensesByCategory', 'salesByBranch',
        ));
    }

    public function export(Request $request, Company $company): StreamedResponse
    {
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        $invoices = Invoice::query()
            ->with(['customer', 'branch'])
            ->where('type', 'sale')
            ->whereBetween('issued_at', [Carbon::parse($from)->startOfDay(), Carbon::parse($to)->endOfDay()])
            ->orderBy('issued_at')
            ->get();

        $filename = 'lamaa-sales-'.$from.'-'.$to.'.csv';

        return response()->streamDownload(function () use ($invoices): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['رقم الفاتورة', 'التاريخ', 'العميل', 'الفرع', 'المجموع', 'الخصم', 'الضريبة', 'الإجمالي', 'الحالة']);

            foreach ($invoices as $invoice) {
                fputcsv($handle, [
                    $invoice->number,
                    optional($invoice->issued_at)->format('Y-m-d H:i'),
                    $invoice->customer?->name ?? 'عميل عابر',
                    $invoice->branch?->name,
                    number_format((float) $invoice->subtotal, 2, '.', ''),
                    number_format((float) $invoice->discount_amount, 2, '.', ''),
                    number_format((float) $invoice->vat_amount, 2, '.', ''),
                    number_format((float) $invoice->total, 2, '.', ''),
                    $invoice->status,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
