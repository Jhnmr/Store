@extends('errors.layout')

@section('code', '')
@section('title', __('Estás sin conexión'))
@section('message', __('No hay internet en este momento y esta página no está guardada en tu dispositivo. Puedes volver a una página que ya visitaste o intentarlo de nuevo cuando vuelva la conexión.'))

@section('actions')
    <button type="button" class="btn btn-primary" onclick="location.reload()">{{ __('Intentar de nuevo') }}</button>
    <a href="{{ url('/') }}" class="btn btn-outline-secondary">{{ __('Ir al inicio') }}</a>
    <div class="w-100 mt-4 text-start" id="offline-pages" hidden>
        <h2 class="h6">{{ __('Páginas que puedes ver sin internet') }}</h2>
        <ul class="list-unstyled small mb-0"></ul>
    </div>
    <script>
        // Lista las páginas guardadas por la app para seguir navegando sin conexión.
        (async () => {
            if (!('caches' in window)) return;
            const cache = await caches.open('tienda-paginas');
            const pages = (await cache.keys()).map((request) => new URL(request.url)).filter((url) => url.origin === location.origin && url.pathname !== location.pathname).slice(0, 20);
            if (pages.length === 0) return;
            const box = document.getElementById('offline-pages');
            const list = box.querySelector('ul');
            for (const url of pages) {
                const response = await cache.match(url.href);
                // DOMParser crea un documento inerte: el título se lee como texto, sin ejecutar nada.
                const title = new DOMParser().parseFromString(await response.text(), 'text/html').title || url.pathname;
                const item = document.createElement('li');
                const link = document.createElement('a');
                link.href = url.href;
                link.textContent = title;
                item.append(link);
                list.append(item);
            }
            box.hidden = false;
        })();
    </script>
@endsection
