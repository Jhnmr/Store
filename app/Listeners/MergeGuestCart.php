<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Shop\CartManager;
use Illuminate\Auth\Events\Login;

/** Une el carrito de invitado al de la cuenta cuando el cliente inicia sesión. */
class MergeGuestCart
{
    public function __construct(private readonly CartManager $carts) {}

    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            $this->carts->mergeGuestCart($event->user);
        }
    }
}
