<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * تصنيف أصناف المخزون (مواد كيميائية/عُهد/تجزئة...).
 */
class ItemCategory extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class, 'category_id');
    }
}
