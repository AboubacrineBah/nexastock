<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SaleLine extends Model
{
    use BelongsToTenant;

    protected $fillable = ['product_id', 'packaging', 'quantity', 'pieces_per_bale', 'half_pieces', 'unit_price_xof', 'line_total_xof', 'cogs_xof'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function label(): string
    {
        return match ($this->packaging) {
            'bale' => "balle(s) de {$this->pieces_per_bale}",
            'piece' => 'pièce(s)',
            default => 'demi-pièce(s)',
        };
    }
}
