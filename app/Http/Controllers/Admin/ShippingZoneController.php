<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Language;
use App\Models\Region;
use App\Models\ShippingRate;
use App\Models\ShippingZone;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Zonas de envío por país, sus departamentos/provincias y tarifas por peso. */
class ShippingZoneController extends Controller
{
    public const MAX_RATES = 6;

    /** always · cod (solo pago contra entrega) · never (opcional). */
    public const PROOF_RULES = ['always', 'cod', 'never'];

    public function index(Settings $settings): View
    {
        return view('admin.shipping.index', [
            'countries' => Country::query()->orderBy('sort')->get(),
            'zones' => ShippingZone::query()->with(['regions', 'rates'])->orderBy('sort')->orderBy('id')->get()->groupBy('country_id'),
            'unassigned' => Region::query()->whereNull('shipping_zone_id')->orderBy('sort')->get()->groupBy('country_id'),
            'pickup' => [
                'enabled' => (bool) $settings->get('shipping.pickup_enabled', true),
                'address' => $settings->get('shipping.pickup_address'),
            ],
            'delivery' => $settings->group('delivery'),
        ]);
    }

    public function create(Request $request): View
    {
        $country = Country::query()->findOrFail($request->integer('country'));

        return $this->form(new ShippingZone(['country_id' => $country->id, 'active' => true]));
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $country = Country::query()->findOrFail($request->integer('country_id'));
        $zone = new ShippingZone(['country_id' => $country->id]);
        $this->save($request, $zone);
        $logger->log('shipping_zone.created', 'Zona de envío creada', $zone);

        return to_route('admin.shipping.index')->with('status', __('Zona de envío guardada.'));
    }

    public function edit(ShippingZone $zone): View
    {
        return $this->form($zone);
    }

    public function update(Request $request, ShippingZone $zone, ActivityLogger $logger): RedirectResponse
    {
        $this->save($request, $zone);
        $logger->log('shipping_zone.updated', 'Zona de envío actualizada', $zone);

        return to_route('admin.shipping.index')->with('status', __('Zona de envío guardada.'));
    }

    public function destroy(ShippingZone $zone, ActivityLogger $logger): RedirectResponse
    {
        $logger->log('shipping_zone.deleted', 'Zona de envío eliminada', properties: ['name' => $zone->name]);
        $zone->delete();

        return to_route('admin.shipping.index')->with('status', __('Zona de envío eliminada.'));
    }

    public function pickup(Request $request, Settings $settings, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['pickup_address' => ['nullable', 'string', 'max:255']]);
        $values = [
            'shipping.pickup_enabled' => $request->boolean('pickup_enabled'),
            'shipping.pickup_address' => $data['pickup_address'] ?? null,
        ];
        $changes = SettingsController::changes($settings, $values);
        $settings->setMany($values);
        $logger->log('settings.updated', 'Retiro en tienda actualizado', properties: $changes);

        return to_route('admin.shipping.index')->with('status', __('Ajustes guardados.'));
    }

    /** Prueba de entrega que se pide al transportista y cuántos intentos se hacen antes de devolver el paquete. */
    public function delivery(Request $request, Settings $settings, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'photo_required' => ['required', Rule::in(self::PROOF_RULES)],
            'signature_required' => ['required', Rule::in(self::PROOF_RULES)],
            'max_attempts' => ['required', 'integer', 'between:1,5'],
        ]);
        $values = [
            'delivery.photo_required' => $data['photo_required'],
            'delivery.signature_required' => $data['signature_required'],
            'delivery.max_attempts' => (int) $data['max_attempts'],
        ];
        $changes = SettingsController::changes($settings, $values);
        $settings->setMany($values);
        $logger->log('settings.updated', 'Ajustes de entregas actualizados', properties: $changes);

        return to_route('admin.shipping.index')->with('status', __('Ajustes guardados.'));
    }

    private function form(ShippingZone $zone): View
    {
        $rates = $zone->exists ? $zone->rates->map(fn ($rate) => [
            'max_kg' => $rate->max_weight_grams === null ? '' : rtrim(rtrim(number_format($rate->max_weight_grams / 1000, 3, '.', ''), '0'), '.'),
            'price' => $rate->price,
            'delivery_time' => $rate->delivery_time,
        ])->all() : [];
        while (count($rates) < self::MAX_RATES) {
            $rates[] = ['max_kg' => '', 'price' => '', 'delivery_time' => ''];
        }

        return view('admin.shipping.form', [
            'zone' => $zone,
            'country' => Country::query()->findOrFail($zone->country_id),
            'languages' => Language::query()->orderBy('sort')->get(),
            'regions' => Region::query()->where('country_id', $zone->country_id)->with('zone')->orderBy('sort')->get(),
            'rates' => $rates,
        ]);
    }

    private function save(Request $request, ShippingZone $zone): void
    {
        $fallback = config('app.fallback_locale');

        $data = $request->validate([
            'name' => ['required', 'array'],
            'name.'.$fallback => ['required', 'string', 'max:80'],
            'name.*' => ['nullable', 'string', 'max:80'],
            'free_over' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'regions' => ['nullable', 'array'],
            'regions.*' => ['integer', Rule::exists('regions', 'id')->where('country_id', $zone->country_id)],
            'rates' => ['nullable', 'array', 'max:'.self::MAX_RATES],
            'rates.*.max_kg' => ['nullable', 'numeric', 'min:0.001', 'max:10000'],
            'rates.*.price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'rates.*.delivery_time' => ['nullable', 'string', 'max:40'],
        ]);

        $rates = [];
        $unlimited = 0;
        foreach (array_values($data['rates'] ?? []) as $index => $row) {
            $hasPrice = isset($row['price']) && $row['price'] !== '';
            if (! $hasPrice && ($row['max_kg'] ?? '') === '') {
                continue;
            }
            if (! $hasPrice) {
                throw ValidationException::withMessages(["rates.{$index}.price" => __('Cada tarifa necesita un precio.')]);
            }
            $max = ($row['max_kg'] ?? '') === '' ? null : (int) round((float) $row['max_kg'] * 1000);
            $unlimited += $max === null ? 1 : 0;
            $rates[] = ['max_weight_grams' => $max, 'price' => $row['price'], 'delivery_time' => $row['delivery_time'] ?? null];
        }
        if ($rates === []) {
            throw ValidationException::withMessages(['rates' => __('Agrega al menos una tarifa.')]);
        }
        if ($unlimited > 1 || count(array_unique(array_column($rates, 'max_weight_grams'))) !== count($rates)) {
            throw ValidationException::withMessages(['rates' => __('Hay dos tarifas con el mismo límite de peso.')]);
        }

        DB::transaction(function () use ($request, $zone, $data, $rates) {
            $zone->fill([
                'name' => array_filter($data['name']),
                'free_over' => $data['free_over'] ?? null,
                'sort' => $data['sort'] ?? 0,
                'active' => $request->boolean('active'),
            ])->save();

            ShippingRate::query()->where('shipping_zone_id', $zone->id)->delete();
            foreach ($rates as $rate) {
                $zone->rates()->create($rate);
            }

            // Un departamento/provincia pertenece a una sola zona: elegirlo aquí lo saca de la otra.
            Region::query()->where('shipping_zone_id', $zone->id)->whereNotIn('id', $data['regions'] ?? [])->update(['shipping_zone_id' => null]);
            Region::query()->whereIn('id', $data['regions'] ?? [])->update(['shipping_zone_id' => $zone->id]);
        });
    }
}
