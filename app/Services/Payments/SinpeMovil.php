<?php

namespace App\Services\Payments;

class SinpeMovil extends PaymentMethod
{
    public function key(): string
    {
        return 'sinpe_movil';
    }

    public function name(): string
    {
        return __('SINPE Móvil');
    }

    public function description(): string
    {
        return __('Pago al instante en Costa Rica a un número de teléfono. El cliente sube la captura del pago.');
    }

    public function requiresProof(): bool
    {
        return true;
    }
}
