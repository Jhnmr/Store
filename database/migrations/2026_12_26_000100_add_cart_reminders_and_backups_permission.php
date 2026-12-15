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
        // Recordatorios de carrito: cuántos se mandaron desde la última vez que el cliente tocó el carrito.
        Schema::table('carts', function (Blueprint $table) {
            $table->unsignedTinyInteger('reminders_sent')->default(0)->after('coupon_id');
            $table->timestamp('reminded_at')->nullable()->after('reminders_sent');
        });

        // El cliente puede dejar de recibirlos con el enlace del correo.
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('cart_reminders')->default(true)->after('locale');
        });

        // Pedidos que se hicieron después de un recordatorio (para saber si sirven).
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('recovered_cart')->default(false)->after('status');
        });

        // Permiso nuevo para tiendas que ya existen (en una instalación nueva lo crea RolesSeeder).
        if (Schema::hasTable('permissions') && Role::query()->exists()) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            Permission::findOrCreate(Permissions::BACKUPS_MANAGE, 'web');
            Role::query()->where('name', Permissions::ROLE_ADMIN)->where('guard_name', 'web')->first()
                ?->givePermissionTo(Permissions::BACKUPS_MANAGE);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('recovered_cart'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('cart_reminders'));
        Schema::table('carts', fn (Blueprint $table) => $table->dropColumn(['reminders_sent', 'reminded_at']));
    }
};
