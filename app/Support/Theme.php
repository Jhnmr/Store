<?php

namespace App\Support;

/**
 * Convierte los ajustes de diseño en variables CSS seguras.
 * Solo se aceptan valores con formato válido para que un ajuste mal escrito
 * (o malintencionado) no pueda inyectar CSS o HTML en la página.
 */
class Theme
{
    public function __construct(private readonly Settings $settings) {}

    /** @return array<string, string> */
    public function variables(): array
    {
        $theme = $this->settings->group('theme');
        $defaults = (array) config('store.theme');

        $color = fn (string $key) => self::color($theme[$key] ?? null) ?? $defaults[$key];

        $primary = $color('primary_color');
        $secondary = $color('secondary_color');

        return [
            '--bs-primary' => $primary,
            '--bs-primary-rgb' => self::rgb($primary),
            '--bs-link-color' => $primary,
            '--bs-link-color-rgb' => self::rgb($primary),
            '--bs-link-hover-color' => $primary,
            '--bs-secondary' => $secondary,
            '--bs-secondary-rgb' => self::rgb($secondary),
            '--bs-border-radius' => self::length($theme['border_radius'] ?? null) ?? $defaults['border_radius'],
            '--bs-body-font-family' => self::font($theme['font_family'] ?? null) ?? $defaults['font_family'],
        ];
    }

    /**
     * Variables que solo aplican en modo claro (en modo oscuro se usan los fondos de Bootstrap).
     *
     * @return array<string, string>
     */
    public function lightVariables(): array
    {
        $theme = $this->settings->group('theme');
        $defaults = (array) config('store.theme');

        return [
            '--bs-body-bg' => self::color($theme['background_color'] ?? null) ?? $defaults['background_color'],
            '--bs-body-color' => self::color($theme['text_color'] ?? null) ?? $defaults['text_color'],
        ];
    }

    /**
     * En modo oscuro los enlaces usan el color principal aclarado, para que se lean sobre fondo oscuro.
     *
     * @return array<string, string>
     */
    public function darkVariables(): array
    {
        $link = self::mix($this->variables()['--bs-primary'], '#ffffff', 0.35);

        return [
            '--bs-link-color' => $link,
            '--bs-link-color-rgb' => self::rgb($link),
            '--bs-link-hover-color' => $link,
            '--bs-link-hover-color-rgb' => self::rgb($link),
        ];
    }

    public function css(): string
    {
        $block = fn (array $variables) => implode('', array_map(fn ($name, $value) => "{$name}: {$value};", array_keys($variables), $variables));

        return ':root{'.$block($this->variables()).'}'
            .':root:not([data-bs-theme=dark]){'.$block($this->lightVariables()).'}'
            .'[data-bs-theme=dark]{'.$block($this->darkVariables()).'}';
    }

    /** auto (según el navegador, con botón para cambiarlo), light (siempre claro) o dark (siempre oscuro). */
    public function scheme(): string
    {
        return self::colorScheme($this->settings->get('theme.color_scheme')) ?? (string) config('store.theme.color_scheme', 'auto');
    }

    /** Color de la barra del navegador en el celular y de la app instalada. */
    public function primary(): string
    {
        return $this->variables()['--bs-primary'];
    }

    public function background(): string
    {
        return $this->lightVariables()['--bs-body-bg'];
    }

    public static function colorScheme(mixed $value): ?string
    {
        return in_array($value, ['auto', 'light', 'dark'], true) ? $value : null;
    }

    /** Mezcla dos colores: $amount = 0 devuelve el primero; 1, el segundo. */
    public static function mix(string $hex, string $with, float $amount): string
    {
        $a = array_map('intval', explode(', ', self::rgb($hex)));
        $b = array_map('intval', explode(', ', self::rgb($with)));

        return '#'.implode('', array_map(fn ($x, $y) => str_pad(dechex((int) round($x + ($y - $x) * $amount)), 2, '0', STR_PAD_LEFT), $a, $b));
    }

    public static function color(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^#(?:[0-9a-fA-F]{3}){1,2}$/', $value) ? strtolower($value) : null;
    }

    public static function length(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{1,3}(?:\.\d{1,3})?(?:px|rem|em)$/', $value) ? $value : null;
    }

    public static function font(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[\w\s,"\'-]{1,200}$/u', $value) ? $value : null;
    }

    private static function rgb(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return implode(', ', array_map('hexdec', str_split($hex, 2)));
    }
}
