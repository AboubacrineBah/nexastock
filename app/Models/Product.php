<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use BelongsToTenant;

    protected $fillable = ['brand_id', 'name', 'sku', 'min_pieces', 'price_bale_xof', 'price_piece_xof', 'price_half_piece_xof'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function baleStocks(): HasMany
    {
        return $this->hasMany(BaleStock::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function totalHalfPieces(): int
    {
        return $this->loose_half_pieces + $this->baleStocks->sum(fn (BaleStock $b): int => $b->sealed_bales * $b->pieces_per_bale * 2);
    }

    public function isLowStock(): bool
    {
        return $this->totalHalfPieces() <= $this->min_pieces * 2;
    }

    public function stockLabel(): string
    {
        $parts = $this->baleStocks->where('sealed_bales', '>', 0)
            ->map(fn (BaleStock $b): string => "{$b->sealed_bales} balle(s) de {$b->pieces_per_bale}")->values()->all();
        $parts[] = number_format($this->loose_half_pieces / 2, $this->loose_half_pieces % 2, ',', ' ').' pièce(s) au détail';

        return implode(' + ', $parts);
    }
}
