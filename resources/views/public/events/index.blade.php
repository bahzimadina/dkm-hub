@extends('layouts.portal')

@section('title', 'Kajian & Agenda DKM: DKM HUB')
@section('page_header')
    <nav class="pg-crumb" aria-label="Breadcrumb">
        <a href="/">Beranda</a>
        <span class="sep">/</span>
        <span>Agenda & Kegiatan</span>
    </nav>
    <h1 class="pg-title mt-1">Agenda & Kegiatan</h1>
    <p class="pg-sub">Jadwal kajian, kegiatan jemaah, dan agenda masjid yang akan datang.</p>
@endsection
@section('header_title', 'Agenda DKM')

@section('content')
<div class="pg-wrap">
<div class="px-4 py-4 space-y-6">
    <!-- Header -->
    <div class="flex items-start justify-between">
        <div>
            <h1 class="text-xl font-extrabold text-on-surface tracking-tight">Kajian &amp; Agenda DKM</h1>
            <p class="text-[11px] text-on-surface-variant mt-1">Jadwal majelis taklim &amp; kegiatan Masjid Al-Hikmah PCV</p>
        </div>
        <div class="w-10 h-10 rounded-xl bg-primary-container text-primary flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined">calendar_month</span>
        </div>
    </div>

    <!-- ===== Agenda Nyata (data masjid) ===== -->
    <!-- Ditambahkan 2026-09-28: halaman ini sempat kehilangan daftar agenda -->
    <!-- (hanya kartu statis), padahal controller sudah mengirim $items. -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-extrabold text-on-surface flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[18px]">event_upcoming</span>
                Agenda Terbaru
            </h2>
            <span class="px-2.5 py-1 bg-primary-container text-on-primary-container rounded-full text-[10px] font-bold">
                {{ count($items ?? []) }} kegiatan
            </span>
        </div>

        <div class="space-y-4">
            @forelse ($items ?? [] as $agenda)
                <div class="bg-white rounded-3xl p-5 shadow-card border border-slate-100">
                    <h3 class="font-bold text-on-surface mb-2">{{ $agenda['title'] ?? 'Kegiatan Masjid' }}</h3>

                    <div class="flex flex-wrap gap-2 mb-4">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-secondary-container text-on-secondary-container rounded-md text-[10px] font-bold">
                            <span class="material-symbols-outlined text-[12px]">sell</span>
                            {{ $agenda['label'] ?? ($agenda['category'] ?? 'Kegiatan') }}
                        </span>
                        @if (!empty($agenda['date']))
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-surface text-on-surface-variant border border-slate-100 rounded-md text-[10px] font-bold">
                                <span class="material-symbols-outlined text-[12px]">event</span>
                                {{ \Illuminate\Support\Carbon::parse($agenda['date'])->translatedFormat('d M Y') }}
                            </span>
                        @endif
                    </div>

                    <div class="space-y-1.5 mb-4">
                        @if (!empty($agenda['time']))
                            <div class="flex items-center gap-2 text-[11px] text-on-surface-variant">
                                <span class="material-symbols-outlined text-[14px]">schedule</span>
                                <span>{{ $agenda['time'] }}</span>
                            </div>
                        @endif
                        <div class="flex items-center gap-2 text-[11px] text-on-surface-variant">
                            <span class="material-symbols-outlined text-[14px]">location_on</span>
                            <span>{{ $agenda['lokasi'] ?? 'Masjid Al-Hikmah PCV' }}</span>
                        </div>
                    </div>

                    @if (!empty($agenda['summary']))
                        <p class="text-[11px] text-on-surface-variant leading-relaxed mb-4">{{ $agenda['summary'] }}</p>
                    @endif

                    @if (($agenda['type'] ?? '') === 'event' && !empty($agenda['slug']))
                        <a href="{{ route('public.events.show', $agenda['slug']) }}"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-on-primary-container hover:text-on-primary-container">
                            Lihat detail
                            <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                        </a>
                    @endif
                </div>
            @empty
                <x-m3.keadaan-kosong judul="Belum ada agenda" penjelasan="Belum ada agenda atau kegiatan yang dijadwalkan saat ini." ikon="event_busy">
                    <x-m3.tombol jenis="kedua" href="{{ route('public.events.index') }}" ikon="refresh">Muat ulang</x-m3.tombol>
                </x-m3.keadaan-kosong>
            @endforelse
        </div>
    </div>

    <!-- Notification Settings -->
    <div class="bg-white rounded-3xl p-5 shadow-card border border-slate-100">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-primary-container text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined">notifications_active</span>
                </div>
                <div>
                    <h3 class="font-bold text-on-surface text-sm">Notifikasi &amp; Pengingat</h3>
                    <p class="text-[11px] text-on-surface-variant">Atur pengingat sholat dan jadwal kajian</p>
                </div>
            </div>
            <span id="notif-status-badge" class="px-2 py-1 bg-surface-container-low text-on-surface-variant rounded-full text-[10px] font-bold uppercase">Belum Aktif</span>
        </div>

        <div id="notif-info-box" class="bg-secondary-container border border-secondary-container rounded-xl p-3 mb-4 flex gap-2">
            <span class="material-symbols-outlined text-secondary text-sm shrink-0">info</span>
            <p class="text-[11px] text-on-secondary-container">Ketuk <strong>Aktifkan Notifikasi</strong> untuk mendaftar push browser</p>
        </div>

        <div class="space-y-3 mb-5">
            <label class="flex items-center justify-between p-3 border border-slate-100 rounded-xl cursor-pointer">
                <div>
                    <p class="text-xs font-bold text-on-surface">Pengingat Adzan</p>
                    <p class="text-[11px] text-on-surface-variant mt-0.5">Pemberitahuan saat masuk waktu sholat 5 waktu</p>
                </div>
                <input id="toggle-adzan" type="checkbox" checked class="w-5 h-5 rounded text-primary focus:ring-primary border-outline-variant">
            </label>
            <label class="flex items-center justify-between p-3 border border-slate-100 rounded-xl cursor-pointer">
                <div>
                    <p class="text-xs font-bold text-on-surface">Pengingat Kajian</p>
                    <p class="text-[11px] text-on-surface-variant mt-0.5">Pemberitahuan agenda kajian &amp; majelis taklim</p>
                </div>
                <input id="toggle-kajian" type="checkbox" checked class="w-5 h-5 rounded text-primary focus:ring-primary border-outline-variant">
            </label>
        </div>

        <button id="btn-notif-toggle"
            class="w-full bg-primary hover:bg-primary-container text-on-primary hover:text-on-primary-container py-3 rounded-xl text-xs font-bold flex items-center justify-center gap-2 transition-colors">
            <span class="material-symbols-outlined text-[18px]">notifications_active</span>
            <span id="btn-notif-label">Aktifkan Notifikasi</span>
        </button>
    </div>

    <!-- Kajian Rutin -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-extrabold text-on-surface flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[18px]">co_present</span>
                Kajian Rutin
            </h2>
            <span class="px-2.5 py-1 bg-secondary-container text-on-secondary-container rounded-full text-[10px] font-bold">Majelis Taklim</span>
        </div>

        <div class="space-y-4">
            <!-- Card 1 -->
            <div class="bg-white rounded-3xl p-5 shadow-card border border-slate-100">
                <h3 class="font-bold text-on-surface mb-2">Kajian Kitab (Riyadhus Shalihin)</h3>
                <div class="flex flex-wrap gap-2 mb-4">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-secondary-container text-on-secondary-container rounded-md text-[10px] font-bold">
                        <span class="material-symbols-outlined text-[12px]">person</span>
                        Pemateri sesuai jadwal
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-surface text-on-surface-variant border border-slate-100 rounded-md text-[10px] font-bold">
                        <span class="material-symbols-outlined text-[12px]">event</span>
                        minggu 1 &amp; 3
                    </span>
                </div>
                <div class="space-y-1.5 mb-5">
                    <div class="flex items-center gap-2 text-[11px] text-on-surface-variant">
                        <span class="material-symbols-outlined text-[14px]">schedule</span>
                        <span>Sabtu ba'da Maghrib</span>
                    </div>
                    <div class="flex items-center gap-2 text-[11px] text-on-surface-variant">
                        <span class="material-symbols-outlined text-[14px]">location_on</span>
                        <span>Masjid Al-Hikmah PCV</span>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button onclick="openCalendarModal('Kajian Kitab Riyadhus Shalihin','Sabtu ba\'da Maghrib di Masjid Al-Hikmah PCV','Masjid Al-Hikmah PCV')"
                        class="flex-1 bg-primary hover:bg-primary-container text-on-primary hover:text-on-primary-container py-2.5 rounded-xl text-xs font-bold flex items-center justify-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                        Tambah ke Kalender
                    </button>
                    <button onclick="sendReminder('Kajian Kitab (Riyadhus Shalihin)','Sabtu ba\'da Maghrib di Masjid Al-Hikmah PCV')"
                        class="px-4 py-2.5 bg-surface-container-low hover:bg-surface-container text-on-surface rounded-xl text-xs font-bold flex items-center gap-1.5 transition-colors">
                        <span class="material-symbols-outlined text-[16px]">notifications_active</span>
                        Ingatkan
                    </button>
                </div>
            </div>

            <!-- Card 2 -->
            <div class="bg-white rounded-3xl p-5 shadow-card border border-slate-100">
                <h3 class="font-bold text-on-surface mb-2">Kajian Al-Qur'an</h3>
                <div class="flex flex-wrap gap-2 mb-4">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-secondary-container text-on-secondary-container rounded-md text-[10px] font-bold">
                        <span class="material-symbols-outlined text-[12px]">person</span>
                        Pemateri sesuai jadwal
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-surface text-on-surface-variant border border-slate-100 rounded-md text-[10px] font-bold">
                        <span class="material-symbols-outlined text-[12px]">event</span>
                        minggu 4
                    </span>
                </div>
                <div class="space-y-1.5 mb-5">
                    <div class="flex items-center gap-2 text-[11px] text-on-surface-variant">
                        <span class="material-symbols-outlined text-[14px]">schedule</span>
                        <span>Sabtu ba'da Maghrib</span>
                    </div>
                    <div class="flex items-center gap-2 text-[11px] text-on-surface-variant">
                        <span class="material-symbols-outlined text-[14px]">location_on</span>
                        <span>Masjid Al-Hikmah PCV</span>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button onclick="openCalendarModal('Kajian Al-Qur\'an','Sabtu ba\'da Maghrib di Masjid Al-Hikmah PCV','Masjid Al-Hikmah PCV')"
                        class="flex-1 bg-primary hover:bg-primary-container text-on-primary hover:text-on-primary-container py-2.5 rounded-xl text-xs font-bold flex items-center justify-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                        Tambah ke Kalender
                    </button>
                    <button onclick="sendReminder('Kajian Al-Qur\'an','Sabtu ba\'da Maghrib di Masjid Al-Hikmah PCV')"
                        class="px-4 py-2.5 bg-surface-container-low hover:bg-surface-container text-on-surface rounded-xl text-xs font-bold flex items-center gap-1.5 transition-colors">
                        <span class="material-symbols-outlined text-[16px]">notifications_active</span>
                        Ingatkan
                    </button>
                </div>
            </div>

            <!-- Card 3 -->
            <div class="bg-white rounded-3xl p-5 shadow-card border border-slate-100">
                <h3 class="font-bold text-on-surface mb-2">Kajian Subuh</h3>
                <div class="flex flex-wrap gap-2 mb-4">
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-secondary-container text-on-secondary-container rounded-md text-[10px] font-bold">
                        <span class="material-symbols-outlined text-[12px]">person</span>
                        Pemateri sesuai jadwal
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-surface text-on-surface-variant border border-slate-100 rounded-md text-[10px] font-bold">
                        <span class="material-symbols-outlined text-[12px]">event</span>
                        sesuai undangan
                    </span>
                </div>
                <div class="space-y-1.5 mb-5">
                    <div class="flex items-center gap-2 text-[11px] text-on-surface-variant">
                        <span class="material-symbols-outlined text-[14px]">schedule</span>
                        <span>ba'da Subuh</span>
                    </div>
                    <div class="flex items-center gap-2 text-[11px] text-on-surface-variant">
                        <span class="material-symbols-outlined text-[14px]">location_on</span>
                        <span>Masjid Al-Hikmah PCV</span>
                    </div>
                </div>
                <div class="flex gap-2">
                    <button onclick="openCalendarModal('Kajian Subuh','ba\'da Subuh di Masjid Al-Hikmah PCV','Masjid Al-Hikmah PCV')"
                        class="flex-1 bg-primary hover:bg-primary-container text-on-primary hover:text-on-primary-container py-2.5 rounded-xl text-xs font-bold flex items-center justify-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[16px]">calendar_add_on</span>
                        Tambah ke Kalender
                    </button>
                    <button onclick="sendReminder('Kajian Subuh','ba\'da Subuh di Masjid Al-Hikmah PCV')"
                        class="px-4 py-2.5 bg-surface-container-low hover:bg-surface-container text-on-surface rounded-xl text-xs font-bold flex items-center gap-1.5 transition-colors">
                        <span class="material-symbols-outlined text-[16px]">notifications_active</span>
                        Ingatkan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Laporan & Transparansi DKM Section -->
    <div class="pt-4 pb-12">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-extrabold text-on-surface flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[18px]">campaign</span>
                Laporan &amp; Transparansi
            </h2>
            <span class="px-2.5 py-1 bg-primary-container text-primary rounded-full text-[10px] font-bold">SAHABAT DKM</span>
        </div>

        <div class="space-y-3">
            <!-- Laporan Pelaksanaan Acara -->
            <a href="{{ url('/#kegiatan') }}" class="block bg-white rounded-2xl p-4 shadow-sm border border-slate-100 hover:shadow-md hover:border-primary transition-all group">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0 group-hover:bg-primary group-hover:text-on-primary transition-colors">
                            <span class="material-symbols-outlined">event_available</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-on-surface text-xs group-hover:text-primary transition-colors">Laporan Pelaksanaan Acara</h4>
                            <p class="text-[11px] text-on-surface-variant mt-0.5">Dokumentasi &amp; ringkasan kegiatan masjid</p>
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-slate-300 group-hover:text-primary">chevron_right</span>
                </div>
            </a>

            <!-- Laporan Keuangan -->
            <a href="{{ route('public.kas.index') }}" class="block bg-white rounded-2xl p-4 shadow-sm border border-slate-100 hover:shadow-md hover:border-primary transition-all group">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0 group-hover:bg-primary group-hover:text-on-primary transition-colors">
                            <span class="material-symbols-outlined">account_balance_wallet</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-on-surface text-xs group-hover:text-primary transition-colors">Laporan Keuangan &amp; Kas</h4>
                            <p class="text-[11px] text-on-surface-variant mt-0.5">Transparansi pemasukan &amp; pengeluaran</p>
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-slate-300 group-hover:text-primary">chevron_right</span>
                </div>
            </a>

            <!-- Laporan Penyaluran ZISWAF -->
            <a href="{{ url('/#zakat-kurban') }}" class="block bg-white rounded-2xl p-4 shadow-sm border border-slate-100 hover:shadow-md hover:border-primary transition-all group">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-secondary-container text-on-secondary-container flex items-center justify-center shrink-0 group-hover:bg-primary group-hover:text-on-primary transition-colors">
                            <span class="material-symbols-outlined">volunteer_activism</span>
                        </div>
                        <div>
                            <h4 class="font-bold text-on-surface text-xs group-hover:text-primary transition-colors">Laporan Penyaluran ZIS</h4>
                            <p class="text-[11px] text-on-surface-variant mt-0.5">Rekapitulasi Zakat, Infaq &amp; Shadaqah</p>
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-slate-300 group-hover:text-primary">chevron_right</span>
                </div>
            </a>
        </div>
    </div>
