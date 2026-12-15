<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Booking;
use App\Models\Country;
use App\Models\Currency;
use App\Models\Language;
use App\Models\Order;
use App\Models\OvertimeEntry;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Services\Currency\PriceFormatter;
use App\Services\Reports\SalesReport;
use App\Services\Seller\AccountHealth;
use App\Support\Permissions;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Settings $settings, PriceFormatter $prices, AccountHealth $health): View
    {
        $user = $request->user();
        $checks = $health->checks($user);
        $pending = [];
        $sales = null;

        if ($user->can(Permissions::ORDERS_MANAGE)) {
            $pending[] = [__('Pedidos pendientes de pago'), Order::query()->where('status', 'pending')->count(), route('admin.orders.index', ['estado' => 'pending'])];
            $pending[] = [__('Comprobantes por revisar'), Order::query()->where('payment_status', 'under_review')->where('status', '!=', 'cancelled')->count(), route('admin.orders.index', ['pago' => 'under_review'])];
            $pending[] = [__('Pedidos pagados por preparar'), Order::query()->where('status', 'paid')->count(), route('admin.orders.index', ['estado' => 'paid'])];
            $pending[] = [__('Cotizaciones nuevas'), QuoteRequest::query()->where('status', 'new')->count(), route('admin.quotes.index')];
            $pending[] = [__('Reservas por confirmar'), Booking::query()->where('status', 'pending')->count(), route('admin.bookings.index')];
        }
        if ($user->can(Permissions::VIEW_ORDERS)) {
            $report = SalesReport::fromInput(null, null);
            $daily = $report->daily();
            $sales = [
                'summary' => $report->summary(),
                'daily' => $daily,
                'maxDaily' => max(array_column($daily, 'revenue') ?: [0]),
            ];
        }
        if ($user->can(Permissions::MANAGE_INVENTORY)) {
            $threshold = (int) $settings->get('inventory.low_stock_threshold', 3);
            $pending[] = [__('Variantes con poco stock'), ProductVariant::query()->where('active', true)->where('stock', '<=', $threshold)
                ->whereHas('product', fn ($query) => $query->where('track_inventory', true))->count(), route('admin.inventory.index', ['bajo' => 1])];
        }
        if ($user->can(Permissions::DELIVERIES_MANAGE)) {
            $pending[] = [__('Entregas asignadas a ti'), Order::query()->where('courier_id', $user->id)->whereIn('status', ['paid', 'preparing', 'shipped'])->count(), route('admin.deliveries.index')];
        }
        if ($user->can(Permissions::OVERTIME_APPROVE)) {
            $pending[] = [__('Horas extra por revisar'), OvertimeEntry::query()->where('status', 'pending')->count(), route('admin.overtime-review.index', ['estado' => 'pending'])];
        }
        if ($user->can(Permissions::CONTENT_MANAGE)) {
            $pending[] = [__('Reseñas por revisar'), ProductReview::query()->where('status', 'pending')->count(), route('admin.reviews.index', ['estado' => 'pending'])];
        }

        return view('admin.dashboard', [
            'checks' => $checks,
            'score' => $health->score($checks),
            'steps' => $health->setupSteps($user),
            'pending' => $pending,
            'sales' => $sales,
            'money' => fn ($amount) => $prices->display($amount, null),
            'stats' => [
                'customers' => User::role(Permissions::ROLE_CUSTOMER)->count(),
                'staff' => User::query()
                    ->whereHas('roles', fn ($query) => $query->where('name', '!=', Permissions::ROLE_CUSTOMER))
                    ->count(),
                'countries' => Country::query()->where('active', true)->count(),
                'languages' => Language::query()->where('active', true)->count(),
            ],
            'currencies' => Currency::query()->orderBy('code')->get(),
            'activity' => $request->user()->can(Permissions::ACTIVITY_VIEW)
                ? ActivityLog::query()->with('user')->latest('created_at')->limit(10)->get()
                : collect(),
        ]);
    }
}
