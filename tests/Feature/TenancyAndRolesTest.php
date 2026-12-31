<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TenancyAndRolesTest extends TestCase
{
    use RefreshDatabase;

    private function product(User $user, string $sku = 'WAX-1'): Product
    {
        $this->actingAs($user);
        $brand = Brand::firstOrCreate(['name' => 'Wax']);
        $product = Product::create(['brand_id' => $brand->id, 'name' => 'Wax secret', 'sku' => $sku, 'price_bale_xof' => 200000, 'price_piece_xof' => 4500, 'price_half_piece_xof' => 2500]);
        $product->forceFill(['loose_half_pieces' => 10, 'stock_value_xof' => 7777])->save();

        return $product;
    }

    private function exit(Product $product): array
    {
        return ['type' => 'sortie', 'product_id' => $product->id, 'packaging' => 'piece', 'quantity' => 1];
    }

    private function counting(Product $product): array
    {
        return ['type' => 'ajustement', 'product_id' => $product->id, 'pieces_per_bale' => 50, 'bales' => 0, 'loose_pieces' => 0];
    }

    public function test_a_tenant_never_reads_or_writes_another_tenants_product(): void
    {
        $product = $this->product(User::factory()->owner()->create());
        $intruder = User::factory()->owner()->create();

        $this->actingAs($intruder)->get(route('articles.show', $product))->assertNotFound();
        $this->get(route('articles.edit', $product))->assertNotFound();
        $this->get(route('articles.index'))->assertDontSee('Wax secret');
        $this->post(route('mouvements.store'), $this->exit($product))->assertSessionHasErrors('product_id');
        $this->assertSame(10, (int) DB::table('products')->value('loose_half_pieces'));
    }

    public function test_the_same_sku_is_allowed_in_two_tenants(): void
    {
        $this->product(User::factory()->owner()->create());
        $this->product(User::factory()->owner()->create());

        $this->assertSame(2, DB::table('products')->count());
    }

    public function test_queries_return_nothing_without_an_authenticated_user(): void
    {
        $this->product(User::factory()->owner()->create());
        Auth::forgetUser();

        $this->assertSame(0, Product::count());
    }

    public function test_the_database_rejects_a_cross_tenant_link(): void
    {
        $product = $this->product(User::factory()->owner()->create());
        $intruder = User::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('stock_movements')->insert(['tenant_id' => $intruder->tenant_id, 'product_id' => $product->id, 'user_id' => $intruder->id, 'type' => 'sortie', 'delta_half_pieces' => -1]);
    }

    public function test_costs_and_catalogue_are_reserved_to_the_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $product = $this->product($owner);
        $seller = User::factory()->create(['tenant_id' => $owner->tenant_id]);

        $this->get(route('articles.show', $product))->assertSee('Valeur au coût');

        $this->actingAs($seller)->get(route('articles.show', $product))->assertOk()->assertDontSee('Valeur au coût')->assertDontSee('7 777');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Valeur du stock');
        foreach (['articles.create', 'marques.index', 'receptions.index', 'receptions.create', 'rapports', 'rapports.stock.pdf', 'fournisseurs.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
    }

    public function test_each_role_only_records_its_own_movement_types(): void
    {
        $owner = User::factory()->owner()->create();
        $product = $this->product($owner);
        $manager = User::factory()->stockManager()->create(['tenant_id' => $owner->tenant_id]);
        $seller = User::factory()->create(['tenant_id' => $owner->tenant_id]);

        $this->actingAs($seller)->post(route('mouvements.store'), $this->counting($product))->assertForbidden();
        $this->post(route('mouvements.store'), ['type' => 'initial'])->assertForbidden();
        $this->actingAs($manager)->post(route('mouvements.store'), $this->exit($product))->assertForbidden();
        $this->post(route('mouvements.store'), $this->counting($product))->assertSessionHasNoErrors();

        $this->assertSame(0, (int) DB::table('products')->value('loose_half_pieces'));
    }

    public function test_a_disabled_account_is_logged_out(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $_) {
            $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'faux']);
        }

        $this->post(route('login.attempt'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_the_seeder_is_idempotent_and_creates_three_roles(): void
    {
        config(['nexastock.seed_password' => 'mot-de-passe-de-test']);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, User::count());
        $this->assertSame(5, DB::table('brands')->count());
    }
}
