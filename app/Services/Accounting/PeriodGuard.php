<?php

namespace App\Services\Accounting;

use App\Models\AccountingPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * حارس الفترات المحاسبية المقفلة.
 *
 * متى يُستخدم؟
 * قبل أي حركة مالية أو مخزنية (فاتورة، إلغاء، صرف مخزون، مصروف، إيراد...).
 *
 * المنطق:
 * - نأخذ شركة الحركة وتاريخها.
 * - نبحث عن فترة مقفلة (شهرية أو سنوية) تغطي هذا التاريخ.
 * - إن وُجدت نرفع خطأ تحقق يمنع الحركة، لأن البيانات المجمّدة لا تُعدّل.
 */
class PeriodGuard
{
    /**
     * @param  int  $companyId  الشركة
     * @param  Carbon|string|null  $date  تاريخ الحركة (افتراضيًا الآن)
     *
     * @throws ValidationException إذا كانت الفترة مقفلة
     */
    public function assertOpen(int $companyId, Carbon|string|null $date = null): void
    {
        $moment = $date instanceof Carbon ? $date : Carbon::parse($date ?? now());
        $year = (int) $moment->year;
        $month = (int) $moment->month;

        // فترة مقفلة = (قفل سنة كاملة لنفس السنة) أو (قفل شهر لنفس السنة والشهر).
        $closed = AccountingPeriod::query()
            ->where('company_id', $companyId)
            ->where('status', 'closed')
            ->where(function ($query) use ($year, $month): void {
                $query->where(function ($yearPeriod) use ($year): void {
                    $yearPeriod->where('type', 'year')->where('year', $year);
                })->orWhere(function ($monthPeriod) use ($year, $month): void {
                    $monthPeriod->where('type', 'month')->where('year', $year)->where('month', $month);
                });
            })
            ->exists();

        if ($closed) {
            throw ValidationException::withMessages([
                'period' => 'الفترة المحاسبية ('.$year.'-'.str_pad((string) $month, 2, '0', STR_PAD_LEFT).') مقفلة. لا يمكن إجراء حركات مالية أو مخزنية فيها.',
            ]);
        }
    }
}
