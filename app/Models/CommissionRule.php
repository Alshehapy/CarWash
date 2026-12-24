<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * قاعدة عمولة لخدمة: مبلغ ثابت أو نسبة. amountFor() يحسب قيمة العمولة.
 */
class CommissionRule extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function amountFor(float $lineTotal): float
    {
        return $this->type === 'percent'
            ? round($lineTotal * ((float) $this->value / 100), 2)
            : (float) $this->value;
    }
}
