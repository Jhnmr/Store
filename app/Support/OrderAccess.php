<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;

/**
 * Quién puede ver un pedido fuera del panel: su dueño con cuenta, o quien lo hizo
 * como invitado (en su sesión) o abrió el enlace firmado que le llegó por correo.
 */
class OrderAccess
{
    private const SESSION_KEY = 'orders.access';

    public function __construct(private readonly Session $session) {}

    public function grant(Order $order): void
    {
        $references = (array) $this->session->get(self::SESSION_KEY, []);
        $references[] = $order->reference;
        $this->session->put(self::SESSION_KEY, array_values(array_unique(array_slice($references, -20))));
    }

    public function allows(Order $order): bool
    {
        if ($order->user_id !== null && $order->user_id === Auth::id()) {
            return true;
        }

        return in_array($order->reference, (array) $this->session->get(self::SESSION_KEY, []), true);
    }
}
