<?php

namespace App\Services\Payments;

use App\Models\Country;

class PaymentRegistry
{
    /** @var array<string, PaymentMethod>|null */
    private ?array $methods = null;

    /** @return array<string, PaymentMethod> */
    public function all(): array
    {
        if ($this->methods === null) {
            $this->methods = [];
            foreach ((array) config('store.payments.methods', []) as $class) {
                /** @var PaymentMethod $method */
                $method = app($class);
                $this->methods[$method->key()] = $method;
            }
        }

        return $this->methods;
    }

    public function find(?string $key): ?PaymentMethod
    {
        return $key === null ? null : ($this->all()[$key] ?? null);
    }

    /** @return array<string, PaymentMethod> */
    public function availableFor(Country $country): array
    {
        return array_filter($this->all(), fn (PaymentMethod $method) => $method->isAvailableFor($country));
    }
}