</div>

<!-- ===== CALENDAR MODAL ===== -->
<div id="calendar-modal" class="fixed inset-0 z-50 hidden items-center justify-center px-6">
    <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" onclick="closeCalendarModal()"></div>
    <div class="relative bg-white rounded-3xl shadow-2xl w-full max-w-sm p-6 z-10 animate-scale-up">
        <div class="flex items-center justify-between mb-5">
            <h3 class="font-extrabold text-on-surface text-base flex items-center gap-2">
                <span class="material-symbols-outlined text-primary">calendar_add_on</span>
                Tambah ke Kalender
            </h3>
            <button onclick="closeCalendarModal()" class="w-8 h-8 rounded-full bg-surface-container-low flex items-center justify-center hover:bg-surface-container transition-colors">
                <span class="material-symbols-outlined text-on-surface-variant text-base">close</span>
            </button>
        </div>
        <p id="cal-event-title" class="text-xs font-bold text-on-surface mb-5 px-3 py-2 bg-surface rounded-xl"></p>
        <div class="space-y-3">
            <a id="cal-google" href="#" target="_blank"
                class="flex items-center gap-3 p-3.5 border border-outline-variant rounded-2xl hover:border-secondary hover:bg-secondary-container transition-all group">
                <img class="material-symbols-outlined text-[28px] text-primary" aria-hidden="true">
                <div>
                    <p class="text-xs font-bold text-on-surface group-hover:text-on-secondary">Google Calendar</p>
                    <p class="text-[11px] text-on-surface-variant">Buka di Google Calendar</p>
                </div>
                <span class="material-symbols-outlined text-slate-300 ml-auto group-hover:text-secondary">open_in_new</span>
            </a>
            <a id="cal-ical" href="#"
                class="flex items-center gap-3 p-3.5 border border-outline-variant rounded-2xl hover:border-slate-400 hover:bg-slate-50 transition-all group">
                <div class="w-7 h-7 rounded-lg bg-primary-container flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-white text-base">today</span>
                </div>
                <div>
                    <p class="text-xs font-bold text-on-surface group-hover:text-slate-900">iCal / Apple Calendar</p>
                    <p class="text-[11px] text-on-surface-variant">Unduh file .ics</p>
                </div>
                <span class="material-symbols-outlined text-slate-300 ml-auto group-hover:text-slate-600">download</span>
            </a>
        </div>
    </div>
