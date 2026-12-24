<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * اشتراك عميل بالزيارات.
 *
 * - visits_total: عدد الزيارات المشتراة.
 * - visits_used: المستهلك منها.
 * - expires_at: تاريخ الانتهاء (يتحول تلقائيًا إلى expired بمهمة يومية).
 * - remainingVisits()/isUsable(): دوال مساعدة للكاشير.
 */
class CustomerSubscription extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'expires_at' => 'date',
            'visits_total' => 'integer',
            'visits_used' => 'integer',
            'price_paid' => 'decimal:2',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function usages(): HasMany
    {
        return $this->hasMany(SubscriptionUsage::class);
    }

    public function remainingVisits(): int
    {
        return max(0, $this->visits_total - $this->visits_used);
    }

    public function isUsable(): bool
    {
        return $this->status === 'active'
            && $this->remainingVisits() > 0
            && $this->expires_at->gte(now()->startOfDay());
    }
}
