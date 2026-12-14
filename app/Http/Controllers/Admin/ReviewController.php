<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('estado'), ProductReview::STATUSES) ? $request->query('estado') : null;

        return view('admin.reviews.index', [
            'reviews' => ProductReview::query()->with(['product', 'user'])
                ->when($status, fn ($query) => $query->where('status', $status))
                ->latest('id')->paginate(25)->withQueryString(),
            'status' => $status,
            'statuses' => ProductReview::STATUSES,
            'counts' => ProductReview::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function update(Request $request, ProductReview $review, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        $review->update($data + ['moderated_by' => $request->user()->id, 'moderated_at' => now()]);
        $logger->log('review.moderated', "Reseña #{$review->id}: {$data['status']}", $review);

        return back()->with('status', $data['status'] === 'approved' ? __('Reseña publicada.') : __('Reseña rechazada.'));
    }

    public function destroy(ProductReview $review, ActivityLogger $logger): RedirectResponse
    {
        $logger->log('review.deleted', "Reseña #{$review->id} borrada");
        $review->delete();

        return back()->with('status', __('Reseña borrada.'));
    }
}
