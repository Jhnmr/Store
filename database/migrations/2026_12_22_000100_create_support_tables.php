<?php

use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        // Solicitudes de soporte: de clientes (con o sin cuenta) y del personal ("Pedir ayuda" en el panel).
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('email');
            $table->string('locale', 10)->nullable();
            $table->string('category', 20);
            $table->string('subject', 150);
            $table->string('order_reference', 30)->nullable();
            // open: espera respuesta de la tienda · answered: espera al cliente · closed: resuelta.
            $table->string('status', 20)->default('open')->index();
            $table->boolean('internal')->default(false);
            $table->string('access_token', 64);
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('from_staff')->default(false);
            $table->text('body');
            $table->timestamps();
        });

        // Permiso nuevo para tiendas que ya existen (en una instalación nueva lo crea RolesSeeder).
        if (Schema::hasTable('permissions') && Role::query()->exists()) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            Permission::findOrCreate(Permissions::SUPPORT_MANAGE, 'web');
            foreach ([Permissions::ROLE_ADMIN, Permissions::ROLE_EMPLOYEE] as $roleName) {
                Role::query()->where('name', $roleName)->where('guard_name', 'web')->first()?->givePermissionTo(Permissions::SUPPORT_MANAGE);
            }
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_tickets');
    }
};
