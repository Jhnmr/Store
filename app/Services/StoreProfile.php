<?php

namespace App\Services;

use App\Models\Country;
use App\Models\Currency;
use App\Models\Language;
use App\Models\Page;
use App\Support\Settings;
use App\Support\Theme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use InvalidArgumentException;
use Throwable;

/**
 * Perfil de la tienda: todo lo que la define sin ser su catálogo ni sus clientes
 * (nombre, tipo de negocio, contacto, diseño con logo e ícono, países, monedas,
 * idiomas y páginas). Se exporta a un archivo JSON y se importa en otra instalación
 * para clonar la tienda y convertirla, por ejemplo, en una de zapatos o de servicios.
 *
 * Nunca incluye datos de pago (cuentas, SINPE) ni la moneda base, y al importar
 * cada valor se valida como si lo hubieran escrito en el panel.
 */
class StoreProfile
{
    public const FORMAT = 'store-profile';

    public const VERSION = 1;

    /** Ajustes que nunca salen ni entran con el perfil. */
    private const EXCLUDED_PREFIXES = ['payments.', 'base_currency', 'theme.logo', 'theme.favicon'];

    private const MAX_IMAGE_BYTES = 1024 * 1024;

    public function __construct(private readonly Settings $settings) {}

    /** @return array<string, mixed> */
    public function export(): array
    {
        $settings = collect($this->settings->all())
            ->reject(fn ($value, $key) => $this->excluded((string) $key))
            ->sortKeys()
            ->all();

        $assets = [];
        foreach (['logo', 'favicon'] as $name) {
            $path = $this->settings->get("theme.{$name}");
            if (is_string($path) && str_starts_with($path, 'storage/branding/') && Storage::disk('public')->exists(substr($path, 8))) {
                $assets[$name] = base64_encode(Storage::disk('public')->get(substr($path, 8)));
            }
        }

        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'exported_at' => now()->toIso8601String(),
            'settings' => $settings,
            'assets' => $assets,
            'currencies' => Currency::query()->orderBy('code')->get(['code', 'name', 'symbol', 'decimals', 'rate', 'auto_update'])->toArray(),
            'languages' => Language::query()->orderBy('sort')->get(['code', 'name', 'native_name', 'active', 'is_default', 'sort'])->toArray(),
            'countries' => Country::query()->with('currency:id,code')->orderBy('sort')->get()
                ->map(fn (Country $country) => [
                    'code' => $country->code, 'name' => $country->name, 'currency' => $country->currency?->code,
                    'default_locale' => $country->default_locale, 'timezone' => $country->timezone,
                    'tax_rate' => (float) $country->tax_rate, 'tax_name' => $country->tax_name,
                    'prices_include_tax' => (bool) $country->prices_include_tax, 'active' => (bool) $country->active,
                    'is_default' => (bool) $country->is_default, 'sort' => $country->sort,
                ])->all(),
            'pages' => Page::query()->orderBy('sort')->get(['slug', 'title', 'body', 'meta_description', 'published', 'in_footer', 'sort'])->toArray(),
        ];
    }

    /**
     * Aplica un perfil. Todo o nada: si algo no es válido, no se cambia nada.
     *
     * @return array{settings: int, currencies: int, languages: int, countries: int, pages: int}
     *
     * @throws InvalidArgumentException con un mensaje para mostrar
     */
    public function import(array $profile): array
    {
        if (($profile['format'] ?? null) !== self::FORMAT || ! is_int($profile['version'] ?? null) || $profile['version'] > self::VERSION) {
            throw new InvalidArgumentException(__('El archivo no es un perfil de tienda válido.'));
        }

        $settings = $this->cleanSettings((array) ($profile['settings'] ?? []));
        $currencies = $this->cleanCurrencies((array) ($profile['currencies'] ?? []));
        $languages = $this->cleanLanguages((array) ($profile['languages'] ?? []));
        $currencyCodes = array_merge(array_column($currencies, 'code'), Currency::query()->pluck('code')->all());
        $countries = $this->cleanCountries((array) ($profile['countries'] ?? []), $currencyCodes);
        $pages = $this->cleanPages((array) ($profile['pages'] ?? []));
        $images = [];
        foreach (['logo', 'favicon'] as $name) {
            if (isset($profile['assets'][$name])) {
                $images[$name] = $this->decodeImage($profile['assets'][$name], $name);
            }
        }

        DB::transaction(function () use ($settings, $currencies, $languages, $countries, $pages, $images) {
            foreach ($currencies as $row) {
                Currency::query()->updateOrCreate(['code' => $row['code']], $row);
            }
            foreach ($languages as $row) {
                Language::query()->updateOrCreate(['code' => $row['code']], $row);
            }
            if (collect($languages)->contains('is_default', true)) {
                $default = collect($languages)->firstWhere('is_default', true)['code'];
                Language::query()->where('code', '!=', $default)->update(['is_default' => false]);
            }
            foreach ($countries as $row) {
                $row['currency_id'] = Currency::query()->where('code', $row['currency'])->value('id');
                unset($row['currency']);
                Country::query()->updateOrCreate(['code' => $row['code']], $row);
            }
            if (collect($countries)->contains('is_default', true)) {
                $default = collect($countries)->firstWhere('is_default', true)['code'];
                Country::query()->where('code', '!=', $default)->update(['is_default' => false]);
            }
            foreach ($pages as $row) {
                Page::query()->updateOrCreate(['slug' => $row['slug']], $row);
            }

            foreach ($images as $name => [$binary, $extension]) {
                $old = $this->settings->get("theme.{$name}");
                $path = 'branding/'.Str::random(32).'.'.$extension;
                Storage::disk('public')->put($path, $binary);
                $settings["theme.{$name}"] = 'storage/'.$path;
                if (is_string($old) && str_starts_with($old, 'storage/branding/')) {
                    Storage::disk('public')->delete(substr($old, 8));
                }
            }

            $this->settings->setMany($settings);
        });

        return [
            'settings' => count($settings),
            'currencies' => count($currencies),
            'languages' => count($languages),
            'countries' => count($countries),
            'pages' => count($pages),
        ];
    }

    private function excluded(string $key): bool
    {
        foreach (self::EXCLUDED_PREFIXES as $prefix) {
            if (str_starts_with($key, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, mixed> */
    private function cleanSettings(array $values): array
    {
        $clean = [];
        foreach ($values as $key => $value) {
            $key = (string) $key;
            if ($this->excluded($key) || ! preg_match('/^[a-z][a-z0-9_]*(\.[a-z0-9_]+){0,3}$/', $key)) {
                continue;
            }

            if (str_ends_with($key, '_color')) {
                $value = Theme::color($value);
            } elseif ($key === 'theme.border_radius') {
                $value = Theme::length($value);
            } elseif ($key === 'theme.font_family') {
                $value = Theme::font($value);
            } elseif ($key === 'theme.color_scheme') {
                $value = Theme::colorScheme($value);
            } elseif ($key === 'bookings.timezone' && ! in_array($value, timezone_identifiers_list(), true)) {
                $value = null;
            } elseif (is_string($value)) {
                $value = Str::limit($value, 2000, '');
            } elseif (is_array($value)) {
                // Textos por idioma (p. ej. eslogan traducido): solo cadenas cortas.
                $value = collect($value)->filter(fn ($text, $locale) => is_string($locale) && strlen($locale) <= 10 && (is_string($text) || is_null($text)))
                    ->map(fn ($text) => $text === null ? null : Str::limit($text, 2000, ''))->all();
            } elseif (! is_bool($value) && ! is_int($value) && ! is_float($value) && $value !== null) {
                continue;
            }

            // Un valor de diseño inválido no se importa (se queda el que había).
            if ($value === null && str_starts_with($key, 'theme.')) {
                continue;
            }
            $clean[$key] = $value;
        }

        return $clean;
    }

    private function cleanCurrencies(array $rows): array
    {
        return collect($rows)->filter(fn ($row) => is_array($row) && is_string($row['code'] ?? null) && preg_match('/^[A-Z]{3}$/', $row['code']))
            ->map(fn ($row) => [
                'code' => $row['code'],
                'name' => Str::limit((string) ($row['name'] ?? $row['code']), 60, ''),
                'symbol' => Str::limit((string) ($row['symbol'] ?? $row['code']), 8, ''),
                'decimals' => max(0, min(4, (int) ($row['decimals'] ?? 2))),
                'rate' => max(0.000001, (float) ($row['rate'] ?? 1)),
                'auto_update' => (bool) ($row['auto_update'] ?? true),
            ])->values()->all();
    }

    private function cleanLanguages(array $rows): array
    {
        $available = array_map(fn ($file) => basename($file, '.json'), glob(lang_path('*.json')) ?: []);

        return collect($rows)->filter(fn ($row) => is_array($row) && in_array($row['code'] ?? null, $available, true))
            ->map(fn ($row) => [
                'code' => $row['code'],
                'name' => Str::limit((string) ($row['name'] ?? $row['code']), 60, ''),
                'native_name' => Str::limit((string) ($row['native_name'] ?? $row['code']), 60, ''),
                'active' => (bool) ($row['active'] ?? true),
                'is_default' => (bool) ($row['is_default'] ?? false),
                'sort' => max(0, min(9999, (int) ($row['sort'] ?? 0))),
            ])->values()->all();
    }

    private function cleanCountries(array $rows, array $currencyCodes): array
    {
        return collect($rows)
            ->filter(fn ($row) => is_array($row) && is_string($row['code'] ?? null) && preg_match('/^[A-Z]{2}$/', $row['code']) && in_array($row['currency'] ?? null, $currencyCodes, true))
            ->map(fn ($row) => [
                'code' => $row['code'],
                'name' => collect((array) ($row['name'] ?? []))->filter(fn ($text) => is_string($text))->map(fn ($text) => Str::limit($text, 80, ''))->all() ?: ['es' => $row['code']],
                'currency' => $row['currency'],
                'default_locale' => is_string($row['default_locale'] ?? null) ? Str::limit($row['default_locale'], 10, '') : 'es',
                'timezone' => in_array($row['timezone'] ?? null, timezone_identifiers_list(), true) ? $row['timezone'] : 'UTC',
                'tax_rate' => max(0, min(100, (float) ($row['tax_rate'] ?? 0))),
                'tax_name' => Str::limit((string) ($row['tax_name'] ?? 'IVA'), 20, ''),
                'prices_include_tax' => (bool) ($row['prices_include_tax'] ?? true),
                'active' => (bool) ($row['active'] ?? true),
                'is_default' => (bool) ($row['is_default'] ?? false),
                'sort' => max(0, min(9999, (int) ($row['sort'] ?? 0))),
            ])->values()->all();
    }

    private function cleanPages(array $rows): array
    {
        $texts = fn ($value, int $max) => collect(is_array($value) ? $value : [])
            ->filter(fn ($text, $locale) => is_string($locale) && is_string($text))
            ->map(fn ($text) => Str::limit($text, $max, ''))->all();

        return collect($rows)->filter(fn ($row) => is_array($row) && is_string($row['slug'] ?? null) && Str::slug($row['slug']) === $row['slug'] && strlen($row['slug']) <= 80)
            ->map(fn ($row) => [
                'slug' => $row['slug'],
                'title' => $texts($row['title'] ?? [], 120) ?: ['es' => $row['slug']],
                'body' => $texts($row['body'] ?? [], 50000) ?: ['es' => ''],
                'meta_description' => $texts($row['meta_description'] ?? [], 160) ?: null,
                'published' => (bool) ($row['published'] ?? false),
                'in_footer' => (bool) ($row['in_footer'] ?? false),
                'sort' => max(0, min(9999, (int) ($row['sort'] ?? 0))),
            ])->values()->all();
    }

    /**
     * El logo y el ícono se vuelven a codificar: lo que no sea una imagen real se rechaza.
     *
     * @return array{0: string, 1: string} binario y extensión
     */
    private function decodeImage(mixed $base64, string $name): array
    {
        $binary = is_string($base64) ? base64_decode($base64, true) : false;
        if ($binary === false || strlen($binary) > self::MAX_IMAGE_BYTES) {
            throw new InvalidArgumentException(__('El :image del perfil no es válido.', ['image' => $name === 'logo' ? __('logo') : __('ícono')]));
        }

        try {
            $image = (new ImageManager(new Driver))->decodeBinary($binary);
            $image->scaleDown($name === 'logo' ? 2000 : 512, $name === 'logo' ? 2000 : 512);

            return $name === 'favicon'
                ? [(string) $image->encodeUsingFileExtension('png'), 'png']
                : [(string) $image->encodeUsingFileExtension('webp', quality: 90), 'webp'];
        } catch (Throwable) {
            throw new InvalidArgumentException(__('El :image del perfil no es válido.', ['image' => $name === 'logo' ? __('logo') : __('ícono')]));
        }
    }
}
