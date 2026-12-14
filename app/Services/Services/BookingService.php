<?php

namespace App\Services\Services;

use App\Models\Booking;
use App\Models\Product;
use App\Models\User;
use App\Support\Reference;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(private readonly BookingAvailability $availability) {}

    /**
     * Crea una reserva por confirmar. Un candado evita que dos clientes tomen el
     * mismo turno al mismo tiempo.
     *
     * @param  array{name: string, email: string, phone?: string|null, location?: string|null, customer_note?: string|null, locale: string}  $data
     *
     * @throws SlotUnavailableException
     */
    public function book(Product $product, CarbonImmutable $start, array $data, ?User $user = null): Booking
    {
        return Cache::lock('bookings:create', 10)->block(5, function () use ($product, $start, $data, $user) {
            return DB::transaction(function () use ($product, $start, $data, $user) {
                if (! $this->availability->isAvailable($product, $start)) {
                    throw new SlotUnavailableException('El turno ya no está disponible.');
                }

                return Booking::query()->create([
                    ...$data,
                    'reference' => Reference::unique('RES', Booking::class),
                    'product_id' => $product->id,
                    'user_id' => $user?->id,
                    'starts_at' => $start->utc(),
                    'ends_at' => $start->addMinutes((int) $product->duration_minutes)->utc(),
                    'price' => $product->price,
                    'status' => 'pending',
                ]);
            });
        });
    }
}
