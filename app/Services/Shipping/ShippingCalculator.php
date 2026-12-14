<?php

namespace App\Services\Shipping;

class ShippingCalculator
{
    /** @return list<ShippingOption> */
    public function options(ShippingRequest $request): array
    {
        $options = [];
        foreach ((array) config('store.shipping.providers', []) as $class) {
            /** @var ShippingProvider $provider */
            $provider = app($class);
            array_push($options, ...$provider->options($request));
        }

        return $options;
    }

    public function find(ShippingRequest $request, string $key): ?ShippingOption
    {
        foreach ($this->options($request) as $option) {
            if ($option->key === $key) {
                return $option;
            }
        }

        return null;
    }
}
