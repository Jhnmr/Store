<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AccountOrderController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id !== null && $order->user_id === $request->user()->id, 404);

        return view('account.order', ['order' => $order->load(['items', 'statusChanges', 'paymentProofs'])]);
    }
}
