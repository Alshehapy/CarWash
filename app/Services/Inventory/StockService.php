<?php

namespace App\Services\Inventory;

use App\Models\Branch;
use App\Models\Item;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\Accounting\PeriodGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * محرّك حركة المخزون.
 *
 * كل زيادة/نقص في رصيد أي صنف تمر من هنا لضمان:
 * - تحديث جدول الأرصدة (stock_balances).
 * - تسجيل حركة تاريخية غير قابلة للحذف (stock_movements) مع الرصيد بعدها.
 * - حساب "متوسط التكلفة المرجح" WAC عند الاستلام.
 * - منع الرصيد السالب (إلا إذا سمحت الشركة بذلك).
 * - احترام الفترات المحاسبية المقفلة.
 *
 * المصطلحات:
 * - receive() = إدخال كمية (شراء، استلام نقل، زيادة جرد...).
 * - issue()   = إخراج كمية (صرف، بيع تجزئة، هالك، استهلاك جرد...).
 * - apply()   = الدالة الموحدة التي تنفّذ الحسابات فعليًا.
 */
class StockService
{
    /** إدخال كمية للمخزون (الكمية تُحوّل لموجبة دائمًا). */
    public function receive(
        Branch $branch,
        Item $item,
        float $quantity,
        string $type,
        float $unitCost,
        ?Model $reference = null,
        ?User $user = null,
        array $options = [],
    ): StockMovement {
        return $this->apply($branch, $item, abs($quantity), $type, $unitCost, $reference, $user, $options);
    }

    /** إخراج كمية من المخزون (الكمية تُحوّل لسالبة دائمًا). */
    public function issue(
        Branch $branch,
        Item $item,
        float $quantity,
        string $type,
        ?Model $reference = null,
        ?User $user = null,
        array $options = [],
    ): StockMovement {
        return $this->apply(
            $branch,
            $item,
            -abs($quantity),
            $type,
            (float) ($options['unit_cost'] ?? $item->cost_price),
            $reference,
            $user,
            $options
        );
    }

    /**
     * تنفيذ الحركة فعليًا.
     *
     * @param  float  $signedQuantity  موجب = إدخال، سالب = إخراج
     * @param  float  $unitCost  تكلفة الوحدة وقت الحركة
     * @param  Model|null  $reference  المستند المصدر (فاتورة/جرد/نقل...)
     */
    protected function apply(
        Branch $branch,
        Item $item,
        float $signedQuantity,
        string $type,
        float $unitCost,
        ?Model $reference,
        ?User $user,
        array $options,
    ): StockMovement {
        // لا حركة مخزون داخل فترة محاسبية مقفلة.
        app(PeriodGuard::class)->assertOpen($branch->company_id, $options['occurred_at'] ?? now());

        // جلب رصيد الصنف في هذا الفرع، أو إنشاؤه برصيد صفر.
        $balance = StockBalance::query()->firstOrCreate(
            ['branch_id' => $branch->id, 'item_id' => $item->id],
            [
                'company_id' => $branch->company_id,
                'quantity' => 0,
                'avg_cost' => $unitCost,
            ]
        );

        $oldQty = (float) $balance->quantity;
        $oldAvg = (float) $balance->avg_cost;
        $newQty = round($oldQty + $signedQuantity, 3);

        // منع الرصيد السالب إن كانت سياسة الشركة تمنعه.
        if ($newQty < 0 && ! $branch->company->allow_negative_stock) {
            throw ValidationException::withMessages([
                'stock' => "الكمية المتاحة من «{$item->name_ar}» غير كافية (المتاح: {$oldQty}).",
            ]);
        }

        // حساب متوسط التكلفة المرجح WAC عند الإدخال:
        // (الرصيد القديم × تكلفته + الكمية الجديدة × تكلفتها) ÷ الرصيد الجديد.
        $newAvg = $oldAvg;

        if ($signedQuantity > 0 && $newQty > 0) {
            $newAvg = round((($oldQty * $oldAvg) + ($signedQuantity * $unitCost)) / $newQty, 4);
        }

        $balance->forceFill([
            'quantity' => $newQty,
            'avg_cost' => $newAvg,
        ])->save();

        // تسجيل الحركة التاريخية مع الرصيد الناتج (balance_after).
        return StockMovement::create([
            'company_id' => $branch->company_id,
            'branch_id' => $branch->id,
            'item_id' => $item->id,
            'type' => $type,
            'quantity' => $signedQuantity,
            'unit_cost' => $unitCost,
            'total_cost' => round(abs($signedQuantity) * $unitCost, 4),
            'balance_after' => $newQty,
            'reference_type' => $reference ? $reference::class : null,
            'reference_id' => $reference?->getKey(),
            'notes' => $options['notes'] ?? null,
            'occurred_at' => $options['occurred_at'] ?? now(),
            'created_by' => $user?->id,
        ]);
    }
}
