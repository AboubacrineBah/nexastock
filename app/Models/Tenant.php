<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    protected $fillable = ['name', 'slug', 'phone', 'address', 'city', 'currency', 'status', 'trial_ends_at', 'subscription_ends_at'];

    protected $casts = ['trial_ends_at' => 'datetime', 'subscription_ends_at' => 'datetime'];
}
