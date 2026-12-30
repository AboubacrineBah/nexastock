<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReceptionLine extends Model
{
    use BelongsToTenant;

    protected $fillable = ['product_id', 'bales', 'pieces_per_bale', 'bale_price_xof', 'allocated_fees_xof'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
