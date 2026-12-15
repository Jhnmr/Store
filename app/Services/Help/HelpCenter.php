<?php

namespace App\Services\Help;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Guías de ayuda escritas en Markdown, una por archivo y por idioma:
 * resources/help/{idioma}/{panel|clientes}/{tema}.md. Si falta la traducción se usa el español.
 * Cada archivo empieza con "title:" y "summary:" (el resumen sale en el botón ⓘ).
 */
class HelpCenter
{
    public const AUDIENCES = ['panel', 'clientes'];

    /** Qué guía corresponde a cada sección del panel (por el nombre de la ruta). */
    private const ROUTE_TOPICS = [
        'admin.dashboard' => 'salud-de-la-cuenta',
        'admin.orders.' => 'pedidos',
        'admin.quotes.' => 'servicios',
        'admin.bookings.' => 'servicios',
        'admin.schedule.' => 'horario-y-vacaciones',
        'admin.locations.' => 'sucursales',
        'admin.history.' => 'historial',
        'admin.editor.' => 'editor-visual',
        'admin.templates.' => 'plantillas',
        'admin.carts.' => 'carritos-abandonados',
        'admin.backups.' => 'copias-de-seguridad',
        'admin.shipping.' => 'envios',
        'admin.products.' => 'productos',
        'admin.categories.' => 'productos',
        'admin.reviews.' => 'productos',
        'admin.inventory.' => 'inventario',
        'admin.support.' => 'soporte',
        'admin.users.' => 'equipo',
        'admin.roles.' => 'equipo',
        'admin.activity.' => 'equipo',
        'admin.deliveries.' => 'entregas',
        'admin.overtime.' => 'horas-extra',
        'admin.overtime-review.' => 'horas-extra',
        'admin.coupons.' => 'cupones',
        'admin.reports.' => 'reportes',
        'admin.payments.' => 'pagos',
        'admin.theme.' => 'diseno',
        'admin.settings.' => 'ajustes',
        'admin.pages.' => 'ajustes',
        'admin.countries.' => 'ajustes',
        'admin.languages.' => 'ajustes',
        'admin.currencies.' => 'ajustes',
        'admin.profile.' => 'ajustes',
    ];

    public function topicForRoute(string $route): ?string
    {
        foreach (self::ROUTE_TOPICS as $prefix => $topic) {
            if ($route === $prefix || (str_ends_with($prefix, '.') && str_starts_with($route, $prefix))) {
                return $topic;
            }
        }

        return null;
    }

    /** @return array<string, array{title: string, summary: string}> Guías ordenadas como en la carpeta (prefijo numérico opcional no se usa). */
    public function guides(string $audience): array
    {
        $guides = [];
        foreach (glob($this->directory('es', $audience).'/*.md') ?: [] as $file) {
            $slug = basename($file, '.md');
            $guide = $this->guide($audience, $slug);
            if ($guide !== null) {
                $guides[$slug] = ['title' => $guide['title'], 'summary' => $guide['summary'], 'order' => $guide['order']];
            }
        }
        uasort($guides, fn ($a, $b) => [$a['order'], $a['title']] <=> [$b['order'], $b['title']]);

        return array_map(fn ($guide) => ['title' => $guide['title'], 'summary' => $guide['summary']], $guides);
    }

    /** @return array{title: string, summary: string, order: int, html: HtmlString}|null */
    public function guide(string $audience, string $slug): ?array
    {
        if (! in_array($audience, self::AUDIENCES, true) || ! preg_match('/^[a-z0-9-]{1,60}$/', $slug)) {
            return null;
        }

        $file = $this->directory(app()->getLocale(), $audience)."/{$slug}.md";
        if (! is_file($file)) {
            $file = $this->directory('es', $audience)."/{$slug}.md";
        }
        if (! is_file($file)) {
            return null;
        }

        [$meta, $body] = $this->parse((string) file_get_contents($file));

        return [
            'title' => $meta['title'] ?? $slug,
            'summary' => $meta['summary'] ?? '',
            'order' => (int) ($meta['order'] ?? 50),
            'html' => new HtmlString(Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false])),
        ];
    }

    private function directory(string $locale, string $audience): string
    {
        return resource_path('help/'.basename($locale).'/'.$audience);
    }

    /** @return array{0: array<string, string>, 1: string} */
    private function parse(string $contents): array
    {
        $meta = [];
        if (preg_match('/^---\R(.*?)\R---\R(.*)$/s', $contents, $matches)) {
            foreach (preg_split('/\R/', $matches[1]) as $line) {
                if (str_contains($line, ':')) {
                    [$key, $value] = explode(':', $line, 2);
                    $meta[trim($key)] = trim($value);
                }
            }
            $contents = $matches[2];
        }

        return [$meta, $contents];
    }
}
