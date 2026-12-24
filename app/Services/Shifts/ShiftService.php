<?php

namespace App\Services\Shifts;

use App\Models\Branch;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * إدارة ورديات الكاشير وضبط النقدية.
 *
 * - open(): فتح وردية جديدة للكاشير برصيد فكة افتتاحي.
 * - close(): إغلاق الوردية وحساب الفارق بين النقدية المعلنة والمتوقعة.
 * - expectedCash(): حساب النقدية التي "يجب" أن تكون في الدرج.
 */
class ShiftService
{
    /** فتح وردية (إن وُجدت وردية مفتوحة لنفس المستخدم والفرع نُعيدها بدل التكرار). */
    public function open(User $user, Branch $branch, float $openingCash): Shift
    {
        $existing = Shift::query()
            ->where('user_id', $user->id)
            ->where('branch_id', $branch->id)
            ->where('status', 'open')
            ->first();

        if ($existing) {
            return $existing;
        }

        return Shift::create([
            'company_id' => $branch->company_id,
            'branch_id' => $branch->id,
            'user_id' => $user->id,
            'starts_at' => now(),
            'status' => 'open',
            'opening_cash' => $openingCash,
        ]);
    }

    /**
     * الإغلاق الأعمى: الكاشير يُدخل النقدية الفعلية دون رؤية المتوقع،
     * ثم يحسب النظام الفارق (موجب = فائض، سالب = عجز).
     */
    public function close(Shift $shift, float $declaredCash, ?string $notes = null): Shift
    {
        if ($shift->status !== 'open') {
            throw ValidationException::withMessages(['shift' => 'الوردية مغلقة بالفعل.']);
        }

        $expected = $this->expectedCash($shift);
        $difference = round($declaredCash - $expected, 2);

        $shift->forceFill([
            'status' => 'closed',
            'ends_at' => now(),
            'closing_cash_declared' => $declaredCash,
            'expected_cash' => $expected,
            'difference' => $difference,
            'notes' => $notes,
        ])->save();

        return $shift;
    }

    /**
     * النقدية المتوقعة = رصيد البداية + مبيعات نقدية + مقبوضات نقدية − مصروفات/مرتجعات/سحب.
     */
    public function expectedCash(Shift $shift): float
    {
        $cashSales = (float) $shift->payments()
            ->where('method', 'cash')
            ->sum('amount');

        $cashOut = (float) $shift->cashMovements()
            ->whereIn('type', ['expense', 'withdrawal', 'refund'])
            ->sum('amount');

        $cashIn = (float) $shift->cashMovements()
            ->whereIn('type', ['deposit', 'income'])
            ->sum('amount');

        return round((float) $shift->opening_cash + $cashSales + $cashIn - $cashOut, 2);
    }
}
