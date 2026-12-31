<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SupplierPayment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['reception_id', 'client_uuid', 'amount_xof', 'method', 'reference', 'created_by', 'voided_by', 'voided_at'];

    protected $casts = ['method' => PaymentMethod::class, 'voided_at' => 'datetime'];
}
