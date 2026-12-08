const CACHE_NAME = 'dasa-static-v2';
const OFFLINE_URL = '/offline.html';

const PRECACHE_URLS = [
    OFFLINE_URL,
    '/favicon.ico',
    '/site.webmanifest',
    '/images/dasa-ikon.svg',
    '/images/dasa-ikon-180.png',
    '/images/dasa-ikon-192.png',
    '/images/dasa-ikon-512.png',
    '/css/filament-dasawisma.css',
    '/css/filament-dasawisma-wisma.css',
    '/css/filament-dasawisma-komponen.css',
    '/js/wisma-panduan.js',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== CACHE_NAME)
                        .map((key) => caches.delete(key))
                )
            )
            .then(() => self.clients.claim())
    );
});

function isStaticAsset(pathname) {
    return (
        pathname.startsWith('/css/') ||
        pathname.startsWith('/js/') ||
        pathname.startsWith('/fonts/') ||
        pathname.startsWith('/images/') ||
        pathname === '/site.webmanifest'
    );
}

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin || url.pathname.startsWith('/livewire/')) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL))
        );

        return;
    }

    if (isStaticAsset(url.pathname)) {
        event.respondWith(
            caches.open(CACHE_NAME).then((cache) =>
                cache.match(request).then((cached) => {
                    const networkFetch = fetch(request)
                        .then((response) => {
                            if (response && response.ok) {
                                cache.put(request, response.clone());
                            }

                            return response;
                        })
                        .catch(() => cached);

                    return cached || networkFetch;
                })
            )
        );
    }
});
