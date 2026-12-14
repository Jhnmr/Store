<?php

namespace App\Services\Shop;

use App\Models\Order;
use App\Models\User;
use App\Services\Catalog\InventoryService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderStatusService
{
    public function __construct(private readonly InventoryService $inventory) {}

    /** Cambia el estado si la transición está permitida. Al cancelar, devuelve el stock. */
    public function change(Order $order, string $status, ?string $note = null, ?User $user = null): void
    {
        if (! in_array($status, $order->allowedTransitions(), true)) {
            throw new InvalidArgumentException("No se puede pasar de {$order->status} a {$status}.");
        }

        DB::transaction(function () use ($order, $status, $note, $user) {
            $from = $order->status;

            if ($status === 'cancelled') {
                foreach ($order->items()->with('variant.product')->get() as $item) {
                    if ($item->variant && $item->variant->product?->track_inventory) {
                        $this->inventory->adjust($item->variant, $item->quantity, 'order_cancelled', $order->reference, $user);
                    }
                }
            }

            $changes = ['status' => $status];
            if ($status === 'paid' && $order->payment_status !== 'paid') {
                $changes += ['payment_status' => 'paid', 'paid_at' => now()];
            }
            $order->update($changes);
            $order->statusChanges()->create(['from_status' => $from, 'to_status' => $status, 'note' => $note, 'user_id' => $user?->id]);
        });
    }
}
