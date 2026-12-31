<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Reception;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SalesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->owner()->create();
        $this->actingAs($this->owner);
        $this->product = Product::create(['brand_id' => Brand::create(['name' => 'Wax'])->id, 'name' => 'Wax bleu', 'sku' => 'W1', 'price_bale_xof' => 200000, 'price_piece_xof' => 4500, 'price_half_piece_xof' => 2500]);
    }

    private function stockUp(): void
    {
        (new StockService)->initial($this->owner, $this->product->id, 50, 2, 0, 300000);
    }

    /** @return array<string, mixed> */
    private function sale(array $override = [], string $packaging = 'piece', int $quantity = 2): array
    {
        return $override + [
            'client_uuid' => (string) Str::uuid(), 'method' => 'wave', 'pay_full' => 0, 'amount' => 4000, 'customer_name' => 'Awa', 'customer_phone' => '0700000000',
            'lines' => [['product_id' => $this->product->id, 'packaging' => $packaging, 'quantity' => $quantity]],
        ];
    }

    public function test_a_deposit_sale_uses_catalogue_prices_and_is_recorded_once(): void
    {
        $this->stockUp();
        $payload = $this->sale();

        $this->post(route('ventes.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('ventes.store'), $payload);

        $this->assertSame(1, Sale::count());
        $sale = Sale::with(['payments', 'lines'])->first();
        $this->assertSame([9000, 4000, 5000], [$sale->total_xof, $sale->paid(), $sale->balance()]);
        $this->assertSame(6000, $sale->lines->first()->cogs_xof);
        $this->assertSame(196, $this->product->fresh()->totalHalfPieces());
    }

    public function test_invalid_sales_change_nothing(): void
    {
        $this->stockUp();

        $this->post(route('ventes.store'), $this->sale(['customer_name' => null]))->assertSessionHasErrors('customer_name');
        $this->post(route('ventes.store'), $this->sale(['amount' => 9001]))->assertSessionHasErrors('amount');
        $this->post(route('ventes.store'), $this->sale([], 'bale', 3))->assertSessionHasErrors('quantity');

        $this->assertSame(0, Sale::count());
        $this->assertSame(200, $this->product->fresh()->totalHalfPieces());
    }

    public function test_payments_are_capped_and_cancellation_restores_stock(): void
    {
        $this->stockUp();
        $this->post(route('ventes.store'), $this->sale(['amount' => 0], 'bale', 1));
        $sale = Sale::first();
        $payment = ['client_uuid' => (string) Str::uuid(), 'amount_xof' => 50000, 'method' => 'cash'];

        $this->post(route('ventes.paiements', $sale), ['amount_xof' => 200001] + $payment)->assertSessionHasErrors('amount_xof');
        $this->post(route('ventes.paiements', $sale), $payment);
        $this->post(route('ventes.paiements', $sale), $payment);
        $this->assertSame(150000, $sale->fresh()->balance());

        $this->post(route('ventes.annuler', $sale))->assertSessionHasErrors('sale');
        $this->post(route('paiements.annuler', ['client', $sale->payments()->first()->id]));
        $this->post(route('ventes.annuler', $sale))->assertSessionHasNoErrors();
        $this->post(route('ventes.annuler', $sale))->assertSessionHasErrors('sale');

        $this->assertSame(200, $this->product->fresh()->totalHalfPieces());
        $this->assertSame(300000, $this->product->fresh()->stock_value_xof);
        $this->assertSame(0, $sale->fresh()->balance());
    }

    public function test_supplier_debt_and_reception_cancellation(): void
    {
        $this->post(route('receptions.store'), [
            'client_uuid' => (string) Str::uuid(), 'supplier_id' => Supplier::create(['name' => 'Abidjan'])->id, 'received_on' => now()->toDateString(),
            'transport_xof' => 5000, 'truck_xof' => 0, 'handling_xof' => 0,
            'lines' => [['product_id' => $this->product->id, 'bales' => 1, 'pieces_per_bale' => 50, 'bale_price_xof' => 150000]],
        ]);
        $reception = Reception::first();

        $this->post(route('receptions.paiements', $reception), ['client_uuid' => (string) Str::uuid(), 'amount_xof' => 100000, 'method' => 'mtn_momo']);
        $this->assertSame(50000, $reception->fresh()->balance());
        $this->post(route('receptions.annuler', $reception))->assertSessionHasErrors('reception');

        $this->post(route('paiements.annuler', ['fournisseur', $reception->payments()->first()->id]));
        $this->post(route('receptions.annuler', $reception))->assertSessionHasNoErrors();

        $this->assertSame(0, $this->product->fresh()->totalHalfPieces());
        $this->assertSame(0, $this->product->fresh()->stock_value_xof);
        $this->assertSame(0, $reception->fresh()->balance());
    }

    public function test_a_reception_cannot_be_cancelled_once_its_stock_moved(): void
    {
        $this->post(route('receptions.store'), [
            'client_uuid' => (string) Str::uuid(), 'supplier_id' => Supplier::create(['name' => 'Abidjan'])->id, 'received_on' => now()->toDateString(),
            'transport_xof' => 0, 'truck_xof' => 0, 'handling_xof' => 0,
            'lines' => [['product_id' => $this->product->id, 'bales' => 1, 'pieces_per_bale' => 50, 'bale_price_xof' => 150000]],
        ]);
        $this->post(route('ventes.store'), $this->sale(['pay_full' => 1]));

        $this->post(route('receptions.annuler', Reception::first()))->assertSessionHasErrors('reception');
    }

    public function test_documents_are_generated_and_screens_render(): void
    {
        $this->stockUp();
        $this->post(route('ventes.store'), $this->sale());
        $sale = Sale::first();

        foreach ([route('ventes.ticket', $sale), route('ventes.bl', $sale), route('ventes.bl', [$sale, 'format' => 'a4'])] as $url) {
            $this->get($url)->assertOk()->assertHeader('content-type', 'application/pdf');
        }
        foreach ([route('ventes.index'), route('ventes.create'), route('ventes.show', $sale), route('clientes.index'), route('clientes.show', $sale->customer_id)] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get(route('ventes.show', $sale))->assertSee('https://wa.me/2250700000000', false);
    }

    public function test_sales_are_isolated_and_cancellations_are_owner_only(): void
    {
        $this->stockUp();
        $this->post(route('ventes.store'), $this->sale());
        $sale = Sale::first();

        $seller = User::factory()->create(['tenant_id' => $this->owner->tenant_id]);
        $this->actingAs($seller)->get(route('ventes.show', $sale))->assertOk()->assertDontSee('Annuler la vente');
        $this->post(route('ventes.annuler', $sale))->assertForbidden();
        $this->actingAs(User::factory()->stockManager()->create(['tenant_id' => $this->owner->tenant_id]))->get(route('ventes.index'))->assertForbidden();

        $this->actingAs(User::factory()->owner()->create());
        foreach (['ventes.show', 'ventes.ticket', 'ventes.bl'] as $route) {
            $this->get(route($route, $sale))->assertNotFound();
        }
        $this->post(route('ventes.annuler', $sale))->assertNotFound();
    }
}
