<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use BelongsToTenant;

    protected $fillable = ['product_id', 'user_id', 'reception_id', 'sale_id', 'type', 'pieces_per_bale', 'delta_sealed_bales', 'delta_loose_half_pieces', 'delta_half_pieces', 'delta_value_xof', 'notes'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return match ($this->type) {
            'initial' => 'Stock initial',
            'reception' => 'Réception',
            'sortie' => 'Sortie',
            'vente' => 'Vente',
            'annulation' => 'Annulation',
            'ouverture' => 'Ouverture de balle',
            default => 'Ajustement',
        };
    }
}
