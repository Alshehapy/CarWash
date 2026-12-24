<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * عميل المغسلة.
 *
 * - الجوال فريد داخل الشركة (لمنع تكرار الحساب).
 * - wallet_balance: رصيد محفظة مسبق الدفع.
 * - loyalty_points: نقاط الولاء المكتسبة غير المستبدلة.
 * - يرتبط بسيارات وفواتير واشتراكات وحجوزات.
 */
class Customer extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'wallet_balance' => 'decimal:2',
            'loyalty_points' => 'integer',
        ];
    }

    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(CustomerSubscription::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function loyaltyTransactions(): HasMany
    {
        return $this->hasMany(LoyaltyTransaction::class);
    }

    public function activeSubscription(): ?CustomerSubscription
    {
        return $this->subscriptions()
            ->where('status', 'active')
            ->whereDate('expires_at', '>=', now()->toDateString())
            ->latest()
            ->first();
    }
}
