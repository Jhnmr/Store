<?php

namespace App\Services\Seller;

use App\Models\Currency;
use App\Models\Order;
use App\Models\OvertimeEntry;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\QuoteRequest;
use App\Models\ShippingZone;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Payments\PaymentRegistry;
use App\Support\Permissions;
use App\Support\Settings;

/**
 * "Salud de la cuenta": revisa lo que puede hacer quedar mal a la tienda con sus clientes
 * (pedidos sin atender, consultas sin responder, productos sin stock o sin foto, copias viejas...)
 * y la lista de "primeros pasos" para dejar lista una tienda nueva.
 * Cada persona ve solo lo que su rol puede arreglar.
 */
class AccountHealth
{
    public function __construct(private readonly Settings $settings, private readonly PaymentRegistry $payments) {}

    /**
     * @return list<array{key: string, label: string, status: 'ok'|'warning'|'danger', detail: string, url: ?string}>
     */
    public function checks(User $user): array
    {
        $checks = [];
        $add = function (string $key, string $label, int $count, string $danger, string $detail, ?string $url) use (&$checks) {
            $checks[] = [
                'key' => $key,
                'label' => $label,
                'status' => $count === 0 ? 'ok' : $danger,
                'detail' => $count === 0 ? __('Todo al día') : $detail,
                'url' => $count === 0 ? null : $url,
            ];
        };

        if ($user->can(Permissions::ORDERS_MANAGE)) {
            $late = Order::query()->where('status', 'paid')->where('updated_at', '<', now()->subHours(48))->count();
            $add('orders_late', __('Pedidos pagados sin preparar (más de 48 horas)'), $late, 'danger',
                trans_choice(':count pedido espera|:count pedidos esperan', $late, ['count' => $late]), route('admin.orders.index', ['estado' => 'paid']));

            $proofs = Order::query()->where('payment_status', 'under_review')->where('status', '!=', 'cancelled')->where('updated_at', '<', now()->subHours(24))->count();
            $add('proofs_late', __('Comprobantes de pago sin revisar (más de 24 horas)'), $proofs, 'danger',
                trans_choice(':count comprobante espera|:count comprobantes esperan', $proofs, ['count' => $proofs]), route('admin.orders.index', ['pago' => 'under_review']));

            $quotes = QuoteRequest::query()->where('status', 'new')->where('created_at', '<', now()->subHours(48))->count();
            $add('quotes_late', __('Cotizaciones sin responder (más de 48 horas)'), $quotes, 'warning',
                trans_choice(':count cotización espera|:count cotizaciones esperan', $quotes, ['count' => $quotes]), route('admin.quotes.index'));
        }

        if ($user->can(Permissions::SUPPORT_MANAGE)) {
            $tickets = SupportTicket::query()->waitingOnStore()->where('last_message_at', '<', now()->subHours(24))->count();
            $add('support_late', __('Solicitudes de soporte sin responder (más de 24 horas)'), $tickets, 'danger',
                trans_choice(':count solicitud espera|:count solicitudes esperan', $tickets, ['count' => $tickets]), route('admin.support.index'));
        }

        if ($user->can(Permissions::CATALOG_MANAGE)) {
            $soldOut = Product::query()->where('active', true)->where('type', '!=', Product::TYPE_SERVICE)->where('track_inventory', true)
                ->whereDoesntHave('variants', fn ($query) => $query->where('active', true)->where('stock', '>', 0))->count();
            $add('sold_out', __('Productos agotados'), $soldOut, 'warning',
                trans_choice(':count producto sin stock|:count productos sin stock', $soldOut, ['count' => $soldOut]), route('admin.inventory.index', ['bajo' => 1]));

            $noPhoto = Product::query()->where('active', true)->whereDoesntHave('images')->count();
            $add('no_photo', __('Productos sin foto'), $noPhoto, 'warning',
                trans_choice(':count producto sin foto|:count productos sin foto', $noPhoto, ['count' => $noPhoto]), route('admin.products.index'));
        }

        if ($user->can(Permissions::CONTENT_MANAGE)) {
            $reviews = ProductReview::query()->where('status', 'pending')->where('created_at', '<', now()->subDays(3))->count();
            $add('reviews_late', __('Reseñas sin revisar (más de 3 días)'), $reviews, 'warning',
                trans_choice(':count reseña espera|:count reseñas esperan', $reviews, ['count' => $reviews]), route('admin.reviews.index', ['estado' => 'pending']));
        }

        if ($user->can(Permissions::DELIVERIES_MANAGE)) {
            $deliveries = Order::query()->where('courier_id', $user->id)->whereIn('status', ['paid', 'preparing', 'shipped'])
                ->where('courier_assigned_at', '<', now()->subHours(48))->count();
            $add('deliveries_late', __('Tus entregas asignadas hace más de 2 días'), $deliveries, 'warning',
                trans_choice(':count entrega pendiente|:count entregas pendientes', $deliveries, ['count' => $deliveries]), route('admin.deliveries.index'));
        }

        if ($user->can(Permissions::OVERTIME_APPROVE)) {
            $overtime = OvertimeEntry::query()->where('status', 'pending')->where('created_at', '<', now()->subDays(7))->count();
            $add('overtime_late', __('Horas extra sin revisar (más de 7 días)'), $overtime, 'warning',
                trans_choice(':count registro espera|:count registros esperan', $overtime, ['count' => $overtime]), route('admin.overtime-review.index', ['estado' => 'pending']));
        }

        if ($user->can(Permissions::RATES_MANAGE)) {
            $stale = Currency::query()->where('auto_update', true)->where(fn ($query) => $query->whereNull('rate_updated_at')
                ->orWhere('rate_updated_at', '<', now()->subDays(3)))->count();
            $add('rates_stale', __('Tipos de cambio sin actualizar (más de 3 días)'), $stale, 'warning',
                trans_choice(':count moneda desactualizada|:count monedas desactualizadas', $stale, ['count' => $stale]), route('admin.currencies.index'));
        }

        if ($user->can(Permissions::SETTINGS_MANAGE)) {
            $last = $this->lastBackupAt();
            $old = $last === null || $last < now()->subDays(2)->getTimestamp() ? 1 : 0;
            $checks[] = [
                'key' => 'backup',
                'label' => __('Copia de seguridad de los últimos 2 días'),
                'status' => $old ? 'danger' : 'ok',
                'detail' => $last === null ? __('Todavía no hay ninguna copia. Revisa que las tareas automáticas estén activas.')
                    : __('Última copia: :date', ['date' => date('d/m/Y H:i', $last)]),
                'url' => $user->can(Permissions::BACKUPS_MANAGE) ? route('admin.backups.index') : null,
            ];
        }

        return $checks;
    }

