<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Coupon;
use App\Services\Currency\PriceFormatter;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::query()->withSum('redemptions', 'discount')->latest('id')->paginate(25),
        ]);
    }

    public function create(PriceFormatter $formatter): View
    {
        return view('admin.coupons.form', ['coupon' => new Coupon(['type' => 'percent', 'active' => true]), 'baseCode' => $formatter->baseCurrencyCode()]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $coupon = new Coupon;
        $this->save($request, $coupon);
        $logger->log('coupon.created', "Cupón {$coupon->code} creado", $coupon);

        return to_route('admin.coupons.index')->with('status', __('Cupón guardado.'));
    }

    public function edit(Coupon $coupon, PriceFormatter $formatter): View
    {
        return view('admin.coupons.form', [
            'coupon' => $coupon,
            'baseCode' => $formatter->baseCurrencyCode(),
            'redemptions' => $coupon->redemptions()->with('order')->latest('id')->limit(50)->get(),
        ]);
    }

    public function update(Request $request, Coupon $coupon, ActivityLogger $logger): RedirectResponse
    {
        $this->save($request, $coupon);
        $logger->log('coupon.updated', "Cupón {$coupon->code} actualizado", $coupon);

        return to_route('admin.coupons.index')->with('status', __('Cupón guardado.'));
    }

    /** Un cupón ya usado no se borra (los pedidos lo citan): se desactiva. */
    public function destroy(Coupon $coupon, ActivityLogger $logger): RedirectResponse
    {
        if ($coupon->redemptions()->exists()) {
            $coupon->update(['active' => false]);

            return to_route('admin.coupons.index')->with('status', __('El cupón ya se usó, así que lo desactivamos en lugar de borrarlo.'));
        }

        $logger->log('coupon.deleted', "Cupón {$coupon->code} borrado");
        $coupon->delete();

        return to_route('admin.coupons.index')->with('status', __('Cupón borrado.'));
    }

    private function save(Request $request, Coupon $coupon): void
    {
        $request->merge(['code' => Coupon::normalize((string) $request->input('code'))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('coupons', 'code')->ignore($coupon->id)],
            'type' => ['required', Rule::in(array_keys(Coupon::TYPES))],
            'value' => ['exclude_if:type,free_shipping', 'required', 'numeric', 'gt:0', ...($request->input('type') === 'percent' ? ['max:100'] : ['max:99999999'])],
            'min_subtotal' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'max_uses_per_customer' => ['nullable', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        // Las fechas se eligen en la zona horaria de la tienda: desde el inicio del primer día hasta el final del último.
        $tz = Booking::timezone();
        $data['starts_at'] = filled($data['starts_at'] ?? null) ? Carbon::parse($data['starts_at'], $tz)->startOfDay()->utc() : null;
        $data['ends_at'] = filled($data['ends_at'] ?? null) ? Carbon::parse($data['ends_at'], $tz)->endOfDay()->utc() : null;
        $data['value'] = $data['value'] ?? 0;
        $data['active'] = $request->boolean('active');

        $coupon->fill($data)->save();
    }
}
