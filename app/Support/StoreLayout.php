<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Location;
use App\Models\Page;
use Illuminate\Support\Facades\Storage;

/**
 * Bloques del inicio, enlaces del menú y del pie de página que arma el dueño en el editor visual.
 *
 * Cada sección es una lista ordenada de bloques {type, visible, data}. Lo publicado se guarda en los
 * ajustes layout.home, layout.menu y layout.footer; lo que se está editando, en layout.draft, y solo
 * se ve con la vista previa del panel. Todo lo que llega del editor pasa por sanitize().
 */
class StoreLayout
{
    public const SECTIONS = ['home', 'menu', 'footer'];

    public const MAX_BLOCKS = 20;

    /**
     * Tipos de bloque por sección con sus campos. Tipos de campo: text y textarea (un texto por idioma),
     * link, image, number:min:max, select:a|b, page, category.
     */
    public const TYPES = [
        'home' => [
            'hero' => ['label' => 'Portada', 'fields' => ['title' => 'text', 'subtitle' => 'text', 'button_text' => 'text', 'button_link' => 'link', 'image' => 'image']],
            'banner' => ['label' => 'Banner con imagen', 'fields' => ['image' => 'image', 'alt' => 'text', 'link' => 'link']],
            'categories' => ['label' => 'Categorías', 'fields' => ['title' => 'text', 'limit' => 'number:2:12']],
            'products' => ['label' => 'Productos', 'fields' => ['title' => 'text', 'source' => 'select:featured|newest', 'limit' => 'number:2:12']],
            'text' => ['label' => 'Texto', 'fields' => ['title' => 'text', 'body' => 'textarea', 'align' => 'select:left|center']],
            'locations' => ['label' => 'Sucursales', 'fields' => ['title' => 'text']],
            'whatsapp' => ['label' => 'Botón de WhatsApp', 'fields' => ['text' => 'text', 'button_text' => 'text']],
        ],
        'menu' => [
            'catalog' => ['label' => 'Tienda', 'fields' => ['label' => 'text']],
            'category' => ['label' => 'Una categoría', 'fields' => ['category' => 'category', 'label' => 'text']],
            'page' => ['label' => 'Una página', 'fields' => ['page' => 'page', 'label' => 'text']],
            'locations' => ['label' => 'Sucursales', 'fields' => ['label' => 'text']],
            'help' => ['label' => 'Ayuda', 'fields' => ['label' => 'text']],
            'support' => ['label' => 'Soporte', 'fields' => ['label' => 'text']],
            'link' => ['label' => 'Otro enlace', 'fields' => ['label' => 'text', 'url' => 'link']],
        ],
        'footer' => [
            'pages' => ['label' => 'Páginas del pie (términos, privacidad...)', 'fields' => []],
            'catalog' => ['label' => 'Tienda', 'fields' => ['label' => 'text']],
            'category' => ['label' => 'Una categoría', 'fields' => ['category' => 'category', 'label' => 'text']],
            'page' => ['label' => 'Una página', 'fields' => ['page' => 'page', 'label' => 'text']],
            'locations' => ['label' => 'Sucursales', 'fields' => ['label' => 'text']],
            'help' => ['label' => 'Ayuda', 'fields' => ['label' => 'text']],
            'support' => ['label' => 'Soporte', 'fields' => ['label' => 'text']],
            'link' => ['label' => 'Otro enlace', 'fields' => ['label' => 'text', 'url' => 'link']],
            'note' => ['label' => 'Texto del pie', 'fields' => ['text' => 'textarea']],
        ],
    ];

    /** Nombres de los campos para el editor. */
    public const FIELD_LABELS = [
        'title' => 'Título', 'subtitle' => 'Subtítulo', 'button_text' => 'Texto del botón', 'button_link' => 'Enlace del botón',
        'image' => 'Imagen', 'alt' => 'Descripción de la imagen', 'link' => 'Enlace al tocar', 'limit' => 'Cuántos mostrar',
        'source' => 'Cuáles', 'body' => 'Texto', 'align' => 'Alineación', 'text' => 'Texto', 'label' => 'Texto del enlace',
        'url' => 'Dirección (https://... o /ruta)', 'category' => 'Categoría', 'page' => 'Página',
    ];

