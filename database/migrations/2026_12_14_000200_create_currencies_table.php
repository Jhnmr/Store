<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->char('code', 3)->unique()->comment('ISO 4217, p. ej. NIO, CRC, USD');
            $table->string('name', 60);
            $table->string('symbol', 8);
            $table->unsignedTinyInteger('decimals')->default(2);
            $table->decimal('rate', 18, 6)->default(1)
                ->comment('Unidades de esta moneda por 1 unidad de la moneda base');
            $table->boolean('auto_update')->default(true)
                ->comment('true = el tipo de cambio se actualiza solo; false = lo fija el administrador');
            $table->string('rate_source', 40)->nullable()->comment('manual o el proveedor automático');
            $table->timestamp('rate_updated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('currencies');
    }
};