</div>

<!-- ===== TOAST NOTIF ===== -->
<div id="toast" class="fixed bottom-24 left-1/2 -translate-x-1/2 z-50 hidden">
    <div class="bg-primary-container text-on-primary-container text-xs font-semibold px-4 py-2.5 rounded-full shadow-lg flex items-center gap-2">
        <span class="material-symbols-outlined text-primary text-base">check_circle</span>
        <span id="toast-msg"></span>
    </div>
</div>

<style>
@keyframes scale-up { from { transform: scale(0.9); opacity: 0; } to { transform: scale(1); opacity: 1; } }
.animate-scale-up { animation: scale-up 0.2s ease-out; }
</style>

<script>
// ===== TOAST HELPER =====
function showToast(msg, duration = 3000) {
    const toast = document.getElementById('toast');
    document.getElementById('toast-msg').textContent = msg;
    toast.classList.remove('hidden');
    toast.classList.add('flex');
    setTimeout(() => {
        toast.classList.add('hidden');
        toast.classList.remove('flex');
    }, duration);
}

// ===== NOTIFIKASI BROWSER =====
let notifEnabled = false;

function updateNotifUI(enabled) {
    notifEnabled = enabled;
    const badge  = document.getElementById('notif-status-badge');
    const label  = document.getElementById('btn-notif-label');
    const btn    = document.getElementById('btn-notif-toggle');
    const info   = document.getElementById('notif-info-box');

    if (enabled) {
        badge.textContent  = 'Aktif';
        badge.className    = 'px-2 py-1 bg-primary-container text-on-primary-container rounded-full text-[10px] font-bold uppercase';
        label.textContent  = 'Matikan Notifikasi';
        btn.classList.replace('bg-primary', 'bg-error');
        btn.classList.replace('hover:bg-primary-container', 'hover:bg-error');
        info.innerHTML = '<span class="material-symbols-outlined text-primary text-sm shrink-0">check_circle</span><p class="text-[11px] text-on-primary-container">Notifikasi <strong>aktif</strong>. Anda akan menerima pengingat kajian.</p>';
        info.className = 'bg-primary-container border border-primary-container rounded-xl p-3 mb-4 flex gap-2';
        localStorage.setItem('dkm_notif', '1');
    } else {
        badge.textContent  = 'Belum Aktif';
        badge.className    = 'px-2 py-1 bg-surface-container-low text-on-surface-variant rounded-full text-[10px] font-bold uppercase';
        label.textContent  = 'Aktifkan Notifikasi';
        btn.classList.replace('bg-error', 'bg-primary');
        btn.classList.replace('hover:bg-error', 'hover:bg-primary-container');
        info.innerHTML = '<span class="material-symbols-outlined text-secondary text-sm shrink-0">info</span><p class="text-[11px] text-on-secondary-container">Ketuk <strong>Aktifkan Notifikasi</strong> untuk mendaftar push browser</p>';
        info.className = 'bg-secondary-container border border-secondary-container rounded-xl p-3 mb-4 flex gap-2';
        localStorage.setItem('dkm_notif', '0');
    }
}

