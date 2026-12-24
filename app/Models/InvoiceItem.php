<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * سطر داخل الفاتورة.
 *
 * kind يحدد نوع البند:
 * - service: خدمة.
 * - bundle: باقة خدمات.
 * - subscription_sale: بيع خطة اشتراك.
 * - product: منتج تجزئة.
 * - is_covered_by_subscription: هل غطّاه اشتراك (سعر صفر).
 * - assigned_employee_id: الفني المنفّذ لحساب عمولته.
 */
class InvoiceItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'cost_snapshot' => 'decimal:2',
            'is_covered_by_subscription' => 'boolean',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function bundle(): BelongsTo
    {
        return $this->belongsTo(ServiceBundle::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(CustomerSubscription::class, 'subscription_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'assigned_employee_id');
    }
}
