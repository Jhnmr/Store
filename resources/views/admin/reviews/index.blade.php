@extends('layouts.admin')

@section('title', __('Reseñas'))

@section('content')
<ul class="nav nav-pills small mb-3 gap-1">
    <li class="nav-item"><a href="{{ route('admin.reviews.index') }}" @class(['nav-link py-1', 'active' => ! $status])>{{ __('Todas') }}</a></li>
    @foreach ($statuses as $key => $label)
        <li class="nav-item"><a href="{{ route('admin.reviews.index', ['estado' => $key]) }}" @class(['nav-link py-1', 'active' => $status === $key])>{{ __($label) }} <span class="badge text-bg-light border">{{ $counts[$key] ?? 0 }}</span></a></li>
    @endforeach
</ul>

@forelse ($reviews as $review)
    <div class="card card-body mb-3">
        <div class="d-flex justify-content-between gap-2 flex-wrap">
            <div>
                <span class="text-warning" aria-label="{{ __(':rating de 5', ['rating' => $review->rating]) }}">{{ str_repeat('★', $review->rating) }}<span class="text-body-tertiary">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                <strong class="ms-1">{{ $review->title }}</strong>
                <div class="small text-body-secondary">
                    @if ($review->product)<a href="{{ route('catalog.product', $review->product) }}" target="_blank" rel="noopener">{{ $review->product->translate('name') }}</a>@endif
                    · {{ $review->user?->name }} · {{ $review->created_at->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y H:i') }}
                    @if ($review->verified_purchase) · <span class="text-success">{{ __('Compra verificada') }}</span>@endif
                </div>
            </div>
            <span class="badge text-bg-light border align-self-start">{{ $review->statusLabel() }}</span>
        </div>
        <p class="mt-2 mb-2" style="white-space: pre-line">{{ $review->body }}</p>
        <div class="d-flex gap-2">
            @if ($review->status !== 'approved')
                <form method="POST" action="{{ route('admin.reviews.update', $review) }}">@csrf @method('PUT')<input type="hidden" name="status" value="approved"><button class="btn btn-sm btn-success">{{ __('Publicar') }}</button></form>
            @endif
            @if ($review->status !== 'rejected')
                <form method="POST" action="{{ route('admin.reviews.update', $review) }}">@csrf @method('PUT')<input type="hidden" name="status" value="rejected"><button class="btn btn-sm btn-outline-secondary">{{ __('Rechazar') }}</button></form>
            @endif
            <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" data-confirm="{{ __('¿Borrar esta reseña?') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">{{ __('Borrar') }}</button></form>
        </div>
    </div>
@empty
    <p class="text-body-secondary">{{ __('No hay reseñas.') }}</p>
@endforelse
<div class="mt-3">{{ $reviews->links('pagination::bootstrap-5') }}</div>
@endsection
