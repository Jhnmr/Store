<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Versiones anteriores de productos, páginas, ajustes, diseño... para poder volver atrás.
        Schema::create('revisions', function (Blueprint $table) {
            $table->id();
            $table->string('area', 30);                          // product, page, settings, theme...
            $table->unsignedBigInteger('subject_id')->nullable(); // null en los ajustes
            $table->json('data');                                // cómo estaba ANTES del cambio
            $table->json('removed')->nullable();                 // ajustes que estaban en su valor por defecto
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('restored_from_id')->nullable();   // si se creó al volver a otra versión
            $table->timestamp('created_at')->nullable();
            $table->index(['area', 'subject_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revisions');
    }
};
