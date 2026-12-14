<?php

namespace App\Services\Payments;

class BankTransfer extends PaymentMethod
{
    public function key(): string
    {
        return 'bank_transfer';
    }

    public function name(): string
    {
        return __('Transferencia o depósito bancario');
    }

    public function description(): string
    {
        return __('El cliente transfiere a tu cuenta y sube el comprobante. Escribe tus cuentas en las instrucciones.');
    }

    public function requiresProof(): bool
    {
        return true;
    }
}
