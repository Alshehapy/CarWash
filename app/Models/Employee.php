<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * موظف (فني غسيل/تلميع/مشرف...).
 *
 * قد يرتبط بحساب دخول (user_id) أو لا يملك حسابًا إطلاقًا.
 * salary_type يحدد طريقة حساب الراتب (شهري/أسبوعي/يومي/بالساعة)،
 * وترتبط به الرواتب والسلف والعمولات وسندات صرف العهد.
 */
class Employee extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'iqama_expiry' => 'date',
            'hire_date' => 'date',
            'salary_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(Payslip::class);
    }

    public function advances(): HasMany
    {
        return $this->hasMany(Advance::class);
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(Commission::class);
    }

    public function issuedStock(): HasMany
    {
        return $this->hasMany(StockIssue::class, 'receiver_employee_id');
    }
}
