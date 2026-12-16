// Service worker Warung Kangkin: mode pasang di HP + halaman luring.
// Halaman dan data (harga, stok, pesanan) SELALU diambil dari server, tidak disimpan di sini.
const CACHE = 'wk-v2';
const SHELL = ['/offline.html', '/icon.svg', '/icon-192.png'];

// Jalur dinamis yang TIDAK PERNAH boleh disimpan atau dijawab dari cache
// (Livewire memakai token CSRF; halaman transaksi memuat stok, harga, dan data pribadi).
const NEVER_CACHE = ['/livewire', '/checkout', '/pesanan', '/admin', '/webhooks', '/verifikasi-wa'];
const isDynamic = (pathname) => NEVER_CACHE.some((prefix) => pathname === prefix || pathname.startsWith(prefix + '/'));

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(SHELL)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key)))),
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;

    // Lewati service worker sepenuhnya untuk jalur dinamis: langsung ke jaringan
    if (isDynamic(new URL(request.url).pathname)) return;

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));
        return;
    }

    // Hanya aset statis: hasil build (nama unik per versi), ikon, dan halaman luring
    const url = new URL(request.url);
    const isStatic = url.pathname.startsWith('/build/') || SHELL.includes(url.pathname);
    if (url.origin === self.location.origin && isStatic) {
        event.respondWith(
            caches.match(request).then(
                (hit) =>
                    hit ||
                    fetch(request).then((response) => {
                        if (response.ok) {
                            const copy = response.clone();
                            caches.open(CACHE).then((cache) => cache.put(request, copy));
                        }
                        return response;
                    }),
            ),
        );
    }
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = event.notification.data?.url || '/pesanan';
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windows) => {
            const open = windows.find((client) => client.url === url);
            return open ? open.focus() : self.clients.openWindow(url);
        }),
    );
});