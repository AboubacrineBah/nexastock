<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'email', 'phone', 'address'];

    public function receptions(): HasMany
    {
        return $this->hasMany(Reception::class);
    }
}
