@if ($image = \App\Support\StoreLayout::imageUrl($data['image'] ?? null))
    @php($alt = \App\Support\StoreLayout::text($data['alt'] ?? null))
    <section class="mb-5">
        @if (! empty($data['link']))<a href="{{ $data['link'] }}">@endif
        <img src="{{ $image }}" alt="{{ $alt }}" class="img-fluid w-100 rounded" loading="lazy">
        @if (! empty($data['link']))</a>@endif
    </section>
@endif
