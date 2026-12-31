<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Reception;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Seul point d’écriture du stock. Unité pivot : la demi-pièce. */
class StockService
{
    /**
     * @param  array{supplier_id:int, client_uuid:string, received_on:string, transport_xof:int, truck_xof:int, handling_xof:int}  $header
     * @param  list<array{product_id:int, bales:int, pieces_per_bale:int, bale_price_xof:int}>  $lines
     */
    public function receive(User $user, array $header, array $lines): Reception
    {
        return DB::transaction(function () use ($user, $header, $lines): Reception {
            // Sérialise la numérotation et les doubles envois d’une même boutique.
            Tenant::whereKey($user->tenant_id)->lockForUpdate()->firstOrFail();

            if ($existing = Reception::where('client_uuid', $header['client_uuid'])->first()) {
                return $existing;
            }

            $goods = array_sum(array_map(fn (array $l): int => $l['bales'] * $l['bale_price_xof'], $lines));
            $fees = $header['transport_xof'] + $header['truck_xof'] + $header['handling_xof'];
            $reception = Reception::create($header + [
                'created_by' => $user->id,
                'number' => sprintf('REC-%s-%04d', now()->year, Reception::count() + 1),
                'goods_total_xof' => $goods,
            ]);

            $shares = $this->allocate($fees, array_column($lines, 'bales'));

            // Verrous pris dans l’ordre des identifiants pour éviter les interblocages.
            $products = Product::whereIn('id', array_column($lines, 'product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($lines as $i => $line) {
                $reception->lines()->create($line + ['allocated_fees_xof' => $shares[$i]]);
                $this->add($products[$line['product_id']], $user, 'reception', $line['pieces_per_bale'], $line['bales'], 0,
                    $line['bales'] * $line['bale_price_xof'] + $shares[$i], null, $reception->id);
            }

            return $reception;
        }, 3);
    }

    /**
     * Répartition au plus fort reste : la somme des parts est toujours exacte.
     *
     * @param  list<int>  $weights
     * @return list<int>
     */
    public function allocate(int $amount, array $weights): array
    {
        $total = array_sum($weights);
        $shares = array_map(fn (int $w): int => intdiv($amount * $w, $total), $weights);
        $remainders = array_map(fn (int $w): int => ($amount * $w) % $total, $weights);
        arsort($remainders);

        foreach (array_slice(array_keys($remainders), 0, $amount - array_sum($shares)) as $i) {
            $shares[$i]++;
        }

        return $shares;
    }

    public function initial(User $user, int $productId, int $ppb, int $bales, int $looseHalf, int $value): void
    {
        DB::transaction(function () use ($user, $productId, $ppb, $bales, $looseHalf, $value): void {
            $product = $this->lock($productId);

            if ($product->movements()->exists()) {
                throw ValidationException::withMessages(['product_id' => 'Le stock initial se saisit avant tout mouvement. Utilisez un ajustement.']);
            }

            $this->add($product, $user, 'initial', $ppb, $bales, $looseHalf, $value);
        }, 3);
    }

    /**
     * Sortie par balle, pièce ou demi-pièce ; ouvre des balles si le détail manque.
     *
     * @return array{half_pieces:int, cogs_xof:int, pieces_per_bale:?int}
     */
    public function issue(User $user, int $productId, string $packaging, int $quantity, ?int $ppb, ?string $notes = null, ?int $saleId = null): array
    {
        return DB::transaction(function () use ($user, $productId, $packaging, $quantity, $ppb, $notes, $saleId): array {
            $product = $this->lock($productId);
            $stocks = $product->baleStocks()->where('sealed_bales', '>', 0)->orderBy('pieces_per_bale')->get();

            if ($packaging === 'bale') {
                // La taille est obligatoire s’il existe plusieurs tailles de balles.
                $ppb ??= $stocks->count() === 1 ? $stocks->first()->pieces_per_bale : null;
                $stock = $stocks->firstWhere('pieces_per_bale', $ppb);

                if (! $stock || $stock->sealed_bales < $quantity) {
                    throw ValidationException::withMessages(['quantity' => 'Balles fermées insuffisantes (précisez la taille s’il en existe plusieurs).']);
                }

                $half = $quantity * $ppb * 2;
                $cost = $this->remove($product, $user, $half, $ppb, $quantity, 0, $notes, $saleId);

                return ['half_pieces' => $half, 'cogs_xof' => $cost, 'pieces_per_bale' => $ppb];
            }

            $half = $packaging === 'piece' ? $quantity * 2 : $quantity;

            if ($half > $product->totalHalfPieces()) {
                throw ValidationException::withMessages(['quantity' => 'Stock insuffisant pour cette sortie.']);
            }

            foreach ($stocks as $stock) {
                while ($product->loose_half_pieces < $half && $stock->sealed_bales > 0) {
                    $this->add($product, $user, 'ouverture', $stock->pieces_per_bale, -1, $stock->pieces_per_bale * 2, 0);
                    $stock->refresh();
                }
            }

            $cost = $this->remove($product, $user, $half, 0, 0, $half, $notes, $saleId);

            return ['half_pieces' => $half, 'cogs_xof' => $cost, 'pieces_per_bale' => null];
        }, 3);
    }

    /** Recale le stock sur le comptage et enregistre l’écart. */
    public function adjust(User $user, int $productId, int $ppb, int $countedBales, int $countedLooseHalf, ?string $notes = null): void
    {
        DB::transaction(function () use ($user, $productId, $ppb, $countedBales, $countedLooseHalf, $notes): void {
            $product = $this->lock($productId);
            $dBales = $countedBales - (int) $product->baleStocks()->where('pieces_per_bale', $ppb)->value('sealed_bales');
            $dLoose = $countedLooseHalf - $product->loose_half_pieces;
            $delta = $dLoose + $dBales * $ppb * 2;
            $total = $product->totalHalfPieces();
            // Perte ou gain valorisé au coût moyen actuel.
            $value = $delta < 0 ? -$this->costOf($product, -$delta) : ($total > 0 ? $this->share($product->stock_value_xof, $delta, $total) : 0);

            $this->add($product, $user, 'ajustement', $ppb, $dBales, $dLoose, $value, $notes);
        }, 3);
    }

    /** Remet en stock une ligne de vente annulée, à son coût d’origine. */
    public function restore(User $user, int $productId, int $ppb, int $bales, int $looseHalf, int $value, int $saleId): void
    {
        $this->add($this->lock($productId), $user, 'annulation', $ppb, $bales, $looseHalf, $value, null, null, $saleId);
    }

    /** Annulation possible seulement si rien n’a bougé sur ses articles depuis. */
    public function cancelReception(User $user, int $receptionId): void
    {
        DB::transaction(function () use ($user, $receptionId): void {
            Tenant::whereKey($user->tenant_id)->lockForUpdate()->firstOrFail();
            $reception = Reception::with('payments')->findOrFail($receptionId);
            $fail = fn (string $message) => throw ValidationException::withMessages(['reception' => $message]);

            if ($reception->cancelled_at) {
                $fail('Cette réception est déjà annulée.');
            }
            if ($reception->paid() > 0) {
                $fail('Annulez d’abord les règlements fournisseur.');
            }

            $movements = StockMovement::where('reception_id', $reception->id)->orderBy('product_id')->get();
            $products = [];

            foreach ($movements->pluck('product_id')->unique() as $id) {
                $products[$id] = $this->lock($id);
                $last = $movements->where('product_id', $id)->max('id');

                if ($products[$id]->movements()->where('id', '>', $last)->exists()) {
                    $fail("Le stock de « {$products[$id]->name} » a bougé depuis : utilisez un ajustement.");
                }
            }

            foreach ($movements as $m) {
                $this->add($products[$m->product_id], $user, 'annulation', $m->pieces_per_bale, -$m->delta_sealed_bales, 0, -$m->delta_value_xof, null, $reception->id);
            }

            $reception->update(['cancelled_at' => now(), 'cancelled_by' => $user->id]);
        }, 3);
    }

    public function costOf(Product $product, int $half): int
    {
        return $this->share($product->stock_value_xof, $half, $product->totalHalfPieces());
    }

    private function share(int $value, int $part, int $total): int
    {
        return intdiv(2 * $value * $part + $total, 2 * $total);
    }

    private function lock(int $productId): Product
    {
        return Product::lockForUpdate()->findOrFail($productId);
    }

    private function remove(Product $product, User $user, int $half, int $ppb, int $bales, int $loose, ?string $notes, ?int $saleId): int
    {
        $cost = $this->costOf($product, $half);
        $this->add($product, $user, $saleId ? 'vente' : 'sortie', $ppb, -$bales, -$loose, -$cost, $notes, null, $saleId);

        return $cost;
    }

    private function add(Product $product, User $user, string $type, int $ppb, int $dBales, int $dLoose, int $dValue, ?string $notes = null, ?int $receptionId = null, ?int $saleId = null): void
    {
        if ($dBales !== 0) {
            $stock = $product->baleStocks()->firstOrNew(['pieces_per_bale' => $ppb]);
            $stock->sealed_bales = (int) $stock->sealed_bales + $dBales;
            $stock->save();
        }

        $product->forceFill([
            'loose_half_pieces' => $product->loose_half_pieces + $dLoose,
            'stock_value_xof' => $product->stock_value_xof + $dValue,
        ])->save();
        $product->unsetRelation('baleStocks');

        $product->movements()->create([
            'user_id' => $user->id,
            'reception_id' => $receptionId,
            'sale_id' => $saleId,
            'type' => $type,
            'pieces_per_bale' => $ppb,
            'delta_sealed_bales' => $dBales,
            'delta_loose_half_pieces' => $dLoose,
            'delta_half_pieces' => $dLoose + $dBales * $ppb * 2,
            'delta_value_xof' => $dValue,
            'notes' => $notes,
        ]);
    }
}
