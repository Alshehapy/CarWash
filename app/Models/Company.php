<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * الشركة = المستأجر الأساسي (Tenant).
 *
 * كل بيانات النظام (فروع، مستخدمون، عملاء، خدمات، فواتير...) مرتبطة بشركة.
 * هذا النموذج نفسه لا يستخدم BelongsToCompany لأنه هو الجذر الذي تعود إليه.
 */
class Company extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'trial_ends_at' => 'datetime',
            'vat_rate' => 'decimal:2',
            'global_discount_percent' => 'decimal:2',
            'allow_negative_stock' => 'boolean',
        ];
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
