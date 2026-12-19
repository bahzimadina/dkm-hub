@extends(request()->is('admin*') ? 'layouts.panel' : 'layouts.portal')

@section('title', 'Idul Fitri: DKM Hub')

@section('content')

<div class="space-y-6">
    <!-- Hero Section -->
    <div class="bg-slate-800 text-white py-12 rounded-2xl shadow-lg">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-16 h-16 rounded-xl bg-success/20 border border-emerald-400/30 flex items-center justify-center text-4xl flex-shrink-0">
                    🌙
                </div>
                <div>
                    <h1 class="text-3xl sm:text-4xl font-bold">Idul Fitri</h1>
                    <p class="text-emerald-100 mt-1">Perayaan Hari Raya Islam setelah Ramadhan</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full bg-emerald-400 text-slate-950">
                    Liburan Nasional
                </span>
            </div>
        </div>
    </div>

    <!-- Informasi Umum -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <span class="material-symbols-outlined text-success text-[32px]">calendar_today</span>
                <h3 class="font-bold text-[#17232A]">Tanggal Perkiraan</h3>
            </div>
            <p class="text-2xl font-bold text-success">20 Maret 2026</p>
            <p class="text-xs text-[#5a7a8a] mt-2">1 Syawal 1447 H</p>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <span class="material-symbols-outlined text-cobalt text-[32px]">schedule</span>
                <h3 class="font-bold text-[#17232A]">Waktu Shalat Idul Fitri</h3>
            </div>
            <p class="text-2xl font-bold text-cobalt">07:00 WIB</p>
            <p class="text-xs text-[#5a7a8a] mt-2">Lokasi: Lapangan Masjid Al-Hidayah</p>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <span class="material-symbols-outlined text-purple-600 text-[32px]">people</span>
                <h3 class="font-bold text-[#17232A]">Jenis Kegiatan</h3>
            </div>
            <p class="text-2xl font-bold text-purple-600">Hari Raya</p>
            <p class="text-xs text-[#5a7a8a] mt-2">Silaturahmi dan Shalat Berjamaah</p>
        </div>
    </div>

    <!-- Jadwal Kegiatan -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6 shadow-sm">
        <h2 class="text-xl font-bold text-[#17232A] mb-4">Jadwal Kegiatan Idul Fitri</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-[#F8FAFA] border-b border-[#E2E8F0]">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-[#5a7a8a]">Waktu</th>
                        <th class="px-4 py-3 text-left font-semibold text-[#5a7a8a]">Kegiatan</th>
                        <th class="px-4 py-3 text-left font-semibold text-[#5a7a8a]">Lokasi</th>
                        <th class="px-4 py-3 text-left font-semibold text-[#5a7a8a]">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    <tr>
                        <td class="px-4 py-3 font-medium text-[#17232A]">05:30 WIB</td>
                        <td class="px-4 py-3 text-[#17232A]">Takbir Keliling</td>
                        <td class="px-4 py-3 text-[#17232A]">Sekitar Masjid</td>
                        <td class="px-4 py-3 text-[#5a7a8a]">Jamaah berkumpul</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 font-medium text-[#17232A]">07:00 WIB</td>
                        <td class="px-4 py-3 text-[#17232A]">Shalat Idul Fitri</td>
                        <td class="px-4 py-3 text-[#17232A]">Lapangan Masjid</td>
                        <td class="px-4 py-3 text-[#5a7a8a]">Inti perayaan hari raya</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 font-medium text-[#17232A]">08:00 WIB</td>
                        <td class="px-4 py-3 text-[#17232A]">Khutbah Idul Fitri</td>
                        <td class="px-4 py-3 text-[#17232A]">Lapangan Masjid</td>
                        <td class="px-4 py-3 text-[#5a7a8a]">Nasihat dan doa bersama</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 font-medium text-[#17232A]">09:00 WIB</td>
                        <td class="px-4 py-3 text-[#17232A]">Silaturahmi & Makan Bersama</td>
                        <td class="px-4 py-3 text-[#17232A]">Ruang Serbaguna</td>
                        <td class="px-4 py-3 text-[#5a7a8a]">Mempererat ukhuwah islamiyah</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 font-medium text-[#17232A]">12:00 WIB</td>
                        <td class="px-4 py-3 text-[#17232A]">Pembagian Zakat Fitrah</td>
                        <td class="px-4 py-3 text-[#17232A]">Ruang Amil Zakat</td>
                        <td class="px-4 py-3 text-[#5a7a8a]">Penunaian kewajiban zakat</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Informasi Penting -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-warning-container/80 rounded-2xl border border-secondary-container/80 p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="material-symbols-outlined text-warning">info</span>
                <h3 class="font-bold text-amber-950">Yang Perlu Disiapkan</h3>
            </div>
            <ul class="space-y-2 text-sm text-amber-900">
                <li class="flex items-start gap-2">
                    <span class="text-warning font-bold">•</span>
                    <span>Pakaian yang rapi dan terbersihkan</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-warning font-bold">•</span>
                    <span>Minyak wangi atau parfum (sunah sunnah Rasul)</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-warning font-bold">•</span>
                    <span>Makanan/minuman untuk berbagi di makan bersama</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-warning font-bold">•</span>
                    <span>Zakat fitrah untuk didistribusikan</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-warning font-bold">•</span>
                    <span>Hati yang tulus dan ikhlas</span>
                </li>
            </ul>
        </div>

        <div class="bg-success-container/80 rounded-2xl border border-success-container/80 p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="material-symbols-outlined text-success">favorite</span>
                <h3 class="font-bold text-emerald-950">Tata Tertib Ibadah</h3>
            </div>
            <ul class="space-y-2 text-sm text-emerald-900">
                <li class="flex items-start gap-2">
                    <span class="text-success font-bold">•</span>
                    <span>Hadir tepat waktu sebelum takbir dimulai</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-success font-bold">•</span>
                    <span>Mempersiapkan diri dengan shalat sunah sebelumnya</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-success font-bold">•</span>
                    <span>Menjaga ketenangan dan kekhusyuan shalat</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-success font-bold">•</span>
                    <span>Mengikuti arahan dari panitia</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-success font-bold">•</span>
                    <span>Jaga protokol kesehatan dan kebersihan</span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Sistem Otomasi -->
    <div class="bg-slate-800 text-white rounded-2xl border border-slate-700 p-6 shadow-lg">
        <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined">smart_toy</span>
            Sistem Pengingat Otomatis
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-slate-700/50 rounded-xl p-4 border border-slate-600">
                <h4 class="font-semibold text-slate-100 mb-2">Pengingat WhatsApp</h4>
                <p class="text-sm text-slate-300">Sistem akan mengirimkan broadcast WhatsApp otomatis kepada seluruh jamaah pada:
                    <ul class="mt-2 space-y-1 text-xs text-outline">
                        <li>✓ H-7 (satu minggu sebelumnya)</li>
                        <li>✓ H-3 (tiga hari sebelumnya)</li>
                        <li>✓ H-1 (sehari sebelumnya, pukul 07:00 WIB)</li>
                        <li>✓ H-0 (hari H, pukul 03:00 WIB)</li>
                    </ul>
                </p>
            </div>
            <div class="bg-primary-container/50 rounded-xl p-4 border border-slate-600">
                <h4 class="font-semibold text-slate-100 mb-2">Konten Pengingat</h4>
                <p class="text-sm text-slate-300">Pesan berisi:
                    <ul class="mt-2 space-y-1 text-xs text-outline">
                        <li>📅 Tanggal dan waktu kegiatan</li>
                        <li>📍 Lokasi pelaksanaan</li>
                        <li>👥 Petugas yang bertugas</li>
                        <li>📝 Informasi penting lainnya</li>
                    </ul>
                </p>
            </div>
        </div>
    </div>

    <!-- Kontak & Informasi Lebih Lanjut -->
    <div class="bg-surface-container rounded-2xl border border-outline-variant p-6">
        <h2 class="text-lg font-bold text-blue-950 mb-4">Informasi Lebih Lanjut</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <p class="font-semibold text-blue-900">📞 Hubungi Panitia</p>
                <p class="text-blue-800 mt-1">WhatsApp: +62 822-XXXX-XXXX</p>
                <p class="text-cobalt text-xs mt-2">Jam operasional: 08:00 - 17:00 WIB</p>
            </div>
            <div>
                <p class="font-semibold text-blue-900">📧 Email</p>
                <p class="text-blue-800 mt-1">admin@dkm-hub.local</p>
                <p class="text-cobalt text-xs mt-2">Respon cepat dalam 24 jam</p>
            </div>
        </div>
    </div>

    <!-- Catatan Penting -->
    <div class="bg-error-container/80 rounded-2xl border border-error-container/80 p-6">
        <div class="flex items-start gap-3">
            <span class="material-symbols-outlined text-error text-[24px] flex-shrink-0">warning</span>
            <div>
                <h3 class="font-bold text-red-950 mb-2">Catatan Penting</h3>
                <p class="text-sm text-red-900 leading-relaxed">
                    Tanggal dan waktu Idul Fitri mungkin berubah menunggu hasil rukyat Hilal Komite Rukyat Nasional. 
                    Perubahan jadwal akan dikomunikasikan melalui WhatsApp dan website ini. Selalu pantau informasi terbaru.
                </p>
            </div>
        </div>
    </div>
</div>

@endsection
