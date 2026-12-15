<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sucursales o puntos de atención: dirección, fotos, mapa y WhatsApp de cada una.
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('address', 255);
            $table->string('city', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('map_url', 500)->nullable();
            $table->json('hours')->nullable();   // texto por idioma, p. ej. "Lunes a viernes 8:00-17:00"
            $table->json('notes')->nullable();   // texto por idioma
            $table->json('photos')->nullable();  // rutas en el disco público
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
