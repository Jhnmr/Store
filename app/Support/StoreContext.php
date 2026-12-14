<?php

namespace App\Support;

use App\Models\Country;
use App\Models\Language;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * País e idioma que el visitante está usando ahora mismo.
 *
 * Orden de prioridad: lo que el visitante eligió (sesión) → el país marcado
 * como predeterminado → el primer país activo. El idioma sigue el mismo orden
 * y, si no hay elección, usa el idioma predeterminado del país.
 */
class StoreContext
{
    public const SESSION_COUNTRY = 'store.country';

    public const SESSION_LOCALE = 'store.locale';

    private ?Country $country = null;

    /** @var Collection<int, Country>|null */
    private ?Collection $countries = null;

    /** @var Collection<int, Language>|null */
    private ?Collection $languages = null;

    public function __construct(private readonly Session $session) {}

    /** @return Collection<int, Country> */
    public function countries(): Collection
    {
        return $this->countries ??= Country::query()->active()->with('currency')->get();
    }

    /** @return Collection<int, Language> */
    public function languages(): Collection
    {
        return $this->languages ??= Language::query()->active()->get();
    }

    public function country(): ?Country
    {
        if ($this->country !== null) {
            return $this->country;
        }

        $countries = $this->countries();
        $chosen = $this->session->get(self::SESSION_COUNTRY);

        return $this->country = $countries->firstWhere('code', $chosen)
            ?? $countries->firstWhere('is_default', true)
            ?? $countries->first();
    }

    public function locale(): string
    {
        $codes = $this->languages()->pluck('code');
        $chosen = $this->session->get(self::SESSION_LOCALE);

        if ($chosen !== null && $codes->contains($chosen)) {
            return $chosen;
        }

        $countryLocale = $this->country()?->default_locale;
        if ($countryLocale !== null && $codes->contains($countryLocale)) {
            return $countryLocale;
        }

        return $this->languages()->firstWhere('is_default', true)?->code
            ?? $codes->first()
            ?? config('app.locale');
    }

    public function chooseCountry(string $code): bool
    {
        if (! $this->countries()->contains('code', $code)) {
            return false;
        }

        $this->session->put(self::SESSION_COUNTRY, $code);
        $this->country = null;

        return true;
    }

    public function chooseLocale(string $code): bool
    {
        if (! $this->languages()->contains('code', $code)) {
            return false;
        }

        $this->session->put(self::SESSION_LOCALE, $code);

        return true;
    }
}
