{{--
    Registrasi PWA (service worker): SATU versi untuk semua layout.

    Aman dipakai di berbagai jenis jaringan/tunnel:
    - Kalau berkas /sw.js tidak benar-benar terkirim sebagai JavaScript
      (mis. halaman perantara jaringan yang mengembalikan HTML), registrasi
      DILEWATI tanpa error, dicoba lagi pada kunjungan berikutnya.
    - /admin/* dan /api/* tidak pernah di-cache (diatur di dalam sw.js).
--}}
<script>
    (function () {
        if (!('serviceWorker' in navigator)) return;

        function daftarkan() {
            fetch('/sw.js', { cache: 'no-store' })
                .then(function (r) {
                    var tipe = (r.headers.get('content-type') || '').toLowerCase();
                    if (!r.ok || tipe.indexOf('javascript') === -1) return;   // bukan berkas JS asli
                    return navigator.serviceWorker.register('/sw.js', { scope: '/' })
                        .then(function (reg) { reg.update(); });
                })
                .catch(function () { /* diabaikan: coba lagi kunjungan berikutnya */ });
        }

        window.addEventListener('load', daftarkan);
    })();
</script>
