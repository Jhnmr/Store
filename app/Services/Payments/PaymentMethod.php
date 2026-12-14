<?php

namespace App\Services\Payments;

use App\Models\Country;
use App\Support\Settings;

/**
 * Una forma de pago. Su configuración (activo, países, instrucciones) se guarda en
 * los ajustes como "payments.{clave}.*" y se edita en el panel → Métodos de pago.
 * Para agregar uno nuevo se crea una clase que extienda esta y se lista en
 * config/store.php → payments.methods.
 */
abstract class PaymentMethod
{
    public function __construct(protected readonly Settings $settings) {}

    abstract public function key(): string;

    /** Nombre para el cliente, ya traducido. */
    abstract public function name(): string;

    /** Explicación corta para el panel. */
    abstract public function description(): string;

    /** El cliente debe subir una foto o PDF del pago. */
    /** Texto corto que ve el cliente al elegir la forma de pago. */
    public function checkoutHint(): string
    {
        return $this->requiresProof()
            ? __('Te mostramos los datos para pagar y luego subes tu comprobante.')
            : '';
    }

    public function requiresProof(): bool
    {
        return false;
    }

    /** Pasarela de pago en línea (tarjeta, PayPal...). */
    public function isGateway(): bool
    {
        return false;
    }

    /** Si falta algo para poder activarlo (credenciales, integración...). */
    public function isConfigured(): bool
    {
        return true;
    }

    public function isEnabled(): bool
    {
        return $this->isConfigured() && (bool) $this->setting('enabled', false);
    }

    /** @return list<string> Códigos de país; vacío = todos. */
    public function countries(): array
    {
        return array_values((array) $this->setting('countries', []));
    }

    public function isAvailableFor(Country $country): bool
    {
        $countries = $this->countries();

        return $this->isEnabled() && ($countries === [] || in_array($country->code, $countries, true));
    }

    /** Instrucciones para el cliente en su idioma (p. ej. cuentas bancarias). */
    public function instructions(?string $locale = null): ?string
    {
        $texts = (array) $this->setting('instructions', []);
        $locale ??= app()->getLocale();
        $text = $texts[$locale] ?? null;
        if ($text === null || $text === '') {
            $text = $texts[config('app.fallback_locale')] ?? null;
        }

        return $text !== null && $text !== '' ? (string) $text : null;
    }

    /** @return array<string, string> Instrucciones guardadas por idioma, sin respaldo. */
    public function storedInstructions(): array
    {
        return (array) $this->setting('instructions', []);
    }

    protected function setting(string $name, mixed $default = null): mixed
    {
        return $this->settings->get('payments.'.$this->key().'.'.$name, $default);
    }
}