    /** Porcentaje de revisiones en verde (100 si todo está al día). */
    public function score(array $checks): int
    {
        if ($checks === []) {
            return 100;
        }
        $points = array_sum(array_map(fn ($check) => ['ok' => 2, 'warning' => 1, 'danger' => 0][$check['status']], $checks));

        return (int) round($points / (count($checks) * 2) * 100);
    }

    /**
     * Primeros pasos para dejar lista una tienda nueva (solo quien maneja los ajustes).
     *
     * @return list<array{label: string, done: bool, url: string}>
     */
    public function setupSteps(User $user): array
    {
        if (! $user->can(Permissions::SETTINGS_MANAGE)) {
            return [];
        }

        $hasPickup = (bool) $this->settings->get('shipping.pickup_enabled', true);

        return [
            ['label' => __('Ponle nombre a tu tienda'), 'done' => $this->settings->get('name') !== 'Mi Tienda', 'url' => route('admin.settings.edit')],
            ['label' => __('Sube tu logo y elige tus colores'), 'done' => (bool) $this->settings->get('theme.logo'), 'url' => route('admin.theme.edit')],
            ['label' => __('Escribe tu correo y WhatsApp de contacto'), 'done' => $this->settings->get('contact.email') !== 'contacto@example.com' && (bool) $this->settings->get('contact.whatsapp'), 'url' => route('admin.settings.edit')],
            ['label' => __('Activa al menos un método de pago'), 'done' => collect($this->payments->all())->contains(fn ($method) => $method->isEnabled()), 'url' => route('admin.payments.edit')],
            ['label' => __('Configura cómo entregas: envío o retiro en tienda'), 'done' => $hasPickup || ShippingZone::query()->where('active', true)->exists(), 'url' => route('admin.shipping.index')],
            ['label' => __('Publica tu primer producto o servicio'), 'done' => Product::query()->where('active', true)->exists(), 'url' => route('admin.products.create')],
            ['label' => __('Revisa tus términos, privacidad y devoluciones'), 'done' => Page::query()->whereColumn('updated_at', '>', 'created_at')->exists(), 'url' => route('admin.pages.index')],
        ];
    }

    private function lastBackupAt(): ?int
    {
        $files = glob(storage_path('app/backups/*.zip')) ?: [];
        $times = array_map('filemtime', $files);

        return $times === [] ? null : max($times);
    }
}
