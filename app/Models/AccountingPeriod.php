<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * فترة محاسبية (شهر/سنة) وحالة قفلها. المقفلة تمنع أي حركة مالية/مخزنية.
 */
class AccountingPeriod extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
            'year' => 'integer',
            'month' => 'integer',
        ];
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(PeriodSnapshot::class);
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }
}
