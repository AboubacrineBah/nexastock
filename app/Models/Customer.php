<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'phone'];

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }
}
