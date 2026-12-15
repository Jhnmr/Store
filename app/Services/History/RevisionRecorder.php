<?php

namespace App\Services\History;

use App\Models\Category;
use App\Models\Coupon;
use App\Models\Location;
use App\Models\Page;
use App\Models\Product;
use App\Models\Revision;
use App\Models\Setting;
use App\Models\User;
use App\Services\Payments\PaymentRegistry;
use App\Support\Permissions;
use App\Support\Settings;
use App\Support\StoreLayout;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Historial de cambios: antes de guardar algo se anota cómo estaba, y desde el panel se puede volver
 * a cualquiera de esas versiones (lo que había justo antes de volver también queda guardado, así que
 * "volver" se puede deshacer).
 */
class RevisionRecorder
{
    /** Versiones que se guardan por cada producto, página o grupo de ajustes. */
    public const KEEP = 50;

    /**
     * Áreas con historial: modelo (o null para ajustes), permiso y nombre.
     *
     * @var array<string, array{0: class-string<Model>|null, 1: string, 2: string}>
     */
    public const AREAS = [
        'product' => [Product::class, Permissions::CATALOG_MANAGE, 'Producto'],
        'category' => [Category::class, Permissions::CATALOG_MANAGE, 'Categoría'],
        'page' => [Page::class, Permissions::CONTENT_MANAGE, 'Página'],
        'location' => [Location::class, Permissions::SETTINGS_MANAGE, 'Sucursal'],
        'coupon' => [Coupon::class, Permissions::SETTINGS_MANAGE, 'Cupón'],
        'settings' => [null, Permissions::SETTINGS_MANAGE, 'Ajustes de la tienda'],
        'theme' => [null, Permissions::SETTINGS_MANAGE, 'Diseño'],
        'payments' => [null, Permissions::SETTINGS_MANAGE, 'Métodos de pago'],
        'layout' => [null, Permissions::SETTINGS_MANAGE, 'Editor visual'],
        'template' => [null, Permissions::SETTINGS_MANAGE, 'Plantillas'],
        'carts' => [null, Permissions::SETTINGS_MANAGE, 'Recordatorios de carrito'],
        'backups' => [null, Permissions::BACKUPS_MANAGE, 'Copias de seguridad'],
    ];

    /** Revisión creada en esta petición (para ofrecer "Deshacer"). */
    private ?Revision $last = null;

    private ?int $restoringFrom = null;

    /** @var array<string, true> Lo ya anotado en esta petición: si un guardado toca el registro dos veces, cuenta como un cambio. */
    private array $seen = [];

    public function __construct(private readonly Settings $settings) {}

    public static function areaFor(Model $model): ?string
    {
        foreach (self::AREAS as $area => [$class]) {
            if ($class !== null && $model instanceof $class) {
                return $area;
            }
        }

        return null;
    }

    /** Llamado al actualizar un modelo con HasRevisions: guarda los campos como estaban si alguno cambió. */
    public function recordModel(Model $model): void
    {
        $area = self::areaFor($model);
        $fields = $model->revisionFields();
        if ($area === null || ! $model->isDirty($fields) || isset($this->seen[$area.':'.$model->getKey()])) {
            return;
        }
        $this->seen[$area.':'.$model->getKey()] = true;

        $data = [];
        foreach ($fields as $field) {
            $data[$field] = self::plain($model->getOriginal($field));
        }
        $this->store($area, $model->getKey(), $data, null);
    }

    /**
     * Antes de guardar ajustes: anota el valor anterior de las claves que van a cambiar.
     *
     * @param  array<string, mixed>  $newValues
     */
    public function recordSettings(string $area, array $newValues): void
    {
        $stored = $this->settings->all();
        $data = [];
        $removed = [];
        foreach ($newValues as $key => $value) {
            if (array_key_exists($key, $stored)) {
                if (json_encode($stored[$key]) !== json_encode($value)) {
                    $data[$key] = $stored[$key];
                }
            } elseif (json_encode($this->settings->get($key)) !== json_encode($value)) {
                $removed[] = $key; // estaba en el valor por defecto de config/store.php
            }
        }
        if ($data !== [] || $removed !== []) {
            $this->store($area, null, $data, $removed ?: null);
        }
    }

