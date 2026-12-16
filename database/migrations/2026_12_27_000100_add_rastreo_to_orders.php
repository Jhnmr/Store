<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Envío en Rastreo: código de seguimiento, enlace público y último estado que avisó.
        Schema::table('orders', function (Blueprint $table) {
            $table->string('rastreo_code', 16)->nullable()->unique()->after('tracking_number');
            $table->string('rastreo_url', 255)->nullable()->after('rastreo_code');
            $table->string('rastreo_status', 20)->nullable()->after('rastreo_url');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['rastreo_code']);
            $table->dropColumn(['rastreo_code', 'rastreo_url', 'rastreo_status']);
        });
    }
};
