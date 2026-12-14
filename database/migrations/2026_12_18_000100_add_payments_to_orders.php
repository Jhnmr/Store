<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_method', 40)->nullable()->after('status');
            $table->string('payment_label', 120)->nullable()->after('payment_method');
            $table->text('payment_instructions')->nullable()->after('payment_label')->comment('Copia de las instrucciones al momento de comprar');
            $table->string('payment_status', 20)->default('unpaid')->after('payment_instructions')->index()
                ->comment('unpaid, under_review, paid, rejected');
            $table->timestamp('paid_at')->nullable()->after('payment_status');
        });

        // Comprobantes de pago que sube el cliente (fotos o PDF), guardados en el disco privado.
        Schema::create('payment_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name', 150)->nullable();
            $table->string('status', 20)->default('pending')->comment('pending, approved, rejected');
            $table->string('review_note', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_proofs');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'payment_label', 'payment_instructions', 'payment_status', 'paid_at']);
        });
    }
};