    /** Vuelve a la versión indicada. Devuelve las claves o campos que no se pudieron restaurar. */
    public function restore(Revision $revision): array
    {
        $skipped = [];
        $this->restoringFrom = $revision->id;
        unset($this->seen[$revision->area.':'.$revision->subject_id]);

        try {
            DB::transaction(function () use ($revision, &$skipped) {
                $model = $this->subject($revision);
                if ($model !== null) {
                    $data = $revision->data;
                    // Si la dirección web (o el código del cupón) ya la usa otro registro, se deja la actual.
                    foreach (['slug', 'code'] as $unique) {
                        if (isset($data[$unique]) && $model::query()->where($unique, $data[$unique])->whereKeyNot($model->getKey())->exists()) {
                            unset($data[$unique]);
                            $skipped[] = $unique;
                        }
                    }
                    if ($model instanceof Product && isset($data['category_id']) && ! Category::query()->whereKey($data['category_id'])->exists()) {
                        unset($data['category_id']);
                        $skipped[] = 'category_id';
                    }
                    if ($model instanceof Category && ! empty($data['parent_id']) && ! Category::query()->whereKey($data['parent_id'])->exists()) {
                        unset($data['parent_id']);
                        $skipped[] = 'parent_id';
                    }
                    $model->forceFill($data)->save();

                    return;
                }

                $this->recordSettings($revision->area, $revision->data + array_fill_keys($revision->removed ?? [], null));
                $this->settings->setMany($revision->data);
                if ($revision->removed) {
                    Setting::query()->whereIn('key', $revision->removed)->delete();
                    $this->settings->flush();
                }
            });
        } finally {
            $this->restoringFrom = null;
        }

        return $skipped;
    }

    /** El registro al que pertenece la versión (null en los ajustes o si se borró). */
    public function subject(Revision $revision): ?Model
    {
        $class = self::AREAS[$revision->area][0] ?? null;

        return $class === null ? null : $class::query()->find($revision->subject_id);
    }

    /** Valores actuales, para comparar con una versión. */
    public function current(Revision $revision): array
    {
        $keys = array_merge(array_keys($revision->data), $revision->removed ?? []);
        $model = $this->subject($revision);
        if ($model !== null) {
            return collect($keys)->mapWithKeys(fn ($field) => [$field => self::plain($model->getAttribute($field))])->all();
        }

        return collect($keys)->mapWithKeys(fn ($key) => [$key => $this->settings->get($key)])->all();
    }

    /** Valor de una versión: el guardado, o el de config/store.php si estaba en su valor por defecto. */
    public function valueIn(Revision $revision, string $key): mixed
    {
        return array_key_exists($key, $revision->data) ? $revision->data[$key] : config('store.'.$key);
    }

    public function canManage(?User $user, string $area): bool
    {
        return $user !== null && isset(self::AREAS[$area]) && $user->can(self::AREAS[$area][1]);
    }

    public function last(): ?Revision
    {
        return $this->last;
    }

    /** Nombre del campo o ajuste para mostrar. */
    public static function label(string $key): string
    {
        if (preg_match('/^payments\.([a-z_]+)\.(enabled|countries|instructions)$/', $key, $match)) {
            $method = app(PaymentRegistry::class)->find($match[1])?->name() ?? $match[1];
            $field = ['enabled' => __('Activo'), 'countries' => __('Países'), 'instructions' => __('Instrucciones')][$match[2]];

            return $method.' · '.$field;
        }

        return __(self::LABELS[$key] ?? $key);
    }

