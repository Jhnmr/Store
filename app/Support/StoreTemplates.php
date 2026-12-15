<?php

namespace App\Support;

/**
 * Plantillas listas para empezar: colores, letra, bordes y bloques del inicio pensados para cada tipo de
 * negocio. No tocan productos, textos legales, menú ni pie de página. Se ven antes con la vista previa y,
 * al aplicarlas, lo anterior queda en el Historial (se puede deshacer).
 */
class StoreTemplates
{
    public const TEMPLATES = [
        'clasica' => [
            'name' => 'Clásica',
            'description' => 'Limpia y en azul. Sirve para cualquier tienda.',
            'theme' => ['#0d6efd', '#6c757d', '#ffffff', '#212529', '0.5rem', 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'],
            'home' => [
                ['type' => 'hero', 'visible' => true, 'data' => []],
                ['type' => 'categories', 'visible' => true, 'data' => ['limit' => 6]],
                ['type' => 'products', 'visible' => true, 'data' => ['source' => 'featured', 'limit' => 8]],
            ],
        ],
        'moda' => [
            'name' => 'Moda y ropa',
            'description' => 'Negro y dorado, esquinas rectas y las novedades primero.',
            'theme' => ['#111111', '#b08d57', '#ffffff', '#111111', '0px', '"Helvetica Neue", Arial, sans-serif'],
            'home' => [
                ['type' => 'hero', 'visible' => true, 'data' => [
                    'title' => ['es' => 'Nueva colección', 'en' => 'New collection'],
                    'subtitle' => ['es' => 'Prendas que combinan con todo.', 'en' => 'Pieces that go with everything.'],
                    'button_text' => ['es' => 'Ver lo nuevo', 'en' => 'See what is new'],
                ]],
                ['type' => 'products', 'visible' => true, 'data' => ['source' => 'newest', 'limit' => 8, 'title' => ['es' => 'Lo más nuevo', 'en' => 'New arrivals']]],
                ['type' => 'categories', 'visible' => true, 'data' => ['limit' => 6]],
                ['type' => 'text', 'visible' => true, 'data' => ['align' => 'center',
                    'title' => ['es' => 'Cambios sin complicaciones', 'en' => 'Easy exchanges'],
                    'body' => ['es' => '¿No te quedó? Escríbenos y lo cambiamos.', 'en' => "Didn't fit? Message us and we'll exchange it."]]],
                ['type' => 'whatsapp', 'visible' => true, 'data' => []],
            ],
        ],
        'comida' => [
            'name' => 'Comida y restaurante',
            'description' => 'Colores cálidos, lo más pedido arriba y cómo llegar.',
            'theme' => ['#c0392b', '#e67e22', '#fffaf3', '#2d2a26', '1rem', 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'],
            'home' => [
                ['type' => 'hero', 'visible' => true, 'data' => [
                    'title' => ['es' => 'Pide en línea', 'en' => 'Order online'],
                    'subtitle' => ['es' => 'Recién hecho, para retirar o a domicilio.', 'en' => 'Freshly made, for pickup or delivery.'],
                    'button_text' => ['es' => 'Ver el menú', 'en' => 'See the menu'],
                ]],
                ['type' => 'products', 'visible' => true, 'data' => ['source' => 'featured', 'limit' => 8, 'title' => ['es' => 'Lo más pedido', 'en' => 'Most ordered']]],
                ['type' => 'categories', 'visible' => true, 'data' => ['limit' => 6]],
                ['type' => 'locations', 'visible' => true, 'data' => ['title' => ['es' => 'Dónde estamos', 'en' => 'Where we are']]],
                ['type' => 'whatsapp', 'visible' => true, 'data' => ['text' => ['es' => '¿Pedido grande o para un evento?', 'en' => 'Big order or an event?']]],
            ],
        ],
        'servicios' => [
            'name' => 'Servicios y citas',
            'description' => 'Verde sereno, los servicios primero y explicación de cómo reservar.',
            'theme' => ['#0f766e', '#64748b', '#f8fafc', '#0f172a', '0.75rem', 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'],
            'home' => [
                ['type' => 'hero', 'visible' => true, 'data' => [
                    'title' => ['es' => 'Reserva tu cita', 'en' => 'Book your appointment'],
                    'subtitle' => ['es' => 'Elige el servicio, el día y la hora.', 'en' => 'Choose the service, the day and the time.'],
                    'button_text' => ['es' => 'Ver servicios', 'en' => 'See services'],
                ]],
                ['type' => 'products', 'visible' => true, 'data' => ['source' => 'featured', 'limit' => 8, 'title' => ['es' => 'Nuestros servicios', 'en' => 'Our services']]],
                ['type' => 'text', 'visible' => true, 'data' => ['align' => 'center',
                    'title' => ['es' => '¿Cómo funciona?', 'en' => 'How does it work?'],
                    'body' => ['es' => "1. Elige el servicio.\n2. Escoge día y hora.\n3. Te confirmamos por correo.", 'en' => "1. Choose the service.\n2. Pick a day and time.\n3. We confirm by email."]]],
                ['type' => 'locations', 'visible' => true, 'data' => []],
                ['type' => 'whatsapp', 'visible' => true, 'data' => []],
            ],
        ],
        'tecnologia' => [
            'name' => 'Tecnología',
            'description' => 'Azul intenso, ofertas destacadas y garantía a la vista.',
            'theme' => ['#2563eb', '#0f172a', '#ffffff', '#0f172a', '0.375rem', 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif'],
            'home' => [
                ['type' => 'hero', 'visible' => true, 'data' => [
                    'title' => ['es' => 'Tecnología al mejor precio', 'en' => 'Technology at the best price'],
                    'button_text' => ['es' => 'Ver ofertas', 'en' => 'See deals'],
                ]],
                ['type' => 'products', 'visible' => true, 'data' => ['source' => 'featured', 'limit' => 8, 'title' => ['es' => 'Ofertas destacadas', 'en' => 'Featured deals']]],
                ['type' => 'categories', 'visible' => true, 'data' => ['limit' => 6]],
                ['type' => 'text', 'visible' => true, 'data' => ['align' => 'center',
                    'title' => ['es' => 'Compra con confianza', 'en' => 'Buy with confidence'],
                    'body' => ['es' => 'Productos con garantía y soporte después de la compra.', 'en' => 'Products with warranty and support after purchase.']]],
            ],
        ],
        'natural' => [
            'name' => 'Natural y belleza',
            'description' => 'Verde oliva y rosa suave, letra elegante y esquinas redondas.',
            'theme' => ['#5f7f1f', '#c08497', '#fdfbf7', '#33302b', '1.5rem', 'Georgia, "Times New Roman", serif'],
            'home' => [
                ['type' => 'hero', 'visible' => true, 'data' => [
                    'title' => ['es' => 'Cuida de ti, naturalmente', 'en' => 'Take care of yourself, naturally'],
                    'button_text' => ['es' => 'Descubrir', 'en' => 'Discover'],
                ]],
                ['type' => 'products', 'visible' => true, 'data' => ['source' => 'featured', 'limit' => 8, 'title' => ['es' => 'Favoritos', 'en' => 'Favorites']]],
                ['type' => 'text', 'visible' => true, 'data' => ['align' => 'center',
                    'body' => ['es' => 'Ingredientes cuidados y envíos con cariño.', 'en' => 'Carefully chosen ingredients, shipped with love.']]],
                ['type' => 'categories', 'visible' => true, 'data' => ['limit' => 6]],
                ['type' => 'whatsapp', 'visible' => true, 'data' => []],
            ],
        ],
    ];

    public const THEME_KEYS = ['primary_color', 'secondary_color', 'background_color', 'text_color', 'border_radius', 'font_family'];

    public static function exists(?string $key): bool
    {
        return is_string($key) && isset(self::TEMPLATES[$key]);
    }

    /**
     * Ajustes que cambia la plantilla.
     *
     * @return array<string, mixed>
     */
    public static function values(string $key): array
    {
        $template = self::TEMPLATES[$key];
        $values = [];
        foreach (self::THEME_KEYS as $index => $themeKey) {
            $values['theme.'.$themeKey] = $template['theme'][$index];
        }
        $values['layout.home'] = $template['home'];

        return $values;
    }
}
