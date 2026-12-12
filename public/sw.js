const CACHE_NAME = 'yans-tasks-offline-v1';

self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((key) => key !== CACHE_NAME)
                    .map((key) => caches.delete(key))
            )
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('message', (event) => {
    const data = event.data;
    if (!data || typeof data !== 'object') {
        return;
    }

    if (data.type === 'CLEAR_CACHE') {
        event.waitUntil(caches.delete(CACHE_NAME));
        return;
    }

    if (data.type === 'CACHE_TASK_PAGES' && Array.isArray(data.urls)) {
        event.waitUntil(cacheTaskPages(data.urls));
    }
});

async function cacheTaskPages(urls) {
    const cache = await caches.open(CACHE_NAME);

    for (const url of urls) {
        try {
            const response = await fetch(url, { credentials: 'same-origin' });
            if (response.ok && !response.redirected) {
                await cache.put(url, response.clone());
            }
        } catch {
            // Abaikan jika saat pre-cache koneksi terputus
        }
    }
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    // Cache-first untuk aset statis hasil build Vite & gambar logo
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/images/')) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }
                return fetch(request).then((networkResponse) => {
                    if (networkResponse.ok) {
                        const copy = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                    }
                    return networkResponse;
                });
            })
        );
        return;
    }

    // Network-first dengan fallback cache untuk halaman Tugas Divisi
    const isTaskPage =
        url.pathname === '/admin/tasks' ||
        (url.pathname.startsWith('/admin/tasks/') && !url.pathname.includes('offline-snapshot'));

    if (isTaskPage && (request.mode === 'navigate' || (request.headers.get('accept') || '').includes('text/html'))) {
        event.respondWith(
            fetch(request)
                .then((networkResponse) => {
                    if (networkResponse.ok && !networkResponse.redirected) {
                        const copy = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                    }
                    return networkResponse;
                })
                .catch(async () => {
                    const cached = await caches.match(request);
                    if (cached) {
                        return cached;
                    }
                    const fallback = await caches.match('/admin/tasks');
                    if (fallback) {
                        return fallback;
                    }
                    return new Response(
                        '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline</title></head><body style="font-family:sans-serif;padding:2rem;text-align:center;"><h2>Anda sedang offline</h2><p>Halaman tugas ini belum sempat tersimpan di cache perangkat. Buka menu Tugas Divisi saat ada sinyal terlebih dahulu.</p><a href="/admin/tasks">Kembali ke Daftar Tugas</a></body></html>',
                        { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
                    );
                })
        );
    }
});
