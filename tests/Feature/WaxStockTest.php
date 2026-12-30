<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use App\Models\Reception;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class WaxStockTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private StockService $stock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->owner()->create();
        $this->actingAs($this->owner);
        $this->stock = new StockService;
    }

    private function product(string $sku = 'W1'): Product
    {
        return Product::create(['brand_id' => Brand::firstOrCreate(['name' => 'Wax'])->id, 'name' => $sku, 'sku' => $sku, 'price_bale_xof' => 200000, 'price_piece_xof' => 4500, 'price_half_piece_xof' => 2500]);
    }

    /** @return array<string, mixed> */
    private function payload(Product $a, Product $b): array
    {
        return [
            'client_uuid' => (string) Str::uuid(),
            'supplier_id' => Supplier::create(['name' => 'Abidjan'])->id,
            'received_on' => now()->toDateString(),
            'transport_xof' => 10000, 'truck_xof' => 0, 'handling_xof' => 1,
            'lines' => [
                ['product_id' => $a->id, 'bales' => 2, 'pieces_per_bale' => 50, 'bale_price_xof' => 150000],
                ['product_id' => $b->id, 'bales' => 1, 'pieces_per_bale' => 50, 'bale_price_xof' => 160000],
                ['product_id' => '', 'bales' => '', 'pieces_per_bale' => 50, 'bale_price_xof' => ''],
            ],
        ];
    }

    public function test_reception_spreads_fees_per_bale_exactly_and_only_once(): void
    {
        [$a, $b] = [$this->product('A'), $this->product('B')];
        $payload = $this->payload($a, $b);

        $this->post(route('receptions.store'), $payload)->assertSessionHasNoErrors();
        $this->post(route('receptions.store'), $payload);

        $this->assertSame(1, Reception::count());
        $this->assertSame(460000, Reception::first()->goods_total_xof);
        $this->assertSame(306667 + 163334, (int) ($a->fresh()->stock_value_xof + $b->fresh()->stock_value_xof));
        $this->assertSame(200, $a->fresh()->totalHalfPieces());
        $this->get(route('receptions.show', Reception::first()))->assertOk();
    }

    public function test_selling_detail_opens_a_bale_with_a_trace(): void
    {
        $product = $this->product();
        $this->stock->initial($this->owner, $product->id, 50, 2, 0, 300000);
        $this->stock->issue($this->owner, $product->id, 'half_piece', 1, null);

        $product = $product->fresh();
        $this->assertSame(199, $product->totalHalfPieces());
        $this->assertSame(99, $product->loose_half_pieces);
        $this->assertSame(298500, $product->stock_value_xof);
        $this->assertSame(1, $product->movements()->where('type', 'ouverture')->count());
        $this->assertSame(199, (int) $product->movements()->sum('delta_half_pieces'));
        $this->assertSame(298500, (int) $product->movements()->sum('delta_value_xof'));
    }

    public function test_an_oversell_is_blocked_and_changes_nothing(): void
    {
        $product = $this->product();
        $this->stock->initial($this->owner, $product->id, 50, 1, 0, 150000);

        foreach ([['piece', 51], ['bale', 2]] as [$packaging, $quantity]) {
            try {
                $this->stock->issue($this->owner, $product->id, $packaging, $quantity, null);
                $this->fail('La sortie aurait dû être refusée.');
            } catch (ValidationException) {
                $this->assertSame(100, $product->fresh()->totalHalfPieces());
                $this->assertSame(1, $product->movements()->count());
            }
        }
    }

    public function test_the_last_exit_leaves_no_residual_value(): void
    {
        $product = $this->product();
        $this->stock->initial($this->owner, $product->id, 50, 0, 3, 1000);

        foreach (range(1, 3) as $_) {
            $this->stock->issue($this->owner, $product->id, 'half_piece', 1, null);
        }

        $this->assertSame(0, $product->fresh()->stock_value_xof);
    }

    public function test_an_adjustment_records_the_difference(): void
    {
        $product = $this->product();
        $this->stock->initial($this->owner, $product->id, 50, 1, 0, 150000);
        $this->stock->adjust($this->owner, $product->id, 50, 0, 98);

        $movement = $product->movements()->latest('id')->first();
        $this->assertSame(-2, $movement->delta_half_pieces);
        $this->assertSame(-3000, $movement->delta_value_xof);
    }

    public function test_every_screen_renders(): void
    {
        $product = $this->product();
        $this->stock->initial($this->owner, $product->id, 50, 1, 3, 150000);
        $supplier = Supplier::create(['name' => 'Abidjan']);

        $urls = [route('dashboard'), route('marques.index'), route('articles.index'), route('articles.create'), route('articles.show', $product), route('articles.edit', $product),
            route('receptions.index'), route('receptions.create'), route('mouvements.index'), route('mouvements.create'), route('rapports'), route('rapports.stock.pdf'),
            route('fournisseurs.index'), route('fournisseurs.show', $supplier)];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }
}
