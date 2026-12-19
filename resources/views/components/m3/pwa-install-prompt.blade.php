<!-- components/m3/pwa-install-prompt.blade.php -->
<aside x-data="pwaInstallPrompt()"
       x-show="showPrompt && !hiddenByScrollDepth"
       x-cloak
       x-transition:enter="transition ease-out duration-300"
       x-transition:enter-start="opacity-0 translate-y-6"
       x-transition:enter-end="opacity-100 translate-y-0"
       x-transition:leave="transition ease-in duration-200"
       x-transition:leave-start="opacity-100 translate-y-0"
       x-transition:leave-end="opacity-0 translate-y-6"
       role="region"
       aria-label="Pemasangan Aplikasi DKM Hub"
       class="fixed bottom-20 left-4 right-4 sm:left-auto sm:right-6 sm:max-w-sm z-50 bg-surface-container-lowest border border-outline-variant rounded-3xl p-4 sm:p-5 shadow-2xl">
    <div class="flex items-start gap-3.5">
        <img src="{{ asset('icons/icon-192.png') }}" 
             alt="Logo DKM Hub" 
             class="w-12 h-12 rounded-2xl object-cover border border-outline-variant/60 shadow-sm shrink-0">
        <div class="flex-1 min-w-0">
            <h3 class="text-sm font-bold text-on-surface leading-snug">Pasang Aplikasi DKM Hub</h3>
            <p class="text-xs text-on-surface-variant mt-1 leading-relaxed">
                Akses jadwal shalat dan layanan masjid langsung dari layar utama tanpa membuka browser.
            </p>
        </div>
        <button type="button" 
                @click="dismiss()" 
                class="w-11 h-11 min-w-[44px] min-h-[44px] -mr-2 -mt-2 text-on-surface-variant hover:text-on-surface rounded-full hover:bg-surface-container transition-colors flex items-center justify-center focus:outline-none focus:ring-2 focus:ring-primary cursor-pointer"
                aria-label="Tutup saran pemasangan">
            <span class="material-symbols-outlined text-[20px]">close</span>
        </button>
    </div>

    <div class="mt-4 pt-3 border-t border-outline-variant flex items-center justify-end gap-2.5">
        <button type="button" 
                @click="dismiss()" 
                class="min-h-[44px] px-4 py-2 rounded-full text-xs font-semibold text-on-surface-variant hover:bg-surface-container hover:text-on-surface transition-colors focus:outline-none focus:ring-2 focus:ring-outline cursor-pointer">
            Nanti Saja
        </button>
        <button type="button" 
                @click="installApp()" 
                class="min-h-[44px] px-5 py-2 rounded-full text-xs font-bold bg-primary text-on-primary hover:bg-primary-container transition-colors shadow-sm flex items-center gap-2 focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-2 cursor-pointer active:scale-95">
            <span class="material-symbols-outlined text-[18px]">download</span>
            <span>Pasang Sekarang</span>
        </button>
    </div>
</aside>

<script>
function pwaInstallPrompt() {
    return {
        showPrompt: false,
        deferredPrompt: null,
        hiddenByScrollDepth: false,

        init() {
            // Cek apakah baru saja ditolak dalam 7 hari terakhir
            const lastDismissed = localStorage.getItem('dkm_pwa_prompt_dismissed');
            if (lastDismissed) {
                const diffDays = (Date.now() - parseInt(lastDismissed, 10)) / (1000 * 60 * 60 * 24);
                if (diffDays < 7) {
                    return;
                }
            }

            // Tangkap event sebelum browser memunculkan mini-infobar bawaan
            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                this.deferredPrompt = e;
                // F-PWA-1 (audit UI): jangan langsung tampil di atas hero.
                // Di layar pendek (laptop kecil / browser tanpa fullscreen),
                // kartu ini dulu numpuk nutupin judul hero halaman utama.
                // Tunggu user mulai scroll (tanda sudah lewat hero) atau
                // maksimal 5 detik, baru tampilkan.
                this.scheduleShow();
            });

            // F-PWA-2 (audit produksi): kartu ini `position: fixed`, jadi
            // begitu muncul dia akan numpuk APAPUN konten yang kebetulan
            // discroll ke band bawah layar itu (terbukti nutupin heading
            // "Agenda & Dokumentasi" di breakpoint tablet). Sembunyikan
            // sementara (bukan dismiss permanen) begitu user scroll JAUH
            // dari atas halaman -- ini tandanya mereka lagi fokus baca
            // konten, bukan lagi di fase awal kunjungan. Muncul lagi kalau
            // scroll balik ke dekat atas.
            window.addEventListener('scroll', () => {
                this.hiddenByScrollDepth = window.scrollY > 900;
            }, { passive: true });

            // Sembunyikan jika sudah terpasang
            window.addEventListener('appinstalled', () => {
                this.showPrompt = false;
                this.deferredPrompt = null;
            });
        },

        scheduleShow() {
            if (this._shown) return;
            this._shown = true;
            const reveal = () => {
                if (this.deferredPrompt) this.showPrompt = true;
                window.removeEventListener('scroll', onScroll);
                clearTimeout(timer);
            };
            const onScroll = () => {
                if (window.scrollY > 120) reveal();
            };
            window.addEventListener('scroll', onScroll, { passive: true });
            const timer = setTimeout(reveal, 5000);
        },

        async installApp() {
            if (!this.deferredPrompt) {
                this.showPrompt = false;
                return;
            }
            this.deferredPrompt.prompt();
            const { outcome } = await this.deferredPrompt.userChoice;
            if (outcome === 'accepted') {
                this.showPrompt = false;
            }
            this.deferredPrompt = null;
        },

        dismiss() {
            this.showPrompt = false;
            localStorage.setItem('dkm_pwa_prompt_dismissed', Date.now().toString());
        }
    };
}
</script>
