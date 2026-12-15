<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\WishlistItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Lista de deseos: el corazón de cada producto agrega o quita. */
class WishlistController extends Controller
{
    public function toggle(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        abort_unless($product->active && $product->category?->active, 404);
        $user = $request->user();

        $existing = WishlistItem::query()->where('user_id', $user->id)->where('product_id', $product->id)->first();
        if ($existing) {
            $existing->delete();
            $saved = false;
            $message = __('Quitado de tu lista de deseos.');
        } else {
            abort_if($user->wishlistItems()->count() >= 200, 422, __('Tu lista de deseos ya tiene 200 productos.'));
            WishlistItem::query()->create(['user_id' => $user->id, 'product_id' => $product->id]);
            $saved = true;
            $message = __('Guardado en tu lista de deseos.');
        }
        $user->forgetWishlistCache();

        if ($request->expectsJson()) {
            return response()->json(['saved' => $saved, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
