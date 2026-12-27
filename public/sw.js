/* Only shows a page of our own when there is no connection. Panel pages are never kept on the phone. */
const CACHE = 'offline-1';
const PAGE = '/error.html';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.add(PAGE)));
    self.skipWaiting();
});

self.addEventListener('fetch', (event) => {
    if (event.request.mode === 'navigate') {
        event.respondWith(fetch(event.request).catch(offline));
    }
});

async function offline() {
    const words = {
        'Halaman ini tidak bisa dibuka': 'Tidak ada koneksi internet',
        'Alamatnya salah, atau server bermasalah.':
            'Periksa Wi-Fi atau paket datamu, lalu coba lagi.',
        '<a href="/">Ke beranda</a>': '<a href="">Coba lagi</a>',
    };
    const page = await caches.match(PAGE);
    let html = page ? await page.text() : 'Tidak ada koneksi internet';

    for (const [from, to] of Object.entries(words)) {
        html = html.replaceAll(from, to);
    }

    return new Response(html, {
        status: 503,
        headers: { 'Content-Type': 'text/html; charset=utf-8' },
    });
}
