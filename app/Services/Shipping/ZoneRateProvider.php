<?php

namespace App\Services\Shipping;

/** Envío a domicilio según la zona del departamento/provincia y el peso del pedido. */
class ZoneRateProvider implements ShippingProvider
{
    public function options(ShippingRequest $request): array
    {
        $zone = $request->region?->zone;
        if ($zone === null || ! $zone->active || $zone->country_id !== $request->country->id) {
            return [];
        }

        $rate = $zone->rateFor($request->weightGrams);
        if ($rate === null) {
            return [];
        }

        $free = $zone->free_over !== null && $request->subtotal >= (float) $zone->free_over;

        return [new ShippingOption(
            'zone:'.$zone->id,
            __('Envío a domicilio (:zone)', ['zone' => $zone->translate('name')]),
            $free ? 0.0 : (float) $rate->price,
            $rate->delivery_time,
        )];
    }
}
