<?php

namespace App\Support;

/**
 * Lista única de permisos y roles de la tienda.
 *
 * Los permisos se agrupan por módulo. Para agregar uno nuevo basta con añadirlo
 * aquí y volver a ejecutar `php artisan db:seed --class=RolesSeeder`.
 */
final class Permissions
{
    public const ADMIN_ACCESS = 'admin.access';

    public const SETTINGS_MANAGE = 'settings.manage';

    public const LOCALIZATION_MANAGE = 'localization.manage';

    public const RATES_MANAGE = 'rates.manage';

    public const CONTENT_MANAGE = 'content.manage';

    public const CATALOG_MANAGE = 'catalog.manage';

    public const ORDERS_MANAGE = 'orders.manage';

    public const USERS_MANAGE = 'users.manage';

    public const ROLES_MANAGE = 'roles.manage';

    public const SUPPORT_MANAGE = 'support.manage';

    public const ACTIVITY_VIEW = 'activity.view';

    public const FINANCE_VIEW = 'finance.view';

    public const INVENTORY_MANAGE = 'inventory.manage';

    public const DELIVERIES_MANAGE = 'deliveries.manage';

    public const OVERTIME_LOG = 'overtime.log';

    public const OVERTIME_APPROVE = 'overtime.approve';

    public const BACKUPS_MANAGE = 'backups.manage';

    /** Habilidades compuestas (Gate): las tiene quien tenga cualquiera de sus permisos. */
    public const VIEW_ORDERS = 'view-orders';

    public const MANAGE_INVENTORY = 'manage-inventory';

    public const ROLE_ADMIN = 'administrador';

    public const ROLE_EMPLOYEE = 'empleado';

    public const ROLE_EDITOR = 'editor';

    public const ROLE_CUSTOMER = 'cliente';

    public const ROLE_ACCOUNTANT = 'contador';

    public const ROLE_STOCK_AGENT = 'agente de inventario';

    public const ROLE_COURIER = 'transportista';

    /**
     * Descripción de cada permiso para mostrar en el panel.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        return [
            self::ADMIN_ACCESS => 'Entrar al panel de administración',
            self::SETTINGS_MANAGE => 'Cambiar ajustes y diseño de la tienda',
            self::LOCALIZATION_MANAGE => 'Gestionar países e idiomas',
            self::RATES_MANAGE => 'Gestionar monedas y tipos de cambio',
            self::CONTENT_MANAGE => 'Editar textos y contenido de las páginas',
            self::CATALOG_MANAGE => 'Gestionar catálogo e inventario',
            self::ORDERS_MANAGE => 'Gestionar pedidos, cotizaciones y reservas',
            self::USERS_MANAGE => 'Gestionar usuarios',
            self::ROLES_MANAGE => 'Gestionar roles y permisos',
            self::ACTIVITY_VIEW => 'Ver el registro de actividad',
            self::SUPPORT_MANAGE => 'Atender las solicitudes de soporte',
            self::FINANCE_VIEW => 'Ver pedidos, pagos y reportes (solo lectura)',
            self::INVENTORY_MANAGE => 'Ajustar el inventario (sin editar productos)',
            self::DELIVERIES_MANAGE => 'Hacer entregas: ver los pedidos asignados y marcarlos en camino o entregados',
            self::OVERTIME_LOG => 'Registrar sus propias horas extra',
            self::OVERTIME_APPROVE => 'Aprobar horas extra del equipo y ver su reporte',
            self::BACKUPS_MANAGE => 'Crear, descargar y borrar copias de seguridad (traen todos los datos de la tienda)',
        ];
    }

    /**
     * Roles iniciales con sus permisos. El administrador tiene todos los permisos
     * siempre (ver AppServiceProvider), aunque se agreguen permisos nuevos.
     *
     * @return array<string, list<string>>
     */
    public static function defaultRoles(): array
    {
        return [
            self::ROLE_ADMIN => array_keys(self::all()),
            self::ROLE_EMPLOYEE => [self::ADMIN_ACCESS, self::CATALOG_MANAGE, self::ORDERS_MANAGE, self::SUPPORT_MANAGE, self::OVERTIME_LOG],
            self::ROLE_EDITOR => [self::ADMIN_ACCESS, self::CONTENT_MANAGE, self::LOCALIZATION_MANAGE, self::OVERTIME_LOG],
            self::ROLE_ACCOUNTANT => [self::ADMIN_ACCESS, self::FINANCE_VIEW, self::OVERTIME_LOG],
            self::ROLE_STOCK_AGENT => [self::ADMIN_ACCESS, self::INVENTORY_MANAGE, self::OVERTIME_LOG],
            self::ROLE_COURIER => [self::ADMIN_ACCESS, self::DELIVERIES_MANAGE, self::OVERTIME_LOG],
            self::ROLE_CUSTOMER => [],
        ];
    }

    /** Roles que no se pueden borrar ni renombrar desde el panel. */
    public static function protectedRoles(): array
    {
        return [self::ROLE_ADMIN, self::ROLE_CUSTOMER];
    }
}
