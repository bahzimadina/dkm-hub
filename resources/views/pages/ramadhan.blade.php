@extends(request()->is('admin*') ? 'layouts.panel' : 'layouts.portal')

@section('title', 'Ramadhan: DKM Hub')

@section('content')

<div class="space-y-6">
    <!-- Hero Section -->
    <div class="bg-slate-800 text-white py-12 rounded-2xl shadow-lg">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-start gap-4">
                <div class="w-16 h-16 rounded-xl bg-violet-500/20 border border-violet-400/30 flex items-center justify-center text-4xl flex-shrink-0">
                    🌙
                </div>
                <div>
                    <h1 class="text-3xl sm:text-4xl font-bold">Ramadhan</h1>
                    <p class="text-violet-100 mt-1">Bulan Suci Ibadah dan Ampunan dari Allah SWT</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full bg-violet-400 text-slate-950">
                    Bulan Suci
                </span>
            </div>
        </div>
    </div>

    <!-- Informasi Umum -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <span class="material-symbols-outlined text-violet-600 text-[32px]">calendar_today</span>
                <h3 class="font-bold text-[#17232A]">Awal Ramadhan</h3>
            </div>
            <p class="text-2xl font-bold text-violet-600">18 Februari 2026</p>
            <p class="text-xs text-[#5a7a8a] mt-2">1 Ramadhan 1447 H</p>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <span class="material-symbols-outlined text-cobalt text-[32px]">schedule</span>
                <h3 class="font-bold text-[#17232A]">Durasi</h3>
            </div>
            <p class="text-2xl font-bold text-cobalt">29-30 Hari</p>
            <p class="text-xs text-[#5a7a8a] mt-2">Sesuai dengan rukyat Hilal</p>
        </div>

        <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6 shadow-sm">
            <div class="flex items-center gap-3 mb-3">
                <span class="material-symbols-outlined text-purple-600 text-[32px]">favorite</span>
                <h3 class="font-bold text-[#17232A]">Kewajiban Utama</h3>
            </div>
            <p class="text-2xl font-bold text-purple-600">Berpuasa</p>
            <p class="text-xs text-[#5a7a8a] mt-2">Dari terbit fajar hingga terbenam matahari</p>
        </div>
    </div>

    <!-- Jadwal Imsakiyah (Imsak, Adzan, Magrib, Isya) -->
    <div class="bg-white rounded-2xl border border-[#E2E8F0] p-6 shadow-sm">
        <h2 class="text-xl font-bold text-[#17232A] mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined">schedule</span>
            Jadwal Imsakiyah (Contoh minggu pertama)
        </h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-[#F8FAFA] border-b border-[#E2E8F0]">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-[#5a7a8a]">Tanggal</th>
                        <th class="px-4 py-3 text-left font-semibold text-[#5a7a8a]">Imsak</th>
                        <th class="px-4 py-3 text-left font-semibold text-[#5a7a8a]">Subuh</th>
                        <th class="px-4 py-3 text-left font-semibold text-[#5a7a8a]">Zuhur</th>
                        <th class="px-4 py-3 text-left font-semibold text-[#5a7a8a]">Ashar</th>
                        <th class="px-4 py-3 text-left font-semibold text-[#5a7a8a]">Magrib</th>
                        <th class="px-4 py-3 text-left font-semibold text-[#5a7a8a]">Isya</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    <tr class="hover:bg-[#F8FAFA] transition-colors">
                        <td class="px-4 py-3 font-medium text-[#17232A]">18 Feb (1 Ramadhan)</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-warning">04:52</td>
                        <td class="px-4 py-3 text-[#17232A]">05:02</td>
                        <td class="px-4 py-3 text-[#17232A]">12:10</td>
                        <td class="px-4 py-3 text-[#17232A]">15:25</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-orange-600">18:38</td>
                        <td class="px-4 py-3 text-[#17232A]">19:45</td>
                    </tr>
                    <tr class="hover:bg-[#F8FAFA] transition-colors">
                        <td class="px-4 py-3 font-medium text-[#17232A]">19 Feb (2 Ramadhan)</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-warning">04:51</td>
                        <td class="px-4 py-3 text-[#17232A]">05:01</td>
                        <td class="px-4 py-3 text-[#17232A]">12:11</td>
                        <td class="px-4 py-3 text-[#17232A]">15:27</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-orange-600">18:39</td>
                        <td class="px-4 py-3 text-[#17232A]">19:46</td>
                    </tr>
                    <tr class="hover:bg-[#F8FAFA] transition-colors">
                        <td class="px-4 py-3 font-medium text-[#17232A]">20 Feb (3 Ramadhan)</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-warning">04:50</td>
                        <td class="px-4 py-3 text-[#17232A]">05:00</td>
                        <td class="px-4 py-3 text-[#17232A]">12:12</td>
                        <td class="px-4 py-3 text-[#17232A]">15:28</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-orange-600">18:40</td>
                        <td class="px-4 py-3 text-[#17232A]">19:47</td>
                    </tr>
                    <tr class="hover:bg-[#F8FAFA] transition-colors">
                        <td class="px-4 py-3 font-medium text-[#17232A]">21 Feb (4 Ramadhan)</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-warning">04:49</td>
                        <td class="px-4 py-3 text-[#17232A]">04:59</td>
                        <td class="px-4 py-3 text-[#17232A]">12:12</td>
                        <td class="px-4 py-3 text-[#17232A]">15:29</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-orange-600">18:41</td>
                        <td class="px-4 py-3 text-[#17232A]">19:48</td>
                    </tr>
                    <tr class="hover:bg-[#F8FAFA] transition-colors">
                        <td class="px-4 py-3 font-medium text-[#17232A]">22 Feb (5 Ramadhan)</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-warning">04:48</td>
                        <td class="px-4 py-3 text-[#17232A]">04:58</td>
                        <td class="px-4 py-3 text-[#17232A]">12:13</td>
                        <td class="px-4 py-3 text-[#17232A]">15:31</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-orange-600">18:42</td>
                        <td class="px-4 py-3 text-[#17232A]">19:49</td>
                    </tr>
                    <tr class="hover:bg-[#F8FAFA] transition-colors">
                        <td class="px-4 py-3 font-medium text-[#17232A]">23 Feb (6 Ramadhan)</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-warning">04:47</td>
                        <td class="px-4 py-3 text-[#17232A]">04:57</td>
                        <td class="px-4 py-3 text-[#17232A]">12:14</td>
                        <td class="px-4 py-3 text-[#17232A]">15:32</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-orange-600">18:43</td>
                        <td class="px-4 py-3 text-[#17232A]">19:50</td>
                    </tr>
                    <tr class="hover:bg-[#F8FAFA] transition-colors">
                        <td class="px-4 py-3 font-medium text-[#17232A]">24 Feb (7 Ramadhan)</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-warning">04:46</td>
                        <td class="px-4 py-3 text-[#17232A]">04:56</td>
                        <td class="px-4 py-3 text-[#17232A]">12:15</td>
                        <td class="px-4 py-3 text-[#17232A]">15:33</td>
                        <td class="px-4 py-3 text-[#17232A] font-semibold text-orange-600">18:44</td>
                        <td class="px-4 py-3 text-[#17232A]">19:51</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="text-xs text-[#5a7a8a] mt-4 italic">
            💡 <strong>Catatan:</strong> Jadwal di atas adalah contoh untuk minggu pertama. Waktu imsak adalah waktu mulai berhenti makan/minum. 
            Download jadwal lengkap untuk seluruh bulan Ramadhan di situs kami atau minta dari panitia.
        </p>
    </div>

    <!-- Program Ramadhan -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-violet-50/80 rounded-2xl border border-violet-200/80 p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="material-symbols-outlined text-violet-600">event_note</span>
                <h3 class="font-bold text-violet-950">Program Utama Ramadhan</h3>
            </div>
            <ul class="space-y-2 text-sm text-violet-900">
                <li class="flex items-start gap-2">
                    <span class="text-violet-600 font-bold">•</span>
                    <span><strong>Tarawih Berjamaah</strong> - Shalat malam di masjid setiap hari</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-violet-600 font-bold">•</span>
                    <span><strong>Tadarus Al-Qur'an</strong> - Program membaca dan mengkaji Al-Qur'an</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-violet-600 font-bold">•</span>
                    <span><strong>Kultum & Ceramah</strong> - Nasihat agama setiap hari</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-violet-600 font-bold">•</span>
                    <span><strong>Sahur Bersama</strong> - Persiapan puasa di pagi hari</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-violet-600 font-bold">•</span>
                    <span><strong>Buka Puasa Bersama</strong> - Makan bersama setelah berbuka</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-violet-600 font-bold">•</span>
                    <span><strong>I'tikaf</strong> - Kegiatan ritual menjelang Idul Fitri</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-violet-600 font-bold">•</span>
                    <span><strong>Pengumpulan Zakat Fitrah</strong> - Memudahkan penunaian zakat</span>
                </li>
            </ul>
        </div>

        <div class="bg-warning-container/80 rounded-2xl border border-secondary-container/80 p-6">
            <div class="flex items-center gap-2 mb-4">
                <span class="material-symbols-outlined text-warning">tips_and_updates</span>
                <h3 class="font-bold text-amber-950">Tips Menjaga Kesehatan saat Puasa</h3>
            </div>
            <ul class="space-y-2 text-sm text-amber-900">
                <li class="flex items-start gap-2">
                    <span class="text-warning font-bold">•</span>
                    <span>Perbanyak minum air putih saat berbuka dan sahur</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-warning font-bold">•</span>
                    <span>Konsumsi makanan bergizi dan seimbang</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-warning font-bold">•</span>
                    <span>Hindari makanan berlebihan yang membuat perut tidak nyaman</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-warning font-bold">•</span>
                    <span>Istirahat yang cukup malam hari</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-warning font-bold">•</span>
                    <span>Jangan berlebihan dalam aktivitas fisik saat berpuasa</span>
                </li>
                <li class="flex items-start gap-2">
                    <span class="text-warning font-bold">•</span>
                    <span>Konsultasi dengan dokter jika ada kondisi khusus</span>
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
                <h4 class="font-semibold text-slate-100 mb-2">Pengingat Imsakiyah</h4>
                <p class="text-sm text-slate-300">Sistem akan mengirimkan jadwal imsakiyah lengkap:
                    <ul class="mt-2 space-y-1 text-xs text-outline">
                        <li>✓ Waktu Imsak (mulai berhenti makan)</li>
                        <li>✓ Waktu Subuh</li>
                        <li>✓ Waktu Berbuka Puasa (Magrib)</li>
                        <li>✓ Jadwal program masjid setiap hari</li>
                    </ul>
                </p>
            </div>
            <div class="bg-primary-container/50 rounded-xl p-4 border border-slate-600">
                <h4 class="font-semibold text-slate-100 mb-2">Pengingat WhatsApp</h4>
                <p class="text-sm text-slate-300">Notifikasi dikirim pada:
                    <ul class="mt-2 space-y-1 text-xs text-outline">
                        <li>🕌 Sebelum waktu Imsak (pukul 04:30 WIB)</li>
                        <li>🌙 Sebelum waktu Magrib (pukul 18:00 WIB)</li>
                        <li>📢 Jadwal kegiatan masjid harian</li>
                        <li>📝 Informasi penting Ramadhan</li>
                    </ul>
                </p>
            </div>
        </div>
    </div>

    <!-- Hal Penting Mengenai Puasa -->
    <div class="bg-surface-container rounded-2xl border border-outline-variant p-6">
        <h2 class="text-lg font-bold text-blue-950 mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined">info</span>
            Yang Dapat Diterima Saat Puasa
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 text-sm">
            <div class="flex items-start gap-2">
                <span class="text-success font-bold text-lg">✓</span>
                <span class="text-blue-900"><strong>Minum dan makan tanpa sengaja</strong> (jika lupa)</span>
            </div>
            <div class="flex items-start gap-2">
                <span class="text-success font-bold text-lg">✓</span>
                <span class="text-blue-900"><strong>Memakai obat berbentuk tetes</strong> di mata/telinga</span>
            </div>
            <div class="flex items-start gap-2">
                <span class="text-success font-bold text-lg">✓</span>
                <span class="text-blue-900"><strong>Mandi dan berwudhu</strong> saat puasa</span>
            </div>
            <div class="flex items-start gap-2">
                <span class="text-error font-bold text-lg">✗</span>
                <span class="text-blue-900"><strong>Makan dan minum dengan sengaja</strong></span>
            </div>
            <div class="flex items-start gap-2">
                <span class="text-error font-bold text-lg">✗</span>
                <span class="text-blue-900"><strong>Bersenggama</strong> (hubungan suami istri)</span>
            </div>
            <div class="flex items-start gap-2">
                <span class="text-error font-bold text-lg">✗</span>
                <span class="text-blue-900"><strong>Mengeluarkan mani</strong> dari tubuh</span>
            </div>
        </div>
    </div>

    <!-- Kontak & Informasi Lebih Lanjut -->
    <div class="bg-surface-container rounded-2xl border border-purple-200 p-6">
        <h2 class="text-lg font-bold text-purple-950 mb-4">Informasi & Kontak Panitia</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div class="bg-white rounded-xl p-4 border border-purple-200">
                <p class="font-semibold text-purple-900">📱 Hubungi Panitia Ramadhan</p>
                <p class="text-purple-800 mt-2">WhatsApp: {{ \App\Models\Setting::get('masjid.kontak', '+62 822-1234-5678') }}</p>
                <p class="text-purple-700 text-xs mt-1">Jam operasional: 08:00 - 21:00 WIB</p>
            </div>
            <div class="bg-white rounded-xl p-4 border border-purple-200">
                <p class="font-semibold text-purple-900">📧 Email & Website</p>
                <p class="text-purple-800 mt-2">{{ \App\Models\Setting::get('masjid.email', 'admin@dkm-hub.local') }}</p>
                <p class="text-purple-700 text-xs mt-1">Atau kunjungi website resmi masjid</p>
            </div>
        </div>
    </div>

    <!-- Motivasi Akhir -->
    <div class="bg-primary text-on-primary rounded-2xl p-8 text-center">
        <h3 class="text-2xl font-bold mb-3">Selamat Menjalani Ibadah di Bulan Ramadhan</h3>
        <p class="text-lg text-on-primary/90 mb-4">
            "Barangsiapa berpuasa Ramadhan karena iman dan mengharapkan pahala dari Allah, maka dosanya akan diampuni."
        </p>
        <p class="text-sm text-white/80 italic">(HR. Bukhari & Muslim)</p>
    </div>
</div>

@endsection
