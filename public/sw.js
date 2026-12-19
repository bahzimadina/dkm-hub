/* =====================================================================
 * DKM-HUB Service Worker
 * ---------------------------------------------------------------------
 * Prinsip: JANGAN pernah menyajikan data basi, dan JANGAN pernah
 * menyimpan halaman yang belum pasti dari aplikasi.
 *
 * - Dokumen/halaman  : network-first → selalu data terbaru; cache hanya
 *                      dipakai sebagai cadangan saat benar-benar offline.
 * - /api/* & /admin/*: selalu lewat jaringan, tidak pernah di-cache.
 * - Aset statis lokal: cache-first + pembaruan di latar (offline-friendly).
 * - Lintas origin    : (CDN, Google Fonts) dilewatkan, tidak di-cache.
 *
 * Naikkan VERSION setiap kali aturan cache berubah agar cache lama dibuang.
 * ===================================================================== */

const VERSION = 'v4';
const STATIC_CACHE = `dkm-static-${VERSION}`;
const PAGE_CACHE = `dkm-page-${VERSION}`;

/* Aset statis yang aman di-precache (TIDAK termasuk '/' — halaman selalu
   diambil dari jaringan supaya tidak pernah tersangkut halaman basi). */
const PRECACHE = [
  '/manifest.json',
  '/offline',
  '/icons/dkm-hub-logo.svg',
  '/icons/icon-192.png',
  '/icons/icon-512.png',
  '/icons/maskable-192.png',
  '/icons/maskable-512.png',
  '/icons/icon-maskable-512.png',
  '/icons/apple-touch-icon.png',
  '/fonts/inter.css',
  '/fonts/material-symbols.css',
  '/fonts/plus-jakarta-sans.css',
  '/fonts/noto-serif.css',
  '/fonts/amiri.css',
  '/vendor/alpinejs-3.13.3.min.js',
];

/* Pola aset statis lokal yang boleh di-cache. */
const STATIC_RE = /^\/(fonts|vendor|css|js|img|images|icons|build|assets|exports|storage)\//i;

const isHtml = (req) =>
  req.mode === 'navigate' || (req.headers.get('accept') || '').includes('text/html');

/* Halaman perantara jaringan (mis. peringatan browser ngrok free tier)
   mengembalikan HTML 200 + header Ngrok-Error-Code → JANGAN pernah disimpan. */
const isInterstitial = (res) => !!res.headers.get('ngrok-error-code');

/* Boleh disimpan sebagai berkas aset? */
const bolehSimpan = (res, tipeDiharapkan) => {
  if (!res || !res.ok || res.redirected || isInterstitial(res)) return false;
  const tipe = (res.headers.get('content-type') || '').toLowerCase();
  return tipeDiharapkan ? tipe.includes(tipeDiharapkan) : true;
};

/* --- install: simpan aset statis satu per satu (satu gagal ≠ batal semua) --- */
self.addEventListener('install', (event) => {
  event.waitUntil((async () => {
    const cache = await caches.open(STATIC_CACHE);
    await Promise.all(PRECACHE.map(async (url) => {
      try {
        const res = await fetch(new Request(url, { cache: 'reload' }));
        if (bolehSimpan(res)) await cache.put(url, res.clone());
      } catch (e) { /* satu berkas gagal ≠ batal semua */ }
    }));
    self.skipWaiting();
  })());
});

/* --- activate: buang cache versi lama, lalu hangatkan cache halaman aktif --- */
self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const keep = [STATIC_CACHE, PAGE_CACHE];
    const names = await caches.keys();
    await Promise.all(names.filter((n) => !keep.includes(n)).map((n) => caches.delete(n)));
    await self.clients.claim();

    /* Simpan halaman yang sedang dibuka supaya bisa dibuka lagi saat offline
       (halaman pertama tidak akan pernah tersimpan kalau tidak dihangatkan di sini). */
    try {
      const wins = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
      const cache = await caches.open(PAGE_CACHE);
      await Promise.all(wins.map(async (client) => {
        const path = new URL(client.url).pathname;
        if (path.startsWith('/admin') || path.startsWith('/api')) return;
        try {
          const res = await fetch(client.url, { cache: 'reload' });
          if (bolehSimpan(res, 'text/html')) await cache.put(client.url, res.clone());
        } catch (e) { /* diabaikan */ }
      }));
    } catch (e) { /* diabaikan */ }
  })());
});

/* --- fetch --- */
self.addEventListener('fetch', (event) => {
  const req = event.request;

  if (req.method !== 'GET') return;                        // jangan sentuh POST/PUT/DELETE
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;         // CDN/font pihak ketiga: lewat saja
  if (url.pathname.startsWith('/api/')) return;            // data live: selalu jaringan
  if (url.pathname.startsWith('/admin')) return;           // panel admin: selalu jaringan

  /* Halaman: network-first, cache hanya cadangan offline. */
  if (isHtml(req)) {
    event.respondWith((async () => {
      try {
        const res = await fetch(req);
        if (bolehSimpan(res, 'text/html')) {
          const copy = res.clone();
          caches.open(PAGE_CACHE).then((c) => c.put(req, copy)).catch(() => {});
        }
        return res;
      } catch (err) {
        const cached = (await caches.match(req)) || (await caches.match('/'));
        if (cached) return cached;
        const offlineFallback = await caches.match('/offline');
        if (offlineFallback) return offlineFallback;
        throw err;
      }
    })());
    return;
  }

  /* Aset statis: cache-first + perbarui di latar. */
  if (STATIC_RE.test(url.pathname)) {
    event.respondWith((async () => {
      const cached = await caches.match(req);
      const fromNet = fetch(req).then((res) => {
        if (bolehSimpan(res)) {
          const copy = res.clone();
          caches.open(STATIC_CACHE).then((c) => c.put(req, copy)).catch(() => {});
        }
        return res;
      }).catch(() => null);

      return cached || (await fromNet) || Response.error();
    })());
  }
});

/* --- pesan dari halaman (mis. tombol "perbarui aplikasi") --- */
self.addEventListener('message', (event) => {
  if (event.data === 'SKIP_WAITING') self.skipWaiting();
});

/* =====================================================================
 * Notifikasi push
 * ===================================================================== */
self.addEventListener('push', (event) => {
  let data = { title: 'DKM-HUB', body: 'Ada informasi baru dari Masjid Al-Hikmah PCV.', icon: '/icons/icon-192.png' };
  if (event.data) {
    try { data = event.data.json(); } catch (e) { data.body = event.data.text(); }
  }
  event.waitUntil(
    self.registration.showNotification(data.title, {
      body: data.body,
      icon: data.icon || '/icons/icon-192.png',
      badge: '/icons/icon-192.png',
      vibrate: [200, 100, 200],
      data: { url: data.url || '/' },
    })
  );
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  event.waitUntil(clients.openWindow(event.notification.data.url || '/'));
});
