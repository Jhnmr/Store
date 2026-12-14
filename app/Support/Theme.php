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
            '--bs-body-bg' => $color('background_color'),
            '--bs-body-color' => $color('text_color'),
            '--bs-border-radius' => self::length($theme['border_radius'] ?? null) ?? $defaults['border_radius'],
            '--bs-body-font-family' => self::font($theme['font_family'] ?? null) ?? $defaults['font_family'],
        ];
    }

    public function css(): string
    {
        $lines = [];
        foreach ($this->variables() as $name => $value) {
            $lines[] = "{$name}: {$value};";
        }

        return ':root{'.implode('', $lines).'}';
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