document.getElementById('btn-notif-toggle').addEventListener('click', async () => {
    if (!('Notification' in window)) {
        showToast('Browser Anda tidak mendukung notifikasi.');
        return;
    }

    if (notifEnabled) {
        // Matikan notifikasi
        updateNotifUI(false);
        showToast('Notifikasi dimatikan.');
        return;
    }

    // Aktifkan: minta izin browser
    const permission = await Notification.requestPermission();
    if (permission === 'granted') {
        updateNotifUI(true);
        showToast('Notifikasi berhasil diaktifkan!');
        // Kirim notif sambutan
        new Notification('DKM Hub: Al-Hikmah PCV', {
            body: 'Notifikasi kajian & agenda berhasil diaktifkan. Jazakallahu khairan!',
            icon: '/icon-192.png',
        });
    } else if (permission === 'denied') {
        showToast('Izin notifikasi ditolak. Aktifkan di pengaturan browser.');
    } else {
        showToast('Permintaan notifikasi ditutup.');
    }
});

// Tombol "Ingatkan" pada setiap kartu kajian
function sendReminder(title, detail) {
    if (!notifEnabled) {
        showToast('Aktifkan notifikasi terlebih dahulu.');
        return;
    }
    if (Notification.permission === 'granted') {
        new Notification('⏰ Pengingat: ' + title, {
            body: detail + '\n- Masjid Al-Hikmah PCV',
            icon: '/icon-192.png',
        });
        showToast('Pengingat untuk ' + title + ' dikirim!');
    } else {
        showToast('Aktifkan notifikasi terlebih dahulu.');
    }
}

