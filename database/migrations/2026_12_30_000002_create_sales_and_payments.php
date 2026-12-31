<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tenant = fn (Blueprint $t) => $t->foreignId('tenant_id')->constrained();
        $owned = function (Blueprint $t, string $column, string $on, bool $nullable = false): void {
            $t->unsignedBigInteger($column)->nullable($nullable);
            $t->foreign(['tenant_id', $column])->references(['tenant_id', 'id'])->on($on);
        };
        $payment = function (Blueprint $t) use ($owned): void {
            $t->uuid('client_uuid');
            $t->unsignedBigInteger('amount_xof');
            $t->string('method', 20);
            $t->string('reference', 100)->nullable();
            $owned($t, 'created_by', 'users');
            $owned($t, 'voided_by', 'users', true);
            $t->dateTime('voided_at')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'client_uuid']);
        };

        Schema::create('customers', function (Blueprint $t) use ($tenant) {
            $t->id();
            $tenant($t);
            $t->string('name', 150);
            $t->string('phone', 30)->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
        });

        Schema::create('sales', function (Blueprint $t) use ($tenant, $owned) {
            $t->id();
            $tenant($t);
            $owned($t, 'customer_id', 'customers', true);
            $owned($t, 'created_by', 'users');
            $owned($t, 'cancelled_by', 'users', true);
            $t->string('number', 30);
            $t->uuid('client_uuid');
            $t->unsignedBigInteger('total_xof');
            $t->dateTime('cancelled_at')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'number']);
            $t->unique(['tenant_id', 'client_uuid']);
        });

        Schema::create('sale_lines', function (Blueprint $t) use ($tenant, $owned) {
            $t->id();
            $tenant($t);
            $owned($t, 'sale_id', 'sales');
            $owned($t, 'product_id', 'products');
            $t->string('packaging', 12);
            $t->unsignedInteger('quantity');
            $t->unsignedSmallInteger('pieces_per_bale')->nullable();
            $t->unsignedInteger('half_pieces');
            $t->unsignedBigInteger('unit_price_xof');
            $t->unsignedBigInteger('line_total_xof');
            $t->unsignedBigInteger('cogs_xof');
            $t->timestamps();
        });

        Schema::create('customer_payments', function (Blueprint $t) use ($tenant, $owned, $payment) {
            $t->id();
            $tenant($t);
            $owned($t, 'sale_id', 'sales');
            $payment($t);
        });

        Schema::create('supplier_payments', function (Blueprint $t) use ($tenant, $owned, $payment) {
            $t->id();
            $tenant($t);
            $owned($t, 'reception_id', 'receptions');
            $payment($t);
        });

        Schema::table('receptions', function (Blueprint $t) {
            $t->dateTime('cancelled_at')->nullable();
            $t->unsignedBigInteger('cancelled_by')->nullable();
        });

        Schema::table('stock_movements', function (Blueprint $t) {
            $t->unsignedBigInteger('sale_id')->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Retour arrière non pris en charge : restaurez une sauvegarde.');
    }
};