    public const OPTION_LABELS = [
        'featured' => 'Destacados', 'newest' => 'Más nuevos', 'left' => 'A la izquierda', 'center' => 'Centrado',
    ];

    public function __construct(private readonly Settings $settings) {}

    /** Bloques que se muestran ahora (el borrador si es la vista previa del dueño). */
    public function blocks(string $section): array
    {
        if ($this->isPreview()) {
            $draft = (array) $this->settings->get('layout.draft', []);
            if (isset($draft[$section])) {
                return $draft[$section];
            }
        }

        return (array) $this->settings->get('layout.'.$section, []);
    }

    /** @return list<array{type: string, data: array}> Solo los visibles. */
    public function visible(string $section): array
    {
        return array_values(array_filter($this->blocks($section), fn ($block) => ($block['visible'] ?? true) && isset(self::TYPES[$section][$block['type'] ?? ''])));
    }

    public function isPreview(): bool
    {
        $request = request();

        return $request->query('vista-previa') === '1'
            && $request->user()?->can(Permissions::SETTINGS_MANAGE) === true;
    }

    /** Todo lo que se publicaría ahora (borrador si existe, si no lo publicado). */
    public function draft(): array
    {
        $draft = (array) $this->settings->get('layout.draft', []);
        $out = [];
        foreach (self::SECTIONS as $section) {
            $out[$section] = $draft[$section] ?? (array) $this->settings->get('layout.'.$section, []);
        }

        return $out;
    }

    public function hasDraft(): bool
    {
        return (array) $this->settings->get('layout.draft', []) !== [];
    }

    /**
     * Enlaces listos para el menú o el pie: [label, url, active].
     *
     * @return list<array{0: string, 1: string, 2: bool}>
     */
    public function links(string $section): array
    {
        $blocks = $this->visible($section);
        $slugs = fn (string $type, string $field) => array_values(array_filter(array_map(fn ($block) => $block['type'] === $type ? ($block['data'][$field] ?? null) : null, $blocks)));
        $pages = Page::query()->published()->whereIn('slug', $slugs('page', 'page'))->get()->keyBy('slug');
        $categories = Category::query()->active()->whereIn('slug', $slugs('category', 'category'))->get()->keyBy('slug');
        $hasLocations = null;

        $links = [];
        foreach ($blocks as $block) {
            $data = $block['data'] ?? [];
            $custom = self::text($data['label'] ?? null);
            switch ($block['type']) {
                case 'catalog':
                    $links[] = [$custom ?: __('Tienda'), route('catalog.index'), request()->routeIs('catalog.*')];
                    break;
                case 'locations':
                    $hasLocations ??= Location::query()->where('active', true)->exists();
                    if ($hasLocations) {
                        $links[] = [$custom ?: __('Sucursales'), route('locations.index'), request()->routeIs('locations.*')];
                    }
                    break;
                case 'help':
                    $links[] = [$custom ?: __('Ayuda'), route('help.index'), request()->routeIs('help.*')];
                    break;
                case 'support':
                    $links[] = [$custom ?: __('Soporte'), route('support.create'), request()->routeIs('support.*')];
                    break;
                case 'category':
                    if ($category = $categories[$data['category'] ?? ''] ?? null) {
                        $links[] = [$custom ?: $category->translate('name'), route('catalog.category', $category), request()->is('tienda/'.$category->slug)];
                    }
                    break;
                case 'page':
                    if ($page = $pages[$data['page'] ?? ''] ?? null) {
                        $links[] = [$custom ?: $page->translate('title'), route('pages.show', $page), request()->is('p/'.$page->slug)];
                    }
                    break;
                case 'pages':
                    foreach (Page::query()->published()->where('in_footer', true)->orderBy('sort')->get(['slug', 'title']) as $footerPage) {
                        $links[] = [$footerPage->translate('title'), route('pages.show', $footerPage), false];
                    }
                    break;
                case 'link':
                    if (! empty($data['url'])) {
                        $links[] = [$custom ?: $data['url'], $data['url'], false];
                    }
                    break;
            }
        }

        return $links;
    }

