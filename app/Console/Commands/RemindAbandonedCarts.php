<?php

namespace App\Console\Commands;

use App\Services\Shop\CartReminders;
use Illuminate\Console\Command;

/** Manda los recordatorios de carritos abandonados que tocan ahora (si están activados en el panel). */
class RemindAbandonedCarts extends Command
{
    protected $signature = 'carts:remind';

    protected $description = 'Envía correos a clientes que dejaron productos en el carrito';

    public function handle(CartReminders $reminders): int
    {
        if (! $reminders->enabled()) {
            $this->line('Los recordatorios de carrito están desactivados.');

            return self::SUCCESS;
        }

        $sent = 0;
        foreach ($reminders->due() as $cart) {
            try {
                $sent += $reminders->send($cart) ? 1 : 0;
            } catch (\Throwable $e) {
                // Un correo que falla no detiene a los demás.
                report($e);
            }
        }
        $this->info("Recordatorios enviados: {$sent}");

        return self::SUCCESS;
    }
}
