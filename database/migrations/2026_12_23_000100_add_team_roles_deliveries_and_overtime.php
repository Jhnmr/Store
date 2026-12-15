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
        // Transportista asignado a cada pedido (opcional).
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('courier_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
            $table->timestamp('courier_assigned_at')->nullable()->after('courier_id');
        });

        // Horas extra: cada persona registra las suyas y quien tiene permiso las aprueba o rechaza.
        Schema::create('overtime_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('worked_on')->index();
            $table->decimal('hours', 4, 2);
            $table->string('reason', 255);
            // pending · approved · rejected
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 255)->nullable();
            $table->timestamps();
        });

        // Permisos y roles nuevos para tiendas que ya existen (en una instalación nueva los crea RolesSeeder).
        if (Schema::hasTable('permissions') && Role::query()->exists()) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
            foreach ([Permissions::FINANCE_VIEW, Permissions::INVENTORY_MANAGE, Permissions::DELIVERIES_MANAGE, Permissions::OVERTIME_LOG, Permissions::OVERTIME_APPROVE] as $name) {
                Permission::findOrCreate($name, 'web');
            }
            $defaults = Permissions::defaultRoles();
            foreach ([Permissions::ROLE_ACCOUNTANT, Permissions::ROLE_STOCK_AGENT, Permissions::ROLE_COURIER] as $roleName) {
                Role::findOrCreate($roleName, 'web')->givePermissionTo($defaults[$roleName]);
            }
            foreach ([Permissions::ROLE_ADMIN, Permissions::ROLE_EMPLOYEE, Permissions::ROLE_EDITOR] as $roleName) {
                Role::query()->where('name', $roleName)->where('guard_name', 'web')->first()?->givePermissionTo(Permissions::OVERTIME_LOG);
            }
            Role::query()->where('name', Permissions::ROLE_ADMIN)->where('guard_name', 'web')->first()
                ?->givePermissionTo([Permissions::FINANCE_VIEW, Permissions::INVENTORY_MANAGE, Permissions::DELIVERIES_MANAGE, Permissions::OVERTIME_APPROVE]);
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('overtime_entries');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('courier_id');
            $table->dropColumn('courier_assigned_at');
        });
    }
};
