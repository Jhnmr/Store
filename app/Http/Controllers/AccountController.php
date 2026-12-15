<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Order;
use App\Models\QuoteRequest;
use App\Models\SupportTicket;
use App\Services\Catalog\ImageUploader;
use App\Services\Services\BookingAvailability;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __invoke(Request $request, BookingAvailability $availability): View
    {
        $user = $request->user();

        $bookings = Booking::query()->with('product')->where('user_id', $user->id)->latest('starts_at')->limit(20)->get();

        return view('account.index', [
            'user' => $user,
            'bookings' => $bookings,
            'cancellable' => $bookings->filter(fn (Booking $booking) => ServiceRequestController::customerCanCancel($booking, $availability))->pluck('id')->all(),
            'orders' => Order::query()->where('user_id', $user->id)->latest('id')->limit(20)->get(),
            'quotes' => QuoteRequest::query()->with('product')->where('user_id', $user->id)->latest('id')->limit(20)->get(),
            'wishlist' => $user->wishlistItems()->latest('id')
                ->whereHas('product', fn ($query) => $query->visible())
                ->with(['product.images', 'product.variants'])->get()->pluck('product'),
            'tickets' => SupportTicket::query()->where('user_id', $user->id)->orderByDesc('last_message_at')->limit(20)->get(),
            'stockAlerts' => $user->stockAlerts()->latest('id')->with('variant.product', 'variant.optionValues')->get()
                ->filter(fn ($alert) => $alert->variant?->product !== null),
        ]);
    }

    /** Foto de perfil: se recorta a 400 px y se guarda en WebP sin metadatos. */
    public function updateAvatar(Request $request, ImageUploader $images): RedirectResponse
    {
        $request->validate(['avatar' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120']], [], ['avatar' => __('foto de perfil')]);

        $user = $request->user();
        $old = $user->avatar_path;
        $user->forceFill(['avatar_path' => $images->store($request->file('avatar'), 'avatars', 400)])->save();
        $images->delete($old);

        return to_route('account')->with('status', __('Foto de perfil actualizada.'));
    }

    public function destroyAvatar(Request $request, ImageUploader $images): RedirectResponse
    {
        $user = $request->user();
        $images->delete($user->avatar_path);
        $user->forceFill(['avatar_path' => null])->save();

        return to_route('account')->with('status', __('Foto de perfil quitada.'));
    }
}
