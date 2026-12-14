<?php

namespace App\Services\Payments;

class CashOnDelivery extends PaymentMethod
{
    public function key(): string
    {
        return 'cash_on_delivery';
    }

    public function name(): string
    {
        return __('Pago contra entrega o al retirar');
    }

    public function checkoutHint(): string
    {
        return __('Pagas en efectivo al recibir o retirar tu pedido.');
    }

    public function description(): string
    {
        return __('El cliente paga en efectivo al recibir el pedido o al retirarlo. Lo marcas como pagado en el pedido.');
    }
}
