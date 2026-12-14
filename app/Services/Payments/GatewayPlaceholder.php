<?php

namespace App\Services\Payments;

/**
 * Pasarela registrada pero sin conectar. Para activarla hace falta un contrato con
 * el proveedor y escribir su integración (cobro, confirmación y reembolsos) en una
 * clase propia; mientras tanto no se puede activar.
 */
abstract class GatewayPlaceholder extends PaymentMethod
{
    public function isGateway(): bool
    {
        return true;
    }

    public function isConfigured(): bool
    {
        return false;
    }

    public function checkoutHint(): string
    {
        return __('Pago con tarjeta en línea.');
    }

    public function description(): string
    {
        return __('Pago con tarjeta en línea. Requiere contrato con el proveedor y conectar su integración.');
    }
}
