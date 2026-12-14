<section class="mt-5" id="resenas">
    <h2 class="h5 mb-3">{{ __('Opiniones') }}
        @if ($reviewCount > 0)
            <span class="text-warning ms-2" aria-hidden="true">{{ str_repeat('★', (int) round($reviewAverage)) }}</span>
            <span class="small text-body-secondary">{{ __(':average de 5 · :count opiniones', ['average' => number_format($reviewAverage, 1), 'count' => $reviewCount]) }}</span>
        @endif
    </h2>

    @forelse ($reviews as $review)
        <div class="border-bottom pb-3 mb-3">
            <div><span class="text-warning" aria-label="{{ __(':rating de 5', ['rating' => $review->rating]) }}">{{ str_repeat('★', $review->rating) }}<span class="text-body-tertiary">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                @if ($review->title)<strong class="ms-1">{{ $review->title }}</strong>@endif</div>
            <div class="small text-body-secondary">{{ $review->authorName() }} · {{ $review->created_at->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y') }}
                @if ($review->verified_purchase) · <span class="text-success">{{ __('Compra verificada') }}</span>@endif</div>
            <p class="mb-0 mt-1" style="white-space: pre-line">{{ $review->body }}</p>
        </div>
    @empty
        <p class="text-body-secondary small">{{ __('Todavía no hay opiniones de este producto.') }}</p>
    @endforelse

    @if ($canReview)
        <form method="POST" action="{{ route('reviews.store', $product) }}" class="card card-body mt-3" style="max-width: 640px" novalidate>
            @csrf
            <h3 class="h6">{{ $ownReview ? __('Editar tu opinión') : __('Escribe tu opinión') }}</h3>
            @if ($ownReview)
                <p class="small text-body-secondary">{{ __('Estado de tu opinión: :status. Si la cambias, vuelve a revisión.', ['status' => $ownReview->statusLabel()]) }}</p>
            @endif
            <fieldset class="mb-3">
                <legend class="form-label fs-6">{{ __('Calificación') }}</legend>
                @for ($i = 5; $i >= 1; $i--)
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="rating" id="rating-{{ $i }}" value="{{ $i }}" @checked((int) old('rating', $ownReview?->rating ?? 5) === $i)>
                        <label class="form-check-label" for="rating-{{ $i }}">{{ $i }} ★</label>
                    </div>
                @endfor
                @error('rating', 'review')<div class="text-danger small">{{ $message }}</div>@enderror
            </fieldset>
            <x-field name="title" :label="__('Título (opcional)')" :value="$ownReview?->title" maxlength="120" bag="review" />
            <div class="mb-3">
                <label for="review-body" class="form-label">{{ __('Tu opinión') }}</label>
                <textarea id="review-body" name="body" rows="4" maxlength="2000" class="form-control @error('body', 'review') is-invalid @enderror">{{ old('body', $ownReview?->body) }}</textarea>
                @error('body', 'review')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            @error('review', 'review')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
            <div><button type="submit" class="btn btn-primary">{{ __('Enviar opinión') }}</button></div>
        </form>
    @elseif ($reviewsEnabled && ! auth()->check())
        <p class="small"><a href="{{ route('login') }}">{{ __('Inicia sesión') }}</a> {{ __('para opinar si compraste este producto.') }}</p>
    @endif
</section>
