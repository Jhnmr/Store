<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Zonas de envío de cada país (p. ej. "Managua", "Pacífico", "Resto del país").
        Schema::create('shipping_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->decimal('free_over', 12, 2)->nullable()->comment('Envío gratis desde este subtotal (moneda base)');
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Departamentos (Nicaragua) o provincias (Costa Rica). Cada uno pertenece a una zona de envío.
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shipping_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 80);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['country_id', 'name']);
        });

        // Tarifa por peso: se usa la de menor "hasta" que alcance el peso del pedido.
        Schema::create('shipping_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipping_zone_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('max_weight_grams')->nullable()->comment('Vacío = sin límite');
            $table->decimal('price', 12, 2)->comment('Moneda base');
            $table->string('delivery_time', 40)->nullable()->comment('p. ej. "1-2 días"');
            $table->timestamps();
        });

        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->index('user_id');
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['cart_id', 'product_variant_id']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('pending')->index();
            $table->string('name', 120);
            $table->string('email', 150)->index();
            $table->string('phone', 30);
            $table->string('locale', 8);
            // Moneda y tipo de cambio del cliente al momento de comprar (los montos se guardan en moneda base).
            $table->char('country_code', 2);
            $table->char('currency_code', 3);
            $table->decimal('exchange_rate', 18, 6);
            // Entrega
            $table->string('shipping_method', 40);
            $table->string('shipping_label', 150);
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->string('region_name', 80)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('address_reference', 255)->nullable();
            $table->string('tracking_number', 80)->nullable();
            // Montos en moneda base
            $table->decimal('subtotal', 12, 2);
            $table->decimal('shipping_cost', 12, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->boolean('tax_included')->default(true);
            $table->decimal('total', 12, 2);
            $table->unsignedInteger('weight_grams')->default(0);
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        // Copia de lo comprado: si el producto cambia o se borra, el pedido no cambia.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 160);
            $table->string('variant_label', 160)->nullable();
            $table->string('sku', 64)->nullable();
            $table->decimal('unit_price', 12, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 12, 2);
            $table->unsignedInteger('weight_grams')->default(0);
        });

        Schema::create('order_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->string('note', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_changes');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
        Schema::dropIfExists('shipping_rates');
        Schema::dropIfExists('regions');
        Schema::dropIfExists('shipping_zones');
    }
};
