<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Item;
use App\Models\StockBalance;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * النقل الداخلي بين الفروع/المستودعات:
 * إنشاء أمر ← إرسال (خصم من المصدر) ← استلام (إضافة للوجهة).
 */
class StockTransferController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $transfers = StockTransfer::query()
            ->with(['fromBranch', 'toBranch'])
            ->withCount('items')
            ->latest()
            ->paginate(20);

        return view('company.transfers.index', compact('transfers'));
    }

    public function create(Request $request, Company $company): View
    {
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();
        $items = Item::query()->where('is_active', true)->orderBy('name_ar')->get();

        return view('company.transfers.create', compact('branches', 'items'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'from_branch_id' => ['required', 'integer', 'exists:branches,id'],
            'to_branch_id' => ['required', 'integer', 'exists:branches,id', 'different:from_branch_id'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'rows.*.quantity' => ['required', 'numeric', 'min:0.001'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $transfer = DB::transaction(function () use ($data, $company, $request): StockTransfer {
            $transfer = StockTransfer::create([
                'company_id' => $company->id,
                'from_branch_id' => $data['from_branch_id'],
                'to_branch_id' => $data['to_branch_id'],
                'transfer_number' => 'TRF-'.now()->year.'-'.str_pad((string) (StockTransfer::query()->count() + 1), 5, '0', STR_PAD_LEFT),
                'status' => 'draft',
                'created_by' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['rows'] as $row) {
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'item_id' => $row['item_id'],
                    'quantity' => $row['quantity'],
                ]);
            }

            return $transfer;
        });

        return redirect()->route('company.transfers.show', ['company' => $company->slug, 'transfer' => $transfer])->with('status', 'تم إنشاء أمر النقل.');
    }

    public function show(Request $request, Company $company, StockTransfer $transfer): View
    {
        $transfer->load(['fromBranch', 'toBranch', 'items.item']);

        return view('company.transfers.show', compact('transfer'));
    }

    public function send(Request $request, Company $company, StockTransfer $transfer): RedirectResponse
    {
        if ($transfer->status !== 'draft') {
            return back()->withErrors(['transfer' => 'لا يمكن إرسال هذا الأمر.']);
        }

        DB::transaction(function () use ($transfer, $request): void {
            $from = Branch::query()->findOrFail($transfer->from_branch_id);

            foreach ($transfer->items as $line) {
                $item = Item::query()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $balance = StockBalance::query()->where('branch_id', $from->id)->where('item_id', $item->id)->first();
                $unitCost = (float) ($balance->avg_cost ?: $item->cost_price);

                app(StockService::class)->issue($from, $item, (float) $line->quantity, 'transfer_out', $transfer, $request->user(), ['unit_cost' => $unitCost]);
            }

            $transfer->update(['status' => 'sent', 'sent_at' => now()]);

            app(AuditLogger::class)->log('transfer_sent', 'transfers', 'إرسال نقل '.$transfer->transfer_number, $transfer);
        });

        return back()->with('status', 'تم إرسال الشحنة وخصم الرصيد من المصدر.');
    }

    public function receive(Request $request, Company $company, StockTransfer $transfer): RedirectResponse
    {
        if ($transfer->status !== 'sent') {
            return back()->withErrors(['transfer' => 'لا يمكن استلام هذا الأمر.']);
        }

        DB::transaction(function () use ($transfer, $request): void {
            $to = Branch::query()->findOrFail($transfer->to_branch_id);

            foreach ($transfer->items as $line) {
                $item = Item::query()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                app(StockService::class)->receive($to, $item, (float) $line->quantity, 'transfer_in', (float) $item->cost_price, $transfer, $request->user());
            }

            $transfer->update(['status' => 'received', 'received_at' => now()]);

            app(AuditLogger::class)->log('transfer_received', 'transfers', 'استلام نقل '.$transfer->transfer_number, $transfer);
        });

        return back()->with('status', 'تم استلام الشحنة وإضافة الرصيد للفرع الوجهة.');
    }
}
