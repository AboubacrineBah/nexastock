<?php

namespace Tests\Feature;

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

        return Product::create(['name' => 'Wax secret', 'sku' => $sku, 'quantity' => 5, 'minimum_stock' => 1, 'unit_cost' => 7777, 'unit_price' => 9000, 'unit' => 'pièce']);
    }

    private function movement(Product $product, string $type, int $quantity): array
    {
        return ['product_id' => $product->id, 'type' => $type, 'quantity' => $quantity, 'occurred_at' => now()->toDateTimeString()];
    }

    public function test_a_tenant_never_reads_or_writes_another_tenants_product(): void
    {
        $product = $this->product(User::factory()->owner()->create());
        $intruder = User::factory()->owner()->create();

        $this->actingAs($intruder)->get(route('articles.show', $product))->assertNotFound();
        $this->get(route('articles.edit', $product))->assertNotFound();
        $this->get(route('articles.index'))->assertDontSee('Wax secret');
        $this->post(route('mouvements.store'), $this->movement($product, 'sortie', 1))->assertSessionHasErrors('product_id');
        $this->assertSame(5, (int) DB::table('products')->value('quantity'));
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

        DB::table('stock_movements')->insert(['tenant_id' => $intruder->tenant_id, 'product_id' => $product->id, 'user_id' => $intruder->id, 'type' => 'entrée', 'quantity' => 1, 'occurred_at' => now()]);
    }

    public function test_costs_and_catalogue_are_reserved_to_the_owner(): void
    {
        $owner = User::factory()->owner()->create();
        $product = $this->product($owner);
        $seller = User::factory()->create(['tenant_id' => $owner->tenant_id]);

        $this->get(route('articles.show', $product))->assertSee('Coût d’achat');

        $this->actingAs($seller)->get(route('articles.show', $product))->assertOk()->assertDontSee('Coût d’achat')->assertDontSee('7 777');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Valeur du stock');
        $this->get(route('articles.create'))->assertForbidden();
        $this->get(route('articles.edit', $product))->assertForbidden();
        $this->get(route('rapports'))->assertForbidden();
        $this->get(route('rapports.stock.pdf'))->assertForbidden();
        $this->get(route('fournisseurs.index'))->assertForbidden();
    }

    public function test_each_role_only_records_its_own_movement_types(): void
    {
        $owner = User::factory()->owner()->create();
        $product = $this->product($owner);
        $manager = User::factory()->stockManager()->create(['tenant_id' => $owner->tenant_id]);
        $seller = User::factory()->create(['tenant_id' => $owner->tenant_id]);

        $this->actingAs($seller)->post(route('mouvements.store'), $this->movement($product, 'entrée', 1))->assertForbidden();
        $this->post(route('mouvements.store'), $this->movement($product, 'ajustement', 1))->assertForbidden();
        $this->actingAs($manager)->post(route('mouvements.store'), $this->movement($product, 'sortie', 1))->assertForbidden();
        $this->post(route('mouvements.store'), $this->movement($product, 'ajustement', 0))->assertSessionHasNoErrors();

        $this->assertSame(0, (int) DB::table('products')->value('quantity'));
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
        $this->assertSame(5, DB::table('categories')->count());
    }
}
