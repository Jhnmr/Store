<?php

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

    // Reservas de servicios. Las horas se muestran y se eligen en esta zona horaria.
    'bookings' => [
        'timezone' => env('STORE_TIMEZONE', 'America/Managua'),
        'slot_minutes' => 30,          // cada cuánto empieza un turno posible
        'capacity' => 1,               // reservas que se pueden atender a la vez (equipos o personas)
        'min_notice_hours' => 24,      // anticipación mínima para reservar
        'max_days_ahead' => 60,        // hasta cuántos días adelante se puede reservar
    ],

    // Correo que recibe los avisos de nuevas cotizaciones y reservas (si está vacío se usa contact.email).
    'notifications_email' => env('STORE_NOTIFICATIONS_EMAIL'),

    'theme' => [
        'logo' => null,
        'favicon' => null,
        'primary_color' => '#0d6efd',
        'secondary_color' => '#6c757d',
        'background_color' => '#ffffff',
        'text_color' => '#212529',
        'border_radius' => '0.5rem',
        'font_family' => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
    ],

];
