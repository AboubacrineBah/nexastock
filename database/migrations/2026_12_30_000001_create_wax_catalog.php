<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Remplace le catalogue générique : marques, balles, réceptions et historique. */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->isProduction() && DB::table('products')->exists()) {
            throw new RuntimeException('Des articles existent en production : une reprise de données est nécessaire.');
        }

        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');

        $tenant = fn (Blueprint $t) => $t->foreignId('tenant_id')->constrained();
        $owned = function (Blueprint $t, string $column, string $on): void {
            $t->unsignedBigInteger($column);
            $t->foreign(['tenant_id', $column])->references(['tenant_id', 'id'])->on($on);
        };

        Schema::create('brands', function (Blueprint $t) use ($tenant) {
            $t->id();
            $tenant($t);
            $t->string('name', 100);
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'name']);
        });

        Schema::create('products', function (Blueprint $t) use ($tenant, $owned) {
            $t->id();
            $tenant($t);
            $owned($t, 'brand_id', 'brands');
            $t->string('name', 150);
            $t->string('sku', 60);
            $t->unsignedInteger('loose_half_pieces')->default(0);
            $t->unsignedBigInteger('stock_value_xof')->default(0);
            $t->unsignedInteger('min_pieces')->default(0);
            $t->unsignedBigInteger('price_bale_xof');
            $t->unsignedBigInteger('price_piece_xof');
            $t->unsignedBigInteger('price_half_piece_xof');
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'sku']);
        });

        Schema::create('bale_stocks', function (Blueprint $t) use ($tenant, $owned) {
            $t->id();
            $tenant($t);
            $owned($t, 'product_id', 'products');
            $t->unsignedSmallInteger('pieces_per_bale');
            $t->unsignedInteger('sealed_bales')->default(0);
            $t->timestamps();
            $t->unique(['tenant_id', 'product_id', 'pieces_per_bale']);
        });

        Schema::create('receptions', function (Blueprint $t) use ($tenant, $owned) {
            $t->id();
            $tenant($t);
            $owned($t, 'supplier_id', 'suppliers');
            $owned($t, 'created_by', 'users');
            $t->string('number', 30);
            $t->uuid('client_uuid');
            $t->date('received_on');
            $t->unsignedBigInteger('transport_xof')->default(0);
            $t->unsignedBigInteger('truck_xof')->default(0);
            $t->unsignedBigInteger('handling_xof')->default(0);
            $t->unsignedBigInteger('goods_total_xof'); // dette fournisseur, hors frais
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'number']);
            $t->unique(['tenant_id', 'client_uuid']);
        });

        Schema::create('reception_lines', function (Blueprint $t) use ($tenant, $owned) {
            $t->id();
            $tenant($t);
            $owned($t, 'reception_id', 'receptions');
            $owned($t, 'product_id', 'products');
            $t->unsignedInteger('bales');
            $t->unsignedSmallInteger('pieces_per_bale');
            $t->unsignedBigInteger('bale_price_xof');
            $t->unsignedBigInteger('allocated_fees_xof');
            $t->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $t) use ($tenant, $owned) {
            $t->id();
            $tenant($t);
            $owned($t, 'product_id', 'products');
            $owned($t, 'user_id', 'users');
            $t->unsignedBigInteger('reception_id')->nullable();
            $t->foreign(['tenant_id', 'reception_id'])->references(['tenant_id', 'id'])->on('receptions');
            $t->string('type', 20);
            $t->unsignedSmallInteger('pieces_per_bale')->default(0);
            $t->integer('delta_sealed_bales')->default(0);
            $t->integer('delta_loose_half_pieces')->default(0);
            $t->integer('delta_half_pieces');
            $t->bigInteger('delta_value_xof')->default(0);
            $t->string('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Retour arrière non pris en charge : restaurez une sauvegarde.');
    }
};
