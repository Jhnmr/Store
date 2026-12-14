<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->char('code', 2)->unique()->comment('ISO 3166-1 alfa-2, p. ej. NI, CR');
            $table->json('name')->comment('Nombre por idioma: {"es": "...", "en": "..."}');
            $table->foreignId('currency_id')->constrained()->restrictOnDelete();
            $table->string('default_locale', 10)->default('es');
            $table->string('timezone', 64)->default('America/Managua');
            $table->decimal('tax_rate', 5, 2)->default(0)->comment('Porcentaje de impuesto; 0 mientras no haya registro fiscal');
            $table->string('tax_name', 20)->default('IVA');
            $table->boolean('prices_include_tax')->default(true);
            $table->boolean('active')->default(true)->index();
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
