<?php

namespace App\Services\Shipping;

/**
 * Fuente de opciones de envío. Hoy: retiro en tienda y tarifas por zona y peso.
 * Una transportadora (por ejemplo, con cálculo por distancia) se conecta creando
 * otra clase con esta interfaz y agregándola en config/store.php → shipping.providers.
 */
interface ShippingProvider
{
    /** @return list<ShippingOption> */
    public function options(ShippingRequest $request): array;
}
