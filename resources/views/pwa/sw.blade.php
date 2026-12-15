{{-- Service worker de la app instalable. Se sirve como /sw.js (JavaScript, no HTML). --}}
// Versión: cambia con cada compilación de estilos y scripts, así el navegador actualiza la app sola.
const VERSION = @json($version);
const PAGES = 'tienda-paginas';
const ASSETS = 'tienda-recursos-' + VERSION;
const IMAGES = 'tienda-imagenes';
const OFFLINE_URL = @json($offlineUrl);
const PRECACHE = @json($precache);

// Páginas que se guardan para verlas sin internet. Nada personal (cuenta, carrito, pago, panel) se guarda.
const CACHEABLE_PAGES = [/^\/$/, /^\/tienda(\/[^/]+)?$/, /^\/producto\/[^/]+$/, /^\/p\/[^/]+$/];
const MAX_PAGES = 40;
const MAX_IMAGES = 120;

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const assets = await caches.open(ASSETS);
        await assets.addAll(PRECACHE);
        const pages = await caches.open(PAGES);
        await pages.add(new Request(OFFLINE_URL, { cache: 'reload' }));
        await self.skipWaiting();
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const names = await caches.keys();
        await Promise.all(names.filter((name) => name.startsWith('tienda-recursos-') && name !== ASSETS).map((name) => caches.delete(name)));
        await self.clients.claim();
    })());
});

const trim = async (cacheName, max) => {
    const cache = await caches.open(cacheName);
    const keys = await cache.keys();
    await Promise.all(keys.slice(0, Math.max(0, keys.length - max)).map((key) => cache.delete(key)));
};

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    // Estilos y scripts compilados: llevan un código único en el nombre, así que se sirven desde el dispositivo.
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(caches.match(request).then((cached) => cached || fetch(request).then(async (response) => {
            if (response.ok) (await caches.open(ASSETS)).put(request, response.clone());
            return response;
        })));
        return;
    }

    // Fotos de productos: primero las guardadas; se guardan las últimas vistas.
    if (url.pathname.startsWith('/storage/') && request.destination === 'image') {
        event.respondWith(caches.match(request).then((cached) => cached || fetch(request).then(async (response) => {
            if (response.ok) {
                (await caches.open(IMAGES)).put(request, response.clone());
                trim(IMAGES, MAX_IMAGES);
            }
            return response;
        })));
        return;
    }

    // Páginas: siempre se piden a la tienda (precios y stock al día); sin internet se muestra la copia guardada.
    if (request.mode === 'navigate') {
        // La vista previa (del editor visual o de una plantilla) nunca se guarda: no es lo publicado.
        const cacheable = !url.searchParams.has('vista-previa') && !url.searchParams.has('plantilla') && CACHEABLE_PAGES.some((pattern) => pattern.test(url.pathname));
        event.respondWith((async () => {
            try {
                const response = await fetch(request);
                if (cacheable && response.ok && response.type === 'basic') {
                    (await caches.open(PAGES)).put(request, response.clone());
                    trim(PAGES, MAX_PAGES);
                }
                return response;
            } catch {
                const cache = await caches.open(PAGES);
                return (cacheable && await cache.match(request, { ignoreSearch: false })) || await cache.match(OFFLINE_URL)
                    || new Response('Sin conexión', { status: 503, headers: { 'Content-Type': 'text/plain; charset=utf-8' } });
            }
        })());
    }
});

// Al cerrar sesión se borran las páginas guardadas, por si alguien más usa el dispositivo.
self.addEventListener('message', (event) => {
    if (event.data === 'clear-pages') event.waitUntil(caches.delete(PAGES));
});
