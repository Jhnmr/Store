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

    public const ROLE_ADMIN = 'administrador';

    public const ROLE_EMPLOYEE = 'empleado';

    public const ROLE_EDITOR = 'editor';

    public const ROLE_CUSTOMER = 'cliente';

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
            self::ROLE_EMPLOYEE => [self::ADMIN_ACCESS, self::CATALOG_MANAGE, self::ORDERS_MANAGE, self::SUPPORT_MANAGE],
            self::ROLE_EDITOR => [self::ADMIN_ACCESS, self::CONTENT_MANAGE, self::LOCALIZATION_MANAGE],
            self::ROLE_CUSTOMER => [],
        ];
    }

    /** Roles que no se pueden borrar ni renombrar desde el panel. */
    public static function protectedRoles(): array
    {
        return [self::ROLE_ADMIN, self::ROLE_CUSTOMER];
    }
}
