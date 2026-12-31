<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reception extends Model
{
    use BelongsToTenant;

    protected $fillable = ['supplier_id', 'created_by', 'number', 'client_uuid', 'received_on', 'transport_xof', 'truck_xof', 'handling_xof', 'goods_total_xof', 'cancelled_at', 'cancelled_by'];

    protected $casts = ['received_on' => 'date', 'cancelled_at' => 'datetime'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ReceptionLine::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class);
    }

    public function paid(): int
    {
        return (int) $this->payments->whereNull('voided_at')->sum('amount_xof');
    }

    public function balance(): int
    {
        return $this->cancelled_at ? 0 : $this->goods_total_xof - $this->paid();
    }

    public function fees(): int
    {
        return $this->transport_xof + $this->truck_xof + $this->handling_xof;
    }
}
