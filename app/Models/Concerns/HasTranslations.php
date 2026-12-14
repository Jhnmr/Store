<?php

namespace App\Models\Concerns;

/**
 * Columnas JSON con un texto por idioma, p. ej. name = {"es": "Camisa", "en": "Shirt"}.
 * Si falta el idioma pedido se usa el de respaldo y luego el primero disponible.
 */
trait HasTranslations
{
    public function translate(string $attribute, ?string $locale = null): string
    {
        $values = $this->getAttribute($attribute);

        if (! is_array($values)) {
            return (string) $values;
        }

        $locale ??= app()->getLocale();

        $value = $values[$locale] ?? null;
        if ($value === null || $value === '') {
            $value = $values[config('app.fallback_locale')] ?? null;
        }
        if ($value === null || $value === '') {
            $value = collect($values)->first(fn ($text) => $text !== null && $text !== '');
        }

        return (string) $value;
    }

    /** Guarda los acentos tal cual (sin á) para que la búsqueda con LIKE funcione. */
    protected function asJson($value, $flags = 0)
    {
        return parent::asJson($value, $flags | JSON_UNESCAPED_UNICODE);
    }
}
