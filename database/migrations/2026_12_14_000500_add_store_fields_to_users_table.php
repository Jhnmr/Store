<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('locale', 10)->nullable()->after('phone')->comment('Idioma preferido para correos');
            $table->boolean('active')->default(true)->index()->after('password')
                ->comment('false = cuenta desactivada, no puede iniciar sesión');
            $table->timestamp('last_login_at')->nullable()->after('active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'locale', 'active', 'last_login_at']);
        });
    }
};
