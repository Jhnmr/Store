{{-- Corazón de lista de deseos. Variables: $product y opcionalmente $class. Invitados: lleva a iniciar sesión. --}}
@php
    $saved = auth()->check() && in_array($product->id, auth()->user()->wishlistProductIds(), true);
    $labelAdd = __('Guardar en mi lista de deseos');
    $labelRemove = __('Quitar de mi lista de deseos');
@endphp
@auth
    <form method="POST" action="{{ route('wishlist.toggle', $product) }}" data-wishlist class="{{ $class ?? '' }}">
        @csrf
        <button type="submit" @class(['btn btn-wishlist', 'is-saved' => $saved]) aria-pressed="{{ $saved ? 'true' : 'false' }}"
            aria-label="{{ $saved ? $labelRemove : $labelAdd }}" title="{{ $saved ? $labelRemove : $labelAdd }}"
            data-label-add="{{ $labelAdd }}" data-label-remove="{{ $labelRemove }}">
            <svg width="18" height="18" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 14.5S1.5 10.3 1.5 5.8A3.3 3.3 0 0 1 8 4.2a3.3 3.3 0 0 1 6.5 1.6c0 4.5-6.5 8.7-6.5 8.7z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>
        </button>
    </form>
@else
    <div class="{{ $class ?? '' }}"><a href="{{ route('login') }}" class="btn btn-wishlist" aria-label="{{ __('Inicia sesión para guardar en tu lista de deseos') }}" title="{{ __('Inicia sesión para guardar en tu lista de deseos') }}">
        <svg width="18" height="18" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 14.5S1.5 10.3 1.5 5.8A3.3 3.3 0 0 1 8 4.2a3.3 3.3 0 0 1 6.5 1.6c0 4.5-6.5 8.7-6.5 8.7z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>
    </a></div>
@endauth
