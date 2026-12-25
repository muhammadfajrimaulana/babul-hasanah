/* Service Worker sederhana Portal Wali Santri Babul Hasanah */
const CACHE_NAME = 'babul-hasanah-v1';
const PRECACHE = [
    '/manifest.webmanifest',
    '/offline.html',
    '/assets/img/logo/logo.png',
    '/assets/img/pwa/icon-192.png',
    '/assets/img/pwa/icon-512.png',
    '/assets/img/pwa/icon-maskable-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE)).catch(() => {})
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key)))
        )
    );
    self.clients.claim();
});

function bisaDiCache(request) {
    if (request.method !== 'GET') return false;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return false;
    return (
        url.pathname.startsWith('/assets/') ||
        url.pathname.startsWith('/build/') ||
        /\.(css|js|png|jpg|jpeg|webp|svg|ico|woff2?)$/i.test(url.pathname)
    );
}

self.addEventListener('fetch', (event) => {
    const request = event.request;

    // Halaman: selalu jaringan lebih dulu; saat offline tampilkan halaman offline.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() =>
                caches.match('/offline.html').then((res) => res || new Response('Offline', { status: 503 }))
            )
        );
        return;
    }

    // Aset statis: cache lebih dulu lalu perbarui di latar belakang.
    if (bisaDiCache(request)) {
        event.respondWith(
            caches.match(request).then((cached) => {
                const fetching = fetch(request)
                    .then((response) => {
                        if (response && response.ok) {
                            const copy = response.clone();
                            caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                        }
                        return response;
                    })
                    .catch(() => cached);

                return cached || fetching;
            })
        );
    }
});
