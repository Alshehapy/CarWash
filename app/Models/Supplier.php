<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * مورد فواتير الشراء (الاسم، الهاتف، الرقم الضريبي...).
 */
class Supplier extends Model
{
    use BelongsToCompany;

    protected $guarded = [];

    public function purchaseInvoices(): HasMany
    {
        return $this->hasMany(PurchaseInvoice::class);
    }
}
