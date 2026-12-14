<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Order;
use App\Models\QuoteRequest;
use App\Services\Services\BookingAvailability;
use Illuminate\Contracts\View\View;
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
        ]);
    }
}
