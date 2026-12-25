// ExportDepo vitrine PWA servis çalışanı.
// Yalnızca offline.html önbelleğe alınır; diğer tüm GET istekleri ağdan (Network-Only) sunulur.
const CACHE_NAME = 'exportdepo-v1';
const OFFLINE_URL = '/offline.html';
const PRECACHE_URLS = [OFFLINE_URL];

// Kesinlikle önbelleğe alınmayacak (doğrudan ağdan geçirilecek) yol önekleri.
const NETWORK_ONLY_PREFIXES = ['/exportdepo', '/livewire', '/checkout', '/api'];

function isNetworkOnly(url) {
    try {
        const pathname = new URL(url).pathname;
        return NETWORK_ONLY_PREFIXES.some((prefix) => pathname.startsWith(prefix));
    } catch (error) {
        return false;
    }
}

self.addEventListener('install', (event) => {
    self.skipWaiting();
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE_URLS))
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
            )
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // GET dışındaki istekler ve ağa özel yollar: doğrudan ağdan (Network-Only).
    if (request.method !== 'GET' || isNetworkOnly(request.url)) {
        return;
    }

    // Sayfa gezinmesi: ağ hatası durumunda offline.html döndürülür.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    // Diğer GET istekleri: önbelleğe alınmaz, doğrudan ağdan sunulur.
    event.respondWith(fetch(request));
});