// Restore state from localStorage
document.addEventListener('DOMContentLoaded', () => {
    const saved = localStorage.getItem('dkm_notif');
    if (saved === '1' && Notification.permission === 'granted') {
        updateNotifUI(true);
    }
});

// ===== TAMBAH KE KALENDER =====
function openCalendarModal(title, detail, location) {
    const modal = document.getElementById('calendar-modal');
    document.getElementById('cal-event-title').textContent = title + ' • ' + detail;

    // Google Calendar link
    const now = new Date();
    const start = formatDate(now);
    const end   = formatDate(new Date(now.getTime() + 60*60*1000));
    const gcUrl = 'https://www.google.com/calendar/render?action=TEMPLATE'
        + '&text=' + encodeURIComponent(title)
        + '&details=' + encodeURIComponent(detail + '\nMasjid Al-Hikmah PCV')
        + '&location=' + encodeURIComponent(location)
        + '&dates=' + start + '/' + end;
    document.getElementById('cal-google').href = gcUrl;

    // iCal download
    const ics = [
        'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//DKM Hub//Al-Hikmah PCV//ID',
        'BEGIN:VEVENT',
        'DTSTART:' + start,
        'DTEND:'   + end,
        'SUMMARY:' + title,
        'DESCRIPTION:' + detail + '\\nMasjid Al-Hikmah PCV',
        'LOCATION:' + location,
        'END:VEVENT', 'END:VCALENDAR'
    ].join('\r\n');
    const blob = new Blob([ics], { type: 'text/calendar' });
    document.getElementById('cal-ical').href = URL.createObjectURL(blob);
    document.getElementById('cal-ical').download = title.replace(/\s+/g, '_') + '.ics';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeCalendarModal() {
    const modal = document.getElementById('calendar-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function formatDate(d) {
    return d.getUTCFullYear()
        + pad(d.getUTCMonth() + 1)
        + pad(d.getUTCDate())
        + 'T' + pad(d.getUTCHours())
        + pad(d.getUTCMinutes()) + '00Z';
}
function pad(n) { return String(n).padStart(2, '0'); }
</script>
</div>
@endsection
