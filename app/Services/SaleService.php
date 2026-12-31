<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Reception;
use App\Models\Sale;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Ventes, annulations et règlements. Les prix viennent toujours du catalogue. */
class SaleService
{
    public function __construct(private StockService $stock) {}

    /**
     * @param  array{client_uuid:string, customer_id:?int, customer_name:?string, customer_phone:?string, pay_full:bool, amount:int, method:string, reference:?string}  $data
     * @param  list<array{product_id:int, packaging:string, quantity:int, pieces_per_bale:?int}>  $lines
     */
    public function sell(User $user, array $data, array $lines): Sale
    {
        return DB::transaction(function () use ($user, $data, $lines): Sale {
            Tenant::whereKey($user->tenant_id)->lockForUpdate()->firstOrFail();

            if ($existing = Sale::where('client_uuid', $data['client_uuid'])->first()) {
                return $existing;
            }

            $products = Product::whereIn('id', array_column($lines, 'product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $price = fn (array $l): int => $products[$l['product_id']]->{'price_'.$l['packaging'].'_xof'};
            $total = array_sum(array_map(fn (array $l): int => $l['quantity'] * $price($l), $lines));
            $paid = $data['pay_full'] ? $total : $data['amount'];

            if ($paid > $total) {
                throw ValidationException::withMessages(['amount' => 'Le montant reçu dépasse le total de la vente.']);
            }

            $customerId = $data['customer_id'];
            if (! $customerId && $data['customer_name']) {
                $customerId = Customer::create(['name' => $data['customer_name'], 'phone' => $data['customer_phone']])->id;
            }
            if ($paid < $total && ! $customerId) {
                throw ValidationException::withMessages(['customer_name' => 'Un acompte ou un crédit exige une cliente identifiée.']);
            }

            $sale = Sale::create([
                'customer_id' => $customerId,
                'created_by' => $user->id,
                'client_uuid' => $data['client_uuid'],
                'number' => sprintf('VTE-%s-%05d', now()->year, Sale::count() + 1),
                'total_xof' => $total,
            ]);

            foreach ($lines as $line) {
                $out = $this->stock->issue($user, $line['product_id'], $line['packaging'], $line['quantity'], $line['pieces_per_bale'], $sale->number, $sale->id);
                $sale->lines()->create(array_merge($line, $out, [
                    'unit_price_xof' => $price($line),
                    'line_total_xof' => $line['quantity'] * $price($line),
                ]));
            }

            if ($paid > 0) {
                $sale->payments()->create([
                    'client_uuid' => $data['client_uuid'], 'amount_xof' => $paid, 'method' => $data['method'],
                    'reference' => $data['reference'], 'created_by' => $user->id,
                ]);
            }

            return $sale;
        }, 3);
    }

    /** @param array{client_uuid:string, amount_xof:int, method:string, reference:?string} $data */
    public function pay(User $user, Sale|Reception $document, array $data): void
    {
        DB::transaction(function () use ($user, $document, $data): void {
            Tenant::whereKey($user->tenant_id)->lockForUpdate()->firstOrFail();
            $document = $document->newQuery()->with('payments')->findOrFail($document->id);

            if ($document->payments->contains('client_uuid', $data['client_uuid'])) {
                return;
            }
            if ($data['amount_xof'] > $document->balance()) {
                throw ValidationException::withMessages(['amount_xof' => 'Le montant dépasse le reste à payer.']);
            }

            $document->payments()->create($data + ['created_by' => $user->id]);
        }, 3);
    }

    public function cancel(User $user, Sale $sale): void
    {
        DB::transaction(function () use ($user, $sale): void {
            Tenant::whereKey($user->tenant_id)->lockForUpdate()->firstOrFail();
            $sale = Sale::with(['lines', 'payments'])->findOrFail($sale->id);

            if ($sale->cancelled_at || $sale->paid() > 0) {
                throw ValidationException::withMessages(['sale' => $sale->cancelled_at ? 'Vente déjà annulée.' : 'Annulez d’abord les paiements reçus.']);
            }

            foreach ($sale->lines->sortBy('product_id') as $line) {
                $isBale = $line->packaging === 'bale';
                $this->stock->restore($user, $line->product_id, $isBale ? $line->pieces_per_bale : 0, $isBale ? $line->quantity : 0, $isBale ? 0 : $line->half_pieces, $line->cogs_xof, $sale->id);
            }

            $sale->update(['cancelled_at' => now(), 'cancelled_by' => $user->id]);
        }, 3);
    }
}
