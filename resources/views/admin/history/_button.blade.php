{{-- Enlace "Historial" para las pantallas de edición. Uso: @include('admin.history._button', ['area' => 'product', 'id' => $product->id]) --}}
@php($historyCount = \App\Models\Revision::query()->where('area', $area)->where('subject_id', $id ?? null)->count())
@if ($historyCount > 0)
    <a href="{{ route('admin.history.index', array_filter(['area' => $area, 'id' => $id ?? null])) }}" class="btn btn-outline-secondary">
        {{ __('Historial') }} <span class="badge text-bg-light border">{{ $historyCount }}</span>
    </a>
@endif
