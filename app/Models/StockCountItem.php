<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * سطر جرد: الرصيد المتوقع مقابل المعدود، والفارق وقيمته.
 */
class StockCountItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'expected_qty' => 'decimal:3',
            'counted_qty' => 'decimal:3',
            'diff_qty' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'diff_value' => 'decimal:4',
        ];
    }

    public function stockCount(): BelongsTo
    {
        return $this->belongsTo(StockCount::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
