<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * تصنيف مصروف (إيجار/كهرباء/صيانة...).
 */
class ExpenseCategory extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'category_id');
    }
}
