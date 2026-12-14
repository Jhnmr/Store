<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('service_mode', 20)->nullable()->after('type')->comment('Solo servicios: quote, booking o both');
            $table->unsignedSmallInteger('duration_minutes')->nullable()->after('service_mode')->comment('Duración de una reserva');
        });

        // Horario de atención: puede haber varios tramos por día (p. ej. 8-12 y 14-17).
        Schema::create('business_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weekday')->comment('0 = domingo ... 6 = sábado');
            $table->time('opens_at');
            $table->time('closes_at');
            $table->timestamps();
            $table->index('weekday');
        });

        Schema::create('blocked_dates', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('reason', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique()->comment('Código que ve el cliente, p. ej. COT-7KQ2M9');
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('email', 150);
            $table->string('phone', 30)->nullable();
            $table->string('locale', 8);
            $table->string('country_code', 2)->nullable();
            $table->string('location', 255)->nullable()->comment('Dónde se hará el trabajo');
            $table->text('details');
            $table->date('preferred_date')->nullable();
            $table->json('photos')->nullable()->comment('Rutas en el disco privado');
            $table->string('status', 20)->default('new')->index();
            $table->decimal('quoted_amount', 12, 2)->nullable()->comment('En la moneda base');
            $table->text('quote_message')->nullable();
            $table->timestamp('quoted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('email', 150);
            $table->string('phone', 30)->nullable();
            $table->string('locale', 8);
            $table->string('location', 255)->nullable();
            $table->timestamp('starts_at')->index()->comment('UTC');
            $table->timestamp('ends_at')->comment('UTC');
            $table->decimal('price', 12, 2)->comment('Precio del servicio al reservar, en la moneda base');
            $table->string('status', 20)->default('pending')->index();
            $table->text('customer_note')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('quote_requests');
        Schema::dropIfExists('blocked_dates');
        Schema::dropIfExists('business_hours');
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['service_mode', 'duration_minutes']);
        });
    }
};
