<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CustomerPayment extends Model
{
    use BelongsToTenant;

    protected $fillable = ['sale_id', 'client_uuid', 'amount_xof', 'method', 'reference', 'created_by', 'voided_by', 'voided_at'];

    protected $casts = ['method' => PaymentMethod::class, 'voided_at' => 'datetime'];
}
