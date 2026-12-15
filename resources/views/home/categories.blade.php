@if ($items->isNotEmpty())
    <section class="mb-5">
        <h2 class="h5 mb-3">{{ \App\Support\StoreLayout::text($data['title'] ?? null) ?: __('Categorías') }}</h2>
        <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-3">
            @foreach ($items as $category)
                <div class="col">
                    <a href="{{ route('catalog.category', $category) }}" class="card h-100 text-decoration-none text-body">
                        <div class="ratio ratio-4x3 bg-body-tertiary rounded-top overflow-hidden">
                            @if ($category->image)
                                <img src="{{ asset('storage/'.$category->image) }}" alt="" class="object-fit-cover" loading="lazy">
                            @endif
                        </div>
                        <div class="card-body py-2 small fw-semibold text-center">{{ $category->translate('name') }}</div>
                    </a>
                </div>
            @endforeach
        </div>
    </section>
@endif