    /** Textos sueltos del pie (bloques "Texto del pie"). */
    public function notes(string $section = 'footer'): array
    {
        return array_values(array_filter(array_map(
            fn ($block) => $block['type'] === 'note' ? self::text($block['data']['text'] ?? null) : '',
            $this->visible($section),
        )));
    }

    /** Texto en el idioma actual, con el de respaldo si falta. */
    public static function text(mixed $value): string
    {
        if (! is_array($value)) {
            return (string) $value;
        }
        $text = $value[app()->getLocale()] ?? '';
        if ($text === '') {
            $text = $value[config('app.fallback_locale')] ?? '';
        }
        if ($text === '') {
            $text = (string) (collect($value)->first(fn ($item) => $item !== null && $item !== '') ?? '');
        }

        return (string) $text;
    }

    public static function imageUrl(?string $path): ?string
    {
        return $path ? asset('storage/'.$path) : null;
    }

    /**
     * Limpia lo que manda el editor: solo tipos y campos conocidos, textos con largo máximo, enlaces seguros
     * e imágenes subidas por el editor.
     *
     * @return list<array{type: string, visible: bool, data: array}>
     */
    public static function sanitize(string $section, mixed $blocks, array $locales): array
    {
        $clean = [];
        foreach (array_slice(is_array($blocks) ? array_values($blocks) : [], 0, self::MAX_BLOCKS) as $block) {
            $type = is_array($block) ? (string) ($block['type'] ?? '') : '';
            if (! isset(self::TYPES[$section][$type])) {
                continue;
            }
            $data = [];
            foreach (self::TYPES[$section][$type]['fields'] as $field => $kind) {
                $value = self::cleanField($kind, $block['data'][$field] ?? null, $locales);
                if ($value !== null && $value !== [] && $value !== '') {
                    $data[$field] = $value;
                }
            }
            $clean[] = ['type' => $type, 'visible' => filter_var($block['visible'] ?? true, FILTER_VALIDATE_BOOLEAN), 'data' => $data];
        }

        return $clean;
    }

    /** ¿Enlace aceptado? Rutas de la tienda (/algo) o páginas https. */
    public static function isSafeLink(string $url): bool
    {
        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//') && ! str_contains($url, '\\');
        }

        return str_starts_with(strtolower($url), 'https://') && filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    private static function cleanField(string $kind, mixed $value, array $locales): mixed
    {
        [$base, $a, $b] = array_pad(explode(':', $kind), 3, null);

        return match ($base) {
            'text', 'textarea' => is_array($value)
                ? array_filter(array_map(fn ($text) => mb_substr(trim(strip_tags((string) $text)), 0, $base === 'text' ? 160 : 2000), array_intersect_key($value, array_flip($locales))), fn ($text) => $text !== '')
                : null,
            'link' => is_string($value) && trim($value) !== '' && mb_strlen($value) <= 500 && self::isSafeLink(trim($value)) ? trim($value) : null,
            'image' => is_string($value) && preg_match('#^banners/[A-Za-z0-9]{32}\.webp$#', $value) && Storage::disk('public')->exists($value) ? $value : null,
            'number' => is_numeric($value) ? max((int) $a, min((int) $b, (int) $value)) : null,
            'select' => in_array($value, explode('|', (string) $a), true) ? $value : null,
            'page', 'category' => is_string($value) && preg_match('/^[a-z0-9-]{1,120}$/', $value) ? $value : null,
            default => null,
        };
    }
}
