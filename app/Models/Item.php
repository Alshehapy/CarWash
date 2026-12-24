<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * صنف مخزون.
 *
 * item_class:
 * - main: مادة رئيسية تُضبط بالجرد الدوري.
 * - simple: عهدة/أداة تُصرف يدويًا للموظف.
 * - retail: منتج يُباع للعميل ويُخصم آليًا من المخزون عند الفاتورة.
 * - is_diluted/dilution_water_parts: للمواد المركزة التي تُخفف بالماء.
 */
class Item extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'min_stock' => 'decimal:2',
            'reorder_qty' => 'decimal:2',
            'is_diluted' => 'boolean',
            'dilution_water_parts' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ItemCategory::class, 'category_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function stockBalances(): HasMany
    {
        return $this->hasMany(StockBalance::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isRetail(): bool
    {
        return $this->item_class === 'retail';
    }
}
