<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reception extends Model
{
    use BelongsToTenant;

    protected $fillable = ['supplier_id', 'created_by', 'number', 'client_uuid', 'received_on', 'transport_xof', 'truck_xof', 'handling_xof', 'goods_total_xof'];

    protected $casts = ['received_on' => 'date'];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ReceptionLine::class);
    }

    public function fees(): int
    {
        return $this->transport_xof + $this->truck_xof + $this->handling_xof;
    }
}
