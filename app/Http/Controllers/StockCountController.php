<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Item;
use App\Models\StockBalance;
use App\Models\StockCount;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * الجرد الدوري: إنشاء سند جرد (مسودة) ثم ترحيله.
 * الترحيل يحسب الفارق ويولّد حركات استهلاك/زيادة ويحدّث الأرصدة.
 */
class StockCountController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $counts = StockCount::query()
            ->with(['branch', 'countedBy'])
            ->withCount('items')
            ->latest('count_date')
            ->paginate(20);

        return view('company.stock-counts.index', compact('counts'));
    }

    public function create(Request $request, Company $company): View
    {
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();

        $branchId = (int) ($request->query('branch') ?? $request->user()->default_branch_id ?? $branches->first()?->id);

        $items = Item::query()
            ->with(['stockBalances' => fn ($query) => $query->where('branch_id', $branchId)])
            ->where('is_active', true)
            ->whereIn('item_class', ['main', 'simple'])
            ->orderBy('name_ar')
            ->get();

        return view('company.stock-counts.create', compact('branches', 'branchId', 'items'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'type' => ['required', 'in:opening,weekly,monthly,surprise,year_end'],
            'count_date' => ['required', 'date'],
            'counted' => ['required', 'array'],
            'counted.*' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $count = DB::transaction(function () use ($data, $company, $request): StockCount {
            $branch = Branch::query()->findOrFail($data['branch_id']);

            $count = StockCount::create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'type' => $data['type'],
                'count_date' => $data['count_date'],
                'status' => 'draft',
                'counted_by' => $request->user()->id,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['counted'] as $itemId => $countedQty) {
                if ($countedQty === null || $countedQty === '') {
                    continue;
                }

                $item = Item::query()->find($itemId);
                if (! $item) {
                    continue;
                }

                $balance = StockBalance::query()->firstOrCreate(
                    ['branch_id' => $branch->id, 'item_id' => $item->id],
                    ['company_id' => $company->id, 'quantity' => 0, 'avg_cost' => $item->cost_price]
                );

                $expected = (float) $balance->quantity;
                $counted = (float) $countedQty;
                $diff = round($counted - $expected, 3);
                $unitCost = (float) ($balance->avg_cost ?: $item->cost_price);

                $count->items()->create([
                    'item_id' => $item->id,
                    'expected_qty' => $expected,
                    'counted_qty' => $counted,
                    'diff_qty' => $diff,
                    'unit_cost' => $unitCost,
                    'diff_value' => round($diff * $unitCost, 4),
                ]);
            }

            return $count;
        });

        return redirect()->route('company.stock-counts.show', ['company' => $company->slug, 'stockCount' => $count])->with('status', 'تم حفظ سند الجرد كمسودة. راجعه ثم رحّله.');
    }

    public function show(Request $request, Company $company, StockCount $stockCount): View
    {
        $stockCount->load(['branch', 'items.item', 'countedBy', 'approvedBy']);

        return view('company.stock-counts.show', compact('stockCount'));
    }

    public function post(Request $request, Company $company, StockCount $stockCount): RedirectResponse
    {
        if ($stockCount->isPosted()) {
            return back()->withErrors(['count' => 'السند مرحّل مسبقاً.']);
        }

        DB::transaction(function () use ($stockCount, $request): void {
            $branch = Branch::query()->findOrFail($stockCount->branch_id);

            foreach ($stockCount->items as $line) {
                $item = Item::query()->find($line->item_id);
                if (! $item) {
                    continue;
                }

                $balance = StockBalance::query()->firstOrCreate(
                    ['branch_id' => $branch->id, 'item_id' => $item->id],
                    ['company_id' => $stockCount->company_id, 'quantity' => 0, 'avg_cost' => $item->cost_price]
                );

                $expected = (float) $balance->quantity;
                $counted = (float) $line->counted_qty;
                $diff = round($counted - $expected, 3);
                $unitCost = (float) ($balance->avg_cost ?: $item->cost_price);

                $line->update([
                    'expected_qty' => $expected,
                    'diff_qty' => $diff,
                    'unit_cost' => $unitCost,
                    'diff_value' => round($diff * $unitCost, 4),
                ]);

                if (abs($diff) < 0.0001) {
                    continue;
                }

                if ($diff > 0) {
                    app(StockService::class)->receive($branch, $item, $diff, 'count_surplus', $unitCost, $stockCount, $request->user(), ['notes' => 'زيادة جرد']);
                } else {
                    app(StockService::class)->issue($branch, $item, abs($diff), 'count_consumption', $stockCount, $request->user(), ['unit_cost' => $unitCost, 'notes' => 'استهلاك جرد']);
                }
            }

            $stockCount->update(['status' => 'posted', 'approved_by' => $request->user()->id]);

            app(AuditLogger::class)->log('stock_count_posted', 'inventory', 'ترحيل جرد رقم '.$stockCount->id, $stockCount);
        });

        return redirect()->route('company.stock-counts.show', ['company' => $company->slug, 'stockCount' => $stockCount])->with('status', 'تم ترحيل الجرد وتحديث أرصدة المخزون.');
    }
}
