<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Database\QueryException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;

/**
 * Ajustes de la tienda guardados en la base de datos (nombre, contacto, diseño...).
 *
 * Los valores por defecto viven en config/store.php; lo que se guarda en la tabla
 * `settings` los sobrescribe. Así una tienda nueva funciona sin configurar nada y
 * cada instalación (zapatería, servicios...) cambia solo lo que necesita.
 */
class Settings
{
    private const CACHE_KEY = 'store.settings';

    /** @var array<string, mixed>|null */
    private ?array $loaded = null;

    /** @var array<string, mixed> Valores solo para esta petición (vista previa de una plantilla); no se guardan. */
    private array $overrides = [];

    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->overrides)) {
            return $this->overrides[$key];
        }

        $stored = $this->all();

        if (array_key_exists($key, $stored)) {
            return $stored[$key];
        }

        return config('store.'.$key, $default);
    }

    /**
     * Grupo completo con los valores por defecto combinados, p. ej. group('theme').
     *
     * @return array<string, mixed>
     */
    public function group(string $group): array
    {
        $values = (array) config('store.'.$group, []);

        foreach (array_merge($this->all(), $this->overrides) as $key => $value) {
            if (str_starts_with($key, $group.'.')) {
                Arr::set($values, substr($key, strlen($group) + 1), $value);
            }
        }

        return $values;
    }

    /**
     * Cambia valores solo para la petición actual, sin guardarlos (p. ej. para ver una plantilla).
     *
     * @param  array<string, mixed>  $values
     */
    public function override(array $values): void
    {
        $this->overrides = $values + $this->overrides;
    }

    public function clearOverrides(): void
    {
        $this->overrides = [];
    }

    public function set(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        $this->flush();
    }

    /** @param  array<string, mixed>  $values */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        $this->flush();
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        try {
            return $this->loaded = Cache::rememberForever(
                self::CACHE_KEY,
                fn () => Setting::query()->pluck('value', 'key')->all(),
            );
        } catch (QueryException) {
            // La tabla aún no existe (instalación sin migrar): se usan los valores por defecto.
            return $this->loaded = [];
        }
    }

    public function flush(): void
    {
        $this->loaded = null;
        Cache::forget(self::CACHE_KEY);
    }
}
