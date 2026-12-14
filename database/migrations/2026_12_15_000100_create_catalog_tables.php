<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->json('name')->comment('Por idioma: {"es": "...", "en": "..."}');
            $table->string('slug', 120)->unique();
            $table->json('description')->nullable();
            $table->string('image')->nullable();
            $table->boolean('active')->default(true)->index();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('physical')->index()->comment('physical o service');
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->json('name');
            $table->string('slug', 160)->unique();
            $table->json('short_description')->nullable();
            $table->json('description')->nullable();
            $table->decimal('price', 12, 2)->comment('Precio en la moneda base');
            $table->decimal('compare_at_price', 12, 2)->nullable()->comment('Precio anterior, para mostrar descuento');
            $table->string('brand', 80)->nullable();
            $table->unsignedInteger('weight_grams')->nullable()->comment('Para calcular el envío');
            $table->boolean('track_inventory')->default(true);
            $table->boolean('active')->default(true)->index();
            $table->boolean('featured')->default(false)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('product_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->json('name')->comment('p. ej. {"es": "Talla", "en": "Size"}');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('product_option_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_option_id')->constrained()->cascadeOnDelete();
            $table->json('value')->comment('p. ej. {"es": "Negro", "en": "Black"}');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Todo producto tiene al menos una variante; el stock siempre vive en la variante.
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku', 64)->nullable()->unique();
            $table->decimal('price', 12, 2)->nullable()->comment('Si está vacío se usa el precio del producto');
            $table->integer('stock')->default(0);
            $table->string('option_key', 191)->default('')->comment('Ids de valores ordenados, p. ej. "3-7"; vacío = variante única');
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'option_key']);
        });

        Schema::create('product_option_value_variant', function (Blueprint $table) {
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_option_value_id')->constrained()->cascadeOnDelete();
            $table->primary(['product_variant_id', 'product_option_value_id']);
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity')->comment('Positivo entra, negativo sale');
            $table->integer('stock_after');
            $table->string('reason', 30)->index()->comment('initial, purchase, adjustment, sale, return, damage');
            $table->string('note')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('product_option_value_variant');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('product_option_values');
        Schema::dropIfExists('product_options');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
