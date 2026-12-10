/*
 * RF-51: service worker de la aplicación instalable (PWA).
 *
 * - Estilos, logos y fotos: se sirven desde la caché y se actualizan en segundo plano.
 * - Páginas: siempre se piden a internet (tienen datos de la cuenta y deben estar al día).
 *   Si no hay conexión, se muestra /offline.html.
 * - No se guardan en caché páginas con datos personales, PDF ni respuestas de la API.
 */
const VERSION = 'v1';
const CACHE = 'renta-equipos-' + VERSION;
const PRECARGA = ['/offline.html', '/img/marca/simbolo.svg', '/img/marca/nombre-claro.svg', '/img/marca/icono-192.png', '/favicon.ico'];
const ESTATICOS = /^\/(css|img|storage)\/|^\/favicon\.ico$/;

self.addEventListener('install', (evento) => {
    evento.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(PRECARGA)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (evento) => {
    evento.waitUntil(
        caches.keys()
            .then((nombres) => Promise.all(nombres.filter((n) => n !== CACHE).map((n) => caches.delete(n))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (evento) => {
    const pedido = evento.request;
    const url = new URL(pedido.url);

    if (pedido.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (pedido.mode === 'navigate') {
        evento.respondWith(fetch(pedido).catch(() => caches.match('/offline.html')));
        return;
    }

    if (ESTATICOS.test(url.pathname)) {
        evento.respondWith(desdeCache(pedido, url));
    }
});

/** Responde con la copia guardada (si hay) y la actualiza desde internet. */
async function desdeCache(pedido, url) {
    const cache = await caches.open(CACHE);
    const guardada = await cache.match(pedido);
    const deInternet = fetch(pedido).then(async (respuesta) => {
        if (respuesta.ok) {
            // app.css?v=123: al cambiar la versión se borran las copias viejas del mismo archivo
            for (const vieja of await cache.keys()) {
                if (new URL(vieja.url).pathname === url.pathname && vieja.url !== pedido.url) {
                    await cache.delete(vieja);
                }
            }
            await cache.put(pedido, respuesta.clone());
        }
        return respuesta;
    }).catch(() => guardada);

    return guardada || deInternet;
}
