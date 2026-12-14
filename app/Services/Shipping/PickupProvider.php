<?php

namespace App\Services\Shipping;

use App\Support\Settings;

class PickupProvider implements ShippingProvider
{
    public function __construct(private readonly Settings $settings) {}

    public function options(ShippingRequest $request): array
    {
        if (! $this->settings->get('shipping.pickup_enabled', true)) {
            return [];
        }

        $address = $this->settings->get('shipping.pickup_address') ?: $this->settings->get('contact.address');
        $label = $address ? __('Retiro en tienda (:address)', ['address' => $address]) : __('Retiro en tienda');

        return [new ShippingOption('pickup', $label, 0.0, needsAddress: false)];
    }
}
