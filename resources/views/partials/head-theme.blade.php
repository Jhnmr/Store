{{--
    Modo claro u oscuro. Se decide antes de dibujar la página para que no parpadee:
    lo elegido con el botón (guardado en el navegador) o, si no, lo que diga el sistema.
--}}
@php
    $themeSupport = $themeSupport ?? app(\App\Support\Theme::class);
    $colorScheme = $themeSupport->scheme();
@endphp
<meta name="color-scheme" content="{{ $colorScheme === 'auto' ? 'light dark' : $colorScheme }}">
<meta name="theme-color" content="{{ $themeSupport->primary() }}">
<script>
    (() => {
        const forced = @json($colorScheme);
        let scheme = forced;
        if (forced === 'auto') {
            let saved = null;
            try { saved = localStorage.getItem('color-scheme'); } catch {}
            scheme = saved === 'light' || saved === 'dark' ? saved : (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        }
        document.documentElement.dataset.bsTheme = scheme;
        document.documentElement.dataset.colorSchemeMode = forced;
    })();
</script>
