<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Notifications\StaffAlert;
use App\Services\Catalog\ReviewPolicy;
use App\Support\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    /** Crea o edita la reseña del cliente; cada cambio vuelve a moderación. */
    public function store(Request $request, Product $product, ReviewPolicy $policy, Notifier $notifier): RedirectResponse
    {
        abort_unless($product->active, 404);
        $user = $request->user();
        if (! $policy->canReview($user, $product)) {
            return back()->withErrors(['review' => __('Solo pueden opinar los clientes que compraron este producto.')], 'review');
        }

        $data = $request->validateWithBag('review', [
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $product->reviews()->updateOrCreate(['user_id' => $user->id], $data + [
            'locale' => app()->getLocale(),
            'verified_purchase' => $policy->hasBought($user, $product),
            'status' => 'pending',
            'moderated_by' => null,
            'moderated_at' => null,
        ]);

        $notifier->staff(new StaffAlert(
            __('Nueva reseña de :product', ['product' => $product->translate('name')]),
            [str_repeat('★', (int) $data['rating']).' · '.$user->name],
            route('admin.reviews.index', ['estado' => 'pending']),
        ));

        return to_route('catalog.product', $product)->with('status', __('Gracias por tu opinión. La publicaremos después de revisarla.'));
    }
}
