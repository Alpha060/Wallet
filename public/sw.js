const CACHE_NAME = 'aeropay-cache-v7';
const ASSETS = [
    '/app.css?v=12',
    '/app.js?v=8',
    '/images/aeropay-logo.png'
];

self.addEventListener('install', (e) => {
    self.skipWaiting();
    e.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(ASSETS).catch(() => {});
        })
    );
});

self.addEventListener('activate', (e) => {
    e.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (e) => {
    if (e.request.method !== 'GET') return;

    const url = new URL(e.request.url);
    // Never cache API responses or dynamic PHP pages in Service Worker
    if (url.pathname.startsWith('/api/') || e.request.mode === 'navigate') {
        return;
    }

    // Stale-while-revalidate for static assets (CSS, JS, images)
    e.respondWith(
        caches.match(e.request).then((cachedResponse) => {
            const networkFetch = fetch(e.request).then((response) => {
                if (response && response.status === 200 && response.type === 'basic') {
                    const responseClone = response.clone();
                    caches.open(CACHE_NAME).then((cache) => {
                        cache.put(e.request, responseClone);
                    });
                }
                return response;
            }).catch(() => cachedResponse);

            return cachedResponse || networkFetch;
        })
    );
});
