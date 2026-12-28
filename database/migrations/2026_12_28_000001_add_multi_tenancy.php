<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['categories', 'suppliers', 'products', 'stock_movements'];

    public function up(): void
    {
        foreach (['users', ...self::TABLES] as $name) {
            if (DB::table($name)->exists()) {
                throw new RuntimeException("Table {$name} non vide : sur une base jetable, lancez migrate:fresh --seed.");
            }
        }

        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 80)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('city', 80)->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->enum('status', ['trial', 'active', 'suspended'])->default('trial');
            $table->dateTime('trial_ends_at')->nullable();
            $table->dateTime('subscription_ends_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->constrained();
            $table->enum('role', ['owner', 'stock_manager', 'seller'])->default('seller');
            $table->boolean('is_active')->default(true);
            $table->unique(['tenant_id', 'id']);
        });

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('tenant_id')->constrained();
                $table->unique(['tenant_id', 'id']);
            });
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->unique(['tenant_id', 'name']);
        });

        // FK composites : la base refuse tout lien entre deux boutiques.
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique(['sku']);
            $table->unique(['tenant_id', 'sku']);
            $table->foreign(['tenant_id', 'category_id'])->references(['tenant_id', 'id'])->on('categories');
            $table->foreign(['tenant_id', 'supplier_id'])->references(['tenant_id', 'id'])->on('suppliers');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreign(['tenant_id', 'product_id'])->references(['tenant_id', 'id'])->on('products');
            $table->foreign(['tenant_id', 'user_id'])->references(['tenant_id', 'id'])->on('users');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Retour arrière non pris en charge : restaurez une sauvegarde.');
    }
};
