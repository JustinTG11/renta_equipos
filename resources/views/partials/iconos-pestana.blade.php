    <link rel="icon" href="{{ asset('img/marca/simbolo.svg') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="apple-touch-icon" href="{{ asset('img/marca/icono-celular.png') }}">
    <meta name="theme-color" content="#1b1446">
    {{-- RF-51: aplicación instalable (PWA). Cada empresa tiene su manifiesto. --}}
    <link rel="manifest" href="{{ ($empresaActual ?? null) ? route('manifest') : route('plataforma.manifest') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ $empresaActual->nombre ?? 'RentaEquipos' }}">
    <script>
        if ('serviceWorker' in navigator) {
            addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
        }
        // Botón "Instalar app": aparece solo cuando el navegador permite instalarla
        addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            const mostrar = () => document.querySelectorAll('[data-instalar]').forEach((b) => {
                b.hidden = false;
                b.onclick = async () => { e.prompt(); await e.userChoice; document.querySelectorAll('[data-instalar]').forEach((x) => x.hidden = true); };
            });
            document.readyState === 'loading' ? addEventListener('DOMContentLoaded', mostrar) : mostrar();
        });
    </script>
