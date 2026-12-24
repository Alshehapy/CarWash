<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * مستخدم الشركة (مدير/كاشير/محاسب/أمين مخزن...).
 *
 * - يستخدم حارس web، ويُعزل تلقائيًا بالشركة (BelongsToCompany).
 * - يحمل أدواره وصلاحياته عبر Spatie (HasRoles) بنظام الفرق = company_id.
 * - max_discount_percent: سقف الخصم الشخصي المسموح له في الكاشير.
 * - all_branches: هل يصل لكل الفروع أم لفروع محددة (branch_user).
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BelongsToCompany, HasFactory, HasRoles, Notifiable;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'all_branches' => 'boolean',
            'max_discount_percent' => 'decimal:2',
            'last_login_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class)->withTimestamps();
    }

    public function defaultBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'default_branch_id');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(Shift::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'cashier_id');
    }

    public function accessibleBranchIds(): array
    {
        if ($this->all_branches) {
            return $this->company?->branches()->pluck('id')->all() ?? [];
        }

        return $this->branches()->pluck('branches.id')->all();
    }
}
