<?php

use App\Services\Payments\BacCredomatic;
use App\Services\Payments\BankTransfer;
use App\Services\Payments\CashOnDelivery;
use App\Services\Payments\Pagadito;
use App\Services\Payments\PayPal;
use App\Services\Payments\SinpeMovil;
use App\Services\Shipping\PickupProvider;
use App\Services\Shipping\ZoneRateProvider;

/*
|--------------------------------------------------------------------------
| Valores por defecto de la tienda
|--------------------------------------------------------------------------
|
| Todo lo de este archivo puede cambiarse desde la base de datos (tabla
| `settings`) sin tocar código; aquí solo están los valores iniciales.
| Para crear otra tienda (por ejemplo, una de servicios) basta con cambiar
| estos ajustes, no el código.
|
*/

return [

    'name' => env('STORE_NAME', 'Mi Tienda'),

    'tagline' => 'Tu tienda en línea',

    // retail (productos), services (servicios con cotización/reserva) o mixed (ambos)
    'business_type' => env('STORE_BUSINESS_TYPE', 'mixed'),

    'contact' => [
        'email' => env('STORE_EMAIL', 'contacto@example.com'),
        'phone' => null,
        'whatsapp' => null,
        'address' => null,
    ],

    // Moneda en la que se guardan todos los precios. Los demás se convierten con el tipo de cambio.
    'base_currency' => env('STORE_BASE_CURRENCY', 'USD'),

    // Mostrar el equivalente en la moneda base junto al precio local (p. ej. "C$ 3,680.00 · US$ 100.00").
    'show_base_equivalent' => true,

    'exchange_rates' => [
        // Proveedor gratuito sin clave; se puede cambiar por otro que implemente ExchangeRateProvider.
        'provider_url' => env('EXCHANGE_RATES_URL', 'https://open.er-api.com/v6/latest/'),
        'timeout' => 10,
    ],

    // Copias de seguridad diarias en storage/app/backups (los días a guardar se cambian en el panel).
    'backups' => [
        'keep' => (int) env('STORE_BACKUPS_KEEP', 14),
        // Carpeta fuera del servidor donde se copia cada respaldo (otro disco, una carpeta de Google Drive
        // sincronizada, un disco de red...). Vacío = no se copia.
        'copy_path' => env('STORE_BACKUPS_COPY_PATH'),
    ],

    // Correo a clientes con sesión iniciada que dejaron productos en el carrito.
    'cart_reminders' => [
        'enabled' => false,
        'first_hours' => 4,
        'second_hours' => 24,
        // Código de un cupón existente que se ofrece en el segundo correo (vacío = sin cupón).
        'coupon_code' => null,
    ],

    // Reseñas de productos: siempre pasan por moderación antes de publicarse.
    'reviews' => [
        'enabled' => true,
        // Solo quien compró el producto (pedido pagado o más avanzado) puede opinar.
        'require_purchase' => true,
    ],

    'bookings' => [
        'timezone' => env('STORE_TIMEZONE', 'America/Managua'),
        'slot_minutes' => 30,          // cada cuánto empieza un turno posible
        'capacity' => 1,               // reservas que se pueden atender a la vez (equipos o personas)
        'min_notice_hours' => 24,      // anticipación mínima para reservar
        'max_days_ahead' => 60,        // hasta cuántos días adelante se puede reservar
    ],

    // Editor visual (Mi tienda → Editor visual). Estos son los bloques de una tienda nueva y dejan la tienda
    // igual que antes de existir el editor. Lo que el dueño publica se guarda en la tabla settings.
    'layout' => [
        'home' => [
            ['type' => 'hero', 'visible' => true, 'data' => []],
            ['type' => 'categories', 'visible' => true, 'data' => ['limit' => 6]],
            ['type' => 'products', 'visible' => true, 'data' => ['source' => 'featured', 'limit' => 8]],
        ],
        'menu' => [
            ['type' => 'catalog', 'visible' => true, 'data' => []],
            ['type' => 'locations', 'visible' => true, 'data' => []],
            ['type' => 'help', 'visible' => true, 'data' => []],
        ],
        'footer' => [
            ['type' => 'locations', 'visible' => true, 'data' => []],
            ['type' => 'help', 'visible' => true, 'data' => []],
            ['type' => 'support', 'visible' => true, 'data' => []],
            ['type' => 'pages', 'visible' => true, 'data' => []],
        ],
    ],

    'schedule' => [
        // Los días sin horario o bloqueados (feriados, vacaciones) se avisa en la tienda que el pedido
        // se revisa el siguiente día de trabajo. Se puede apagar en Horario de atención.
        'closed_notice' => true,
    ],

    'shipping' => [
        // Retiro en tienda sin costo. Si no hay dirección propia se usa contact.address.
        'pickup_enabled' => true,
        'pickup_address' => null,
        // Proveedores que calculan opciones de envío. Para conectar una transportadora, agrega aquí una
        // clase que implemente App\Services\Shipping\ShippingProvider.
        'providers' => [
            PickupProvider::class,
            ZoneRateProvider::class,
        ],
    ],

    'payments' => [
        // Formas de pago disponibles. Se activan y configuran en el panel → Métodos de pago.
        'methods' => [
            BankTransfer::class,
            SinpeMovil::class,
            CashOnDelivery::class,
            BacCredomatic::class,
            Pagadito::class,
            PayPal::class,
        ],
        // Valores iniciales. La transferencia y SINPE se activan en el panel después de escribir los datos de pago.
        'cash_on_delivery' => ['enabled' => true],
        'bank_transfer' => ['enabled' => false],
        'sinpe_movil' => ['enabled' => false, 'countries' => ['CR']],
    ],

    // Unidades máximas de un mismo artículo por pedido.
    'max_quantity_per_item' => 20,

    // Correo que recibe los avisos de nuevas cotizaciones y reservas (si está vacío se usa contact.email).
    'notifications_email' => env('STORE_NOTIFICATIONS_EMAIL'),

    // Correos del administrador y del cliente que crea `php artisan store:demo` (solo en local).
    // Vacíos = admin@tienda.test y cliente@tienda.test. Se ponen en el .env para no escribir correos reales aquí.
    'demo' => [
        'admin_email' => env('DEMO_ADMIN_EMAIL'),
        'customer_email' => env('DEMO_CUSTOMER_EMAIL'),
        // Demo pública (por ejemplo en Render): permite store:demo fuera del entorno local. La base se borra en
        // cada arranque, así que nunca debe activarse en una tienda real.
        'public' => (bool) env('STORE_DEMO_PUBLIC', false),
    ],

    'theme' => [
        'logo' => null,
        'favicon' => null,
        'primary_color' => '#0d6efd',
        'secondary_color' => '#6c757d',
        'background_color' => '#ffffff',
        'text_color' => '#212529',
        'border_radius' => '0.5rem',
        'font_family' => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
        // Modo oscuro: auto (según el navegador, con botón para cambiarlo), light (siempre claro) o dark (siempre oscuro).
        'color_scheme' => 'auto',
    ],

];
