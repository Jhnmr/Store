@if ($items->isNotEmpty())
    <section class="mb-5">
        <h2 class="h5 mb-3">{{ \App\Support\StoreLayout::text($data['title'] ?? null) ?: __('Nuestras sucursales') }}</h2>
        <div class="row g-3">
            @foreach ($items as $location)
                <div class="col-md-6 col-lg-4">
                    <div class="card card-body h-100">
                        <div class="fw-semibold">{{ $location->name }}</div>
                        <div class="small mb-2">{{ $location->address }}@if ($location->city), {{ $location->city }}@endif</div>
                        <div class="d-flex gap-2 mt-auto">
                            <a href="{{ $location->mapLink() }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">{{ __('Cómo llegar') }}</a>
                            @if ($whatsapp = $location->whatsappLink())
                                <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-sm btn-whatsapp">WhatsApp</a>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif
