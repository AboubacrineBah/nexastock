<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use BelongsToTenant;

    protected $fillable = ['customer_id', 'created_by', 'cancelled_by', 'number', 'client_uuid', 'total_xof', 'cancelled_at'];

    protected $casts = ['cancelled_at' => 'datetime'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines()
    {
        return $this->hasMany(SaleLine::class);
    }

    public function payments()
    {
        return $this->hasMany(CustomerPayment::class);
    }

    /** Total réglé, hors paiements annulés. */
    public function paid(): int
    {
        return (int) $this->payments->whereNull('voided_at')->sum('amount_xof');
    }

    public function balance(): int
    {
        return $this->cancelled_at ? 0 : $this->total_xof - $this->paid();
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
