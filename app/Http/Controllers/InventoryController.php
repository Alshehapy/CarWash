<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Item;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * عرض أرصدة المخزون حسب الموقع، قيمة المخزون، التنبيهات، وآخر الحركات.
 */
class InventoryController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();

        $branchId = (int) ($request->query('branch')
            ?? $request->user()->default_branch_id
            ?? $branches->first()?->id);

        $items = Item::query()
            ->with(['category', 'unit', 'stockBalances' => fn ($query) => $query->where('branch_id', $branchId)])
            ->orderByRaw("FIELD(item_class, 'main', 'simple', 'retail')")
            ->orderBy('name_ar')
            ->get();

        $lowStock = $items->filter(function (Item $item): bool {
            $quantity = (float) optional($item->stockBalances->first())->quantity;

            return $item->item_class !== 'retail' && $quantity <= (float) $item->min_stock;
        })->count();

        $stockValue = (float) $items->sum(function (Item $item): float {
            $balance = $item->stockBalances->first();

            return $balance ? (float) $balance->quantity * (float) $balance->avg_cost : 0;
        });

        $recentMovements = StockMovement::query()
            ->with(['item', 'branch'])
            ->where('branch_id', $branchId)
            ->latest('occurred_at')
            ->limit(12)
            ->get();

        return view('company.inventory.index', compact('branches', 'branchId', 'items', 'lowStock', 'stockValue', 'recentMovements'));
    }
}
