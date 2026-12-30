<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class BaleStock extends Model
{
    use BelongsToTenant;

    protected $fillable = ['product_id', 'pieces_per_bale', 'sealed_bales'];
}