    public const LABELS = [
        'name' => 'Nombre', 'slug' => 'Dirección web', 'short_description' => 'Descripción corta', 'description' => 'Descripción',
        'price' => 'Precio', 'compare_at_price' => 'Precio antes de la oferta', 'category_id' => 'Categoría', 'brand' => 'Marca',
        'weight_grams' => 'Peso (gramos)', 'track_inventory' => 'Controlar inventario', 'active' => 'Activo', 'featured' => 'Destacado',
        'type' => 'Tipo', 'service_mode' => 'Modalidad', 'duration_minutes' => 'Duración (minutos)', 'title' => 'Título', 'body' => 'Contenido',
        'meta_description' => 'Descripción para buscadores', 'published' => 'Publicada', 'in_footer' => 'En el pie de página', 'sort' => 'Orden',
        'parent_id' => 'Categoría superior', 'address' => 'Dirección', 'city' => 'Ciudad', 'phone' => 'Teléfono', 'whatsapp' => 'WhatsApp',
        'email' => 'Correo', 'map_url' => 'Enlace de Google Maps', 'hours' => 'Horario', 'notes' => 'Indicaciones', 'code' => 'Código',
        'value' => 'Valor', 'min_subtotal' => 'Compra mínima', 'starts_at' => 'Desde', 'ends_at' => 'Hasta', 'max_uses' => 'Usos máximos',
        'max_uses_per_customer' => 'Usos por cliente', 'note' => 'Nota',
        'tagline' => 'Lema', 'business_type' => 'Tipo de negocio', 'contact.email' => 'Correo de contacto', 'contact.phone' => 'Teléfono',
        'contact.whatsapp' => 'WhatsApp', 'contact.address' => 'Dirección', 'show_base_equivalent' => 'Mostrar el precio en la moneda base',
        'reviews.enabled' => 'Reseñas activas', 'reviews.require_purchase' => 'Reseñas solo de compradores',
        'theme.primary_color' => 'Color principal', 'theme.secondary_color' => 'Color secundario', 'theme.background_color' => 'Color de fondo',
        'theme.text_color' => 'Color del texto', 'theme.border_radius' => 'Bordes redondeados', 'theme.font_family' => 'Tipo de letra',
        'theme.color_scheme' => 'Modo claro u oscuro', 'layout.home' => 'Bloques del inicio', 'layout.menu' => 'Menú',
        'layout.footer' => 'Pie de página',
        'cart_reminders.enabled' => 'Enviar recordatorios automáticamente', 'cart_reminders.first_hours' => 'Primer correo (horas)',
        'cart_reminders.second_hours' => 'Segundo correo (horas)', 'cart_reminders.coupon_code' => 'Cupón en el segundo correo',
        'backups.keep' => 'Copias a guardar', 'theme.logo' => 'Logo', 'theme.favicon' => 'Ícono de la pestaña',
    ];

    /** Texto corto para mostrar un valor guardado. */
    public static function display(mixed $value): string
    {
        if ($value === null || $value === '' || $value === []) {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? __('Sí') : __('No');
        }
        if (is_array($value) && array_is_list($value) && isset($value[0]['type'])) {
            // Bloques del editor visual: se nombran en orden, los ocultos entre paréntesis.
            $names = [];
            foreach ($value as $block) {
                $label = null;
                foreach (StoreLayout::TYPES as $types) {
                    $label ??= $types[$block['type']]['label'] ?? null;
                }
                $name = __($label ?? $block['type']);
                $names[] = ($block['visible'] ?? true) ? $name : '('.$name.')';
            }

            return Str::limit(implode(' · ', $names), 200);
        }
        if (is_array($value)) {
            $text = array_is_list($value)
                ? implode(', ', array_map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item), $value))
                : (string) ($value[app()->getLocale()] ?? $value[config('app.fallback_locale')] ?? json_encode($value, JSON_UNESCAPED_UNICODE));

            return Str::limit(strip_tags($text), 120);
        }

        return Str::limit(strip_tags((string) $value), 120);
    }

    private function store(string $area, mixed $subjectId, array $data, ?array $removed): void
    {
        $this->last = Revision::query()->create([
            'area' => $area,
            'subject_id' => $subjectId,
            'data' => $data,
            'removed' => $removed,
            'user_id' => Auth::id(),
            'restored_from_id' => $this->restoringFrom,
            'created_at' => now(),
        ]);

        // Solo las últimas versiones de cada cosa.
        $old = Revision::query()->where('area', $area)->where('subject_id', $subjectId)
            ->orderByDesc('id')->skip(self::KEEP)->take(1000)->pluck('id');
        if ($old->isNotEmpty()) {
            Revision::query()->whereIn('id', $old)->delete();
        }

        // Ofrece "Deshacer" en el aviso de la siguiente página (solo en el panel y si no se está restaurando).
        if ($this->restoringFrom === null && app()->bound('request') && request()->hasSession() && request()->routeIs('admin.*')) {
            request()->session()->flash('undo', $this->last->id);
        }
    }

    private static function plain(mixed $value): mixed
    {
        return $value instanceof CarbonInterface ? $value->toIso8601String() : $value;
    }
}
