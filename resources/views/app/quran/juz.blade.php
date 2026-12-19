@extends('layouts.app-mobile')

@section('title', "Al-Qur'an Digital: Juz {{ $id }}: DKM HUB")
@section('header_title')
    <span id="headerJuzName">Juz {{ $id }}</span>
@endsection

@section('content')
<div class="px-4 py-4 pb-28" x-data="juzApp({{ (int)$id }})">

    {{-- Juz Header Info Card --}}
    <div class="bg-primary text-white rounded-3xl p-6 shadow-lg mb-5 text-center relative overflow-hidden">
        <div class="absolute inset-0 opacity-5 pointer-events-none"></div>
        <div class="relative z-10">
            <p class="text-[10px] uppercase tracking-widest font-bold text-blue-200 mb-1">Al-Qur'an Digital</p>
            <h2 class="text-4xl font-bold font-arabic text-amber-300 leading-relaxed mt-2 mb-2" x-text="juzInfo.arab"></h2>
            <h3 class="text-xl font-extrabold mb-1" x-text="'Juz ' + id"></h3>
            <p class="text-xs text-blue-100 mb-3" x-text="juzInfo.keterangan"></p>
            <div class="inline-block bg-white/15 backdrop-blur-md rounded-full px-4 py-1 text-[11px] uppercase tracking-wider font-bold border border-white/20">
                <span x-text="surahDalamJuz.length + ' Surah'"></span>
            </div>
        </div>
    </div>

    {{-- Navigasi Juz --}}
    <div class="flex items-center justify-between mb-4 gap-2">
        <a x-show="id > 1" :href="'/app/quran/juz/' + (id - 1)"
            class="flex items-center gap-1 px-4 py-2 rounded-xl bg-white border border-outline-variant text-xs font-bold text-on-surface-variant hover:bg-primary hover:text-on-primary hover:border-primary transition-all shadow-sm">
            <span class="material-symbols-outlined text-[18px]">chevron_left</span>
            <span x-text="'Juz ' + (id - 1)"></span>
        </a>
        <div x-show="id <= 1" class="flex-1"></div>

        <a href="/app/quran" class="flex items-center gap-1 px-4 py-2 rounded-xl bg-white border border-outline-variant text-xs font-bold text-on-surface-variant hover:bg-primary hover:text-on-primary transition-all shadow-sm">
            <span class="material-symbols-outlined text-[18px]">menu_book</span>
            Semua Surah
        </a>

        <a x-show="id < 30" :href="'/app/quran/juz/' + (id + 1)"
            class="flex items-center gap-1 px-4 py-2 rounded-xl bg-white border border-outline-variant text-xs font-bold text-on-surface-variant hover:bg-primary hover:text-on-primary hover:border-primary transition-all shadow-sm">
            <span x-text="'Juz ' + (id + 1)"></span>
            <span class="material-symbols-outlined text-[18px]">chevron_right</span>
        </a>
        <div x-show="id >= 30" class="flex-1"></div>
    </div>

    {{-- Daftar Surah dalam Juz ini --}}
    <div class="space-y-2">
        <template x-for="surah in surahDalamJuz" :key="surah.nomor">
            <a :href="`/app/quran/${surah.nomor}`"
                class="flex items-center gap-3.5 bg-white p-3.5 rounded-2xl shadow-sm border border-slate-100 hover:border-primary/40 hover:shadow-md transition-all group active:scale-[0.98]">
                {{-- Nomor Surah --}}
                <div class="w-10 h-10 flex-shrink-0 bg-primary/10 text-primary rounded-xl flex items-center justify-center font-extrabold text-xs group-hover:bg-primary group-hover:text-on-primary transition-colors">
                    <span x-text="surah.nomor"></span>
                </div>
                {{-- Info --}}
                <div class="flex-1 min-w-0">
                    <h3 class="font-bold text-on-surface text-sm group-hover:text-primary transition-colors truncate" x-text="surah.namaLatin"></h3>
                    <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                        <span class="text-[10px] text-outline truncate" x-text="surah.arti"></span>
                        <span class="text-slate-300 text-[10px]">•</span>
                        <span class="text-[10px] text-outline whitespace-nowrap" x-text="`${surah.jumlahAyat} Ayat`"></span>
                        <span class="text-slate-300 text-[10px]">•</span>
                        <span class="text-[10px] px-1.5 py-0.5 rounded-full whitespace-nowrap"
                            :class="surah.tipe === 'Makkiyyah' ? 'bg-primary/10 text-success' : 'bg-orange-100 text-orange-700'"
                            x-text="surah.tipe"></span>
                        {{-- Badge "Lintas Juz" jika surah melewati lebih dari 1 juz --}}
                        <template x-if="surah.juzAkhir !== surah.juzAwal">
                            <span class="text-[10px] px-1.5 py-0.5 rounded-full whitespace-nowrap bg-surface-container text-cobalt border border-blue-100"
                                x-text="`Juz ${surah.juzAwal}–${surah.juzAkhir}`"></span>
                        </template>
                    </div>
                </div>
                {{-- Nama Arab --}}
                <div class="text-right shrink-0">
                    <p class="font-bold text-primary text-lg font-arabic leading-relaxed pt-1" x-text="surah.nama"></p>
                </div>
            </a>
        </template>

        <div x-show="surahDalamJuz.length === 0"
            class="text-center py-16 text-outline bg-white rounded-2xl border border-dashed border-outline-variant">
            <span class="material-symbols-outlined text-4xl text-slate-300 mb-2">search_off</span>
            <p class="text-xs font-medium">Tidak ada surah ditemukan untuk Juz ini</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('juzApp', (id) => ({
        id: id,

        // Info & nama Arab tiap Juz
        juzMeta: [
            { no:  1, arab:'الۤمۤ',                   keterangan:'Al-Fatihah 1 – Al-Baqarah 141' },
            { no:  2, arab:'سَيَقُولُ',                keterangan:'Al-Baqarah 142 – Al-Baqarah 252' },
            { no:  3, arab:'تِلۡكَ ٱلرُّسُلُ',        keterangan:'Al-Baqarah 253 – Ali Imran 92' },
            { no:  4, arab:'لَن تَنَالُواْ',           keterangan:'Ali Imran 93 – An-Nisa\' 23' },
            { no:  5, arab:'وَٱلۡمُحۡصَنَٰتُ',        keterangan:'An-Nisa\' 24 – An-Nisa\' 147' },
            { no:  6, arab:'لَا يُحِبُّ ٱللَّهُ',     keterangan:'An-Nisa\' 148 – Al-Ma\'idah 81' },
            { no:  7, arab:'وَإِذَا سَمِعُواْ',        keterangan:'Al-Ma\'idah 82 – Al-An\'am 110' },
            { no:  8, arab:'وَلَوۡ أَنَّنَا',          keterangan:'Al-An\'am 111 – Al-A\'raf 87' },
            { no:  9, arab:'قَالَ ٱلۡمَلَأُ',          keterangan:'Al-A\'raf 88 – Al-Anfal 40' },
            { no: 10, arab:'وَٱعۡلَمُوٓاْ',            keterangan:'Al-Anfal 41 – At-Taubah 92' },
            { no: 11, arab:'يَعۡتَذِرُونَ',            keterangan:'At-Taubah 93 – Hud 5' },
            { no: 12, arab:'وَمَا مِن دَآبَّةٍ',       keterangan:'Hud 6 – Yusuf 52' },
            { no: 13, arab:'وَمَآ أُبَرِّئُ',          keterangan:'Yusuf 53 – Ibrahim 52' },
            { no: 14, arab:'رُبَمَا',                   keterangan:'Al-Hijr 1 – An-Nahl 128' },
            { no: 15, arab:'سُبۡحَٰنَ ٱلَّذِيٓ',      keterangan:'Al-Isra\' 1 – Al-Kahf 74' },
            { no: 16, arab:'قَالَ أَلَمۡ',              keterangan:'Al-Kahf 75 – Ta Ha 135' },
            { no: 17, arab:'ٱقۡتَرَبَ لِلنَّاسِ',      keterangan:'Al-Anbiya\' 1 – Al-Hajj 78' },
            { no: 18, arab:'قَدۡ أَفۡلَحَ',             keterangan:'Al-Mu\'minun 1 – Al-Furqan 20' },
            { no: 19, arab:'وَقَالَ ٱلَّذِينَ',        keterangan:'Al-Furqan 21 – An-Naml 55' },
            { no: 20, arab:'أَمَّن خَلَقَ',             keterangan:'An-Naml 56 – Al-Qasas 88' },
            { no: 21, arab:'ٱتۡلُ مَآ أُوحِيَ',        keterangan:'Al-\'Ankabut 45 – Al-Ahzab 30' },
            { no: 22, arab:'وَمَن يَقۡنُتۡ',           keterangan:'Al-Ahzab 31 – Ya Sin 27' },
            { no: 23, arab:'وَمَآ لِيَ',               keterangan:'Ya Sin 28 – Az-Zumar 31' },
            { no: 24, arab:'فَمَن أَظۡلَمُ',           keterangan:'Az-Zumar 32 – Fussilat 46' },
            { no: 25, arab:'إِلَيۡهِ يُرَدُّ',         keterangan:'Fussilat 47 – Al-Jasiyah 37' },
            { no: 26, arab:'حمٓ',                       keterangan:'Al-Ahqaf 1 – Az-Zariyat 30' },
            { no: 27, arab:'قَالَ فَمَا خَطۡبُكُمۡ',  keterangan:'Az-Zariyat 31 – Al-Hadid 29' },
            { no: 28, arab:'قَدۡ سَمِعَ ٱللَّهُ',     keterangan:'Al-Mujadilah 1 – At-Tahrim 12' },
            { no: 29, arab:'تَبَٰرَكَ ٱلَّذِي',        keterangan:'Al-Mulk 1 – Al-Mursalat 50' },
            { no: 30, arab:'عَمَّ يَتَسَآءَلُونَ',    keterangan:'An-Naba\' 1 – An-Nas 6' },
        ],

        // Data lengkap 114 surah dengan info juz
        allSurahs: [
            {nomor:1,  nama:"الفاتحة",   namaLatin:"Al-Fatihah",     jumlahAyat:7,   arti:"Pembukaan",                 juzAwal:1,  juzAkhir:1,  tipe:"Makkiyyah"},
            {nomor:2,  nama:"البقرة",    namaLatin:"Al-Baqarah",     jumlahAyat:286, arti:"Sapi Betina",               juzAwal:1,  juzAkhir:3,  tipe:"Madaniyyah"},
            {nomor:3,  nama:"آل عمران", namaLatin:"Ali 'Imran",     jumlahAyat:200, arti:"Keluarga Imran",            juzAwal:3,  juzAkhir:4,  tipe:"Madaniyyah"},
            {nomor:4,  nama:"النساء",    namaLatin:"An-Nisa'",       jumlahAyat:176, arti:"Wanita",                    juzAwal:4,  juzAkhir:5,  tipe:"Makkiyyah"},
            {nomor:5,  nama:"المائدة",   namaLatin:"Al-Ma'idah",     jumlahAyat:120, arti:"Hidangan",                  juzAwal:6,  juzAkhir:7,  tipe:"Makkiyyah"},
            {nomor:6,  nama:"الأنعام",   namaLatin:"Al-An'am",       jumlahAyat:165, arti:"Binatang Ternak",            juzAwal:7,  juzAkhir:8,  tipe:"Makkiyyah"},
            {nomor:7,  nama:"الأعراف",   namaLatin:"Al-A'raf",       jumlahAyat:206, arti:"Tempat Tertinggi",           juzAwal:8,  juzAkhir:9,  tipe:"Makkiyyah"},
            {nomor:8,  nama:"الأنفال",   namaLatin:"Al-Anfal",       jumlahAyat:75,  arti:"Rampasan Perang",           juzAwal:9,  juzAkhir:10, tipe:"Makkiyyah"},
            {nomor:9,  nama:"التوبة",    namaLatin:"At-Taubah",      jumlahAyat:129, arti:"Pengampunan",               juzAwal:10, juzAkhir:11, tipe:"Makkiyyah"},
            {nomor:10, nama:"يونس",      namaLatin:"Yunus",          jumlahAyat:109, arti:"Nabi Yunus",                 juzAwal:11, juzAkhir:11, tipe:"Makkiyyah"},
            {nomor:11, nama:"هود",       namaLatin:"Hud",            jumlahAyat:123, arti:"Nabi Hud",                   juzAwal:11, juzAkhir:12, tipe:"Makkiyyah"},
            {nomor:12, nama:"يوسف",      namaLatin:"Yusuf",          jumlahAyat:111, arti:"Nabi Yusuf",                 juzAwal:12, juzAkhir:13, tipe:"Makkiyyah"},
            {nomor:13, nama:"الرعد",     namaLatin:"Ar-Ra'd",        jumlahAyat:43,  arti:"Guruh",                     juzAwal:13, juzAkhir:13, tipe:"Makkiyyah"},
            {nomor:14, nama:"إبراهيم",   namaLatin:"Ibrahim",        jumlahAyat:52,  arti:"Nabi Ibrahim",              juzAwal:13, juzAkhir:13, tipe:"Makkiyyah"},
            {nomor:15, nama:"الحجر",     namaLatin:"Al-Hijr",        jumlahAyat:99,  arti:"Al-Hijr",                   juzAwal:14, juzAkhir:14, tipe:"Makkiyyah"},
            {nomor:16, nama:"النحل",     namaLatin:"An-Nahl",        jumlahAyat:128, arti:"Lebah",                     juzAwal:14, juzAkhir:14, tipe:"Makkiyyah"},
            {nomor:17, nama:"الإسراء",   namaLatin:"Al-Isra'",       jumlahAyat:111, arti:"Perjalanan Malam",          juzAwal:15, juzAkhir:15, tipe:"Makkiyyah"},
            {nomor:18, nama:"الكهف",     namaLatin:"Al-Kahf",        jumlahAyat:110, arti:"Gua",                       juzAwal:15, juzAkhir:16, tipe:"Makkiyyah"},
            {nomor:19, nama:"مريم",      namaLatin:"Maryam",         jumlahAyat:98,  arti:"Maryam",                    juzAwal:16, juzAkhir:16, tipe:"Makkiyyah"},
            {nomor:20, nama:"طه",        namaLatin:"Ta Ha",          jumlahAyat:135, arti:"Ta Ha",                     juzAwal:16, juzAkhir:16, tipe:"Makkiyyah"},
            {nomor:21, nama:"الأنبياء",  namaLatin:"Al-Anbiya'",     jumlahAyat:112, arti:"Para Nabi",                 juzAwal:17, juzAkhir:17, tipe:"Makkiyyah"},
            {nomor:22, nama:"الحج",      namaLatin:"Al-Hajj",        jumlahAyat:78,  arti:"Haji",                      juzAwal:17, juzAkhir:17, tipe:"Makkiyyah"},
            {nomor:23, nama:"المؤمنون",  namaLatin:"Al-Mu'minun",    jumlahAyat:118, arti:"Orang-Orang Beriman",       juzAwal:18, juzAkhir:18, tipe:"Makkiyyah"},
            {nomor:24, nama:"النور",     namaLatin:"An-Nur",         jumlahAyat:64,  arti:"Cahaya",                    juzAwal:18, juzAkhir:18, tipe:"Madaniyyah"},
            {nomor:25, nama:"الفرقان",   namaLatin:"Al-Furqan",      jumlahAyat:77,  arti:"Pembeda",                   juzAwal:18, juzAkhir:19, tipe:"Makkiyyah"},
            {nomor:26, nama:"الشعراء",   namaLatin:"Asy-Syu'ara'",   jumlahAyat:227, arti:"Para Penyair",              juzAwal:19, juzAkhir:19, tipe:"Makkiyyah"},
            {nomor:27, nama:"النمل",     namaLatin:"An-Naml",        jumlahAyat:93,  arti:"Semut",                     juzAwal:19, juzAkhir:20, tipe:"Makkiyyah"},
            {nomor:28, nama:"القصص",     namaLatin:"Al-Qasas",       jumlahAyat:88,  arti:"Kisah-Kisah",               juzAwal:20, juzAkhir:20, tipe:"Makkiyyah"},
            {nomor:29, nama:"العنكبوت",  namaLatin:"Al-'Ankabut",    jumlahAyat:69,  arti:"Laba-Laba",                 juzAwal:20, juzAkhir:21, tipe:"Makkiyyah"},
            {nomor:30, nama:"الروم",     namaLatin:"Ar-Rum",         jumlahAyat:60,  arti:"Bangsa Romawi",             juzAwal:21, juzAkhir:21, tipe:"Makkiyyah"},
            {nomor:31, nama:"لقمان",     namaLatin:"Luqman",         jumlahAyat:34,  arti:"Luqman",                    juzAwal:21, juzAkhir:21, tipe:"Makkiyyah"},
            {nomor:32, nama:"السجدة",    namaLatin:"As-Sajdah",      jumlahAyat:30,  arti:"Sujud",                     juzAwal:21, juzAkhir:21, tipe:"Makkiyyah"},
            {nomor:33, nama:"الأحزاب",   namaLatin:"Al-Ahzab",       jumlahAyat:73,  arti:"Golongan-Golongan",         juzAwal:21, juzAkhir:22, tipe:"Madaniyyah"},
            {nomor:34, nama:"سبإ",       namaLatin:"Saba'",          jumlahAyat:54,  arti:"Kaum Saba'",                juzAwal:22, juzAkhir:22, tipe:"Makkiyyah"},
            {nomor:35, nama:"فاطر",      namaLatin:"Fatir",          jumlahAyat:45,  arti:"Pencipta",                  juzAwal:22, juzAkhir:22, tipe:"Makkiyyah"},
            {nomor:36, nama:"يس",        namaLatin:"Ya Sin",         jumlahAyat:83,  arti:"Ya Sin",                    juzAwal:22, juzAkhir:23, tipe:"Makkiyyah"},
            {nomor:37, nama:"الصافات",   namaLatin:"As-Saffat",      jumlahAyat:182, arti:"Yang Bershaf-Shaf",         juzAwal:23, juzAkhir:23, tipe:"Makkiyyah"},
            {nomor:38, nama:"ص",         namaLatin:"Sad",            jumlahAyat:88,  arti:"Huruf Shad",                juzAwal:23, juzAkhir:23, tipe:"Makkiyyah"},
            {nomor:39, nama:"الزمر",     namaLatin:"Az-Zumar",       jumlahAyat:75,  arti:"Rombongan-Rombongan",       juzAwal:23, juzAkhir:24, tipe:"Makkiyyah"},
            {nomor:40, nama:"غافر",      namaLatin:"Gafir",          jumlahAyat:85,  arti:"Yang Maha Pengampun",       juzAwal:24, juzAkhir:24, tipe:"Makkiyyah"},
            {nomor:41, nama:"فصلت",      namaLatin:"Fussilat",       jumlahAyat:54,  arti:"Yang Dijelaskan",           juzAwal:24, juzAkhir:25, tipe:"Makkiyyah"},
            {nomor:42, nama:"الشورى",    namaLatin:"Asy-Syura",      jumlahAyat:53,  arti:"Musyawarah",                juzAwal:25, juzAkhir:25, tipe:"Makkiyyah"},
            {nomor:43, nama:"الزخرف",    namaLatin:"Az-Zukhruf",     jumlahAyat:89,  arti:"Perhiasan",                 juzAwal:25, juzAkhir:25, tipe:"Makkiyyah"},
            {nomor:44, nama:"الدخان",    namaLatin:"Ad-Dukhan",      jumlahAyat:59,  arti:"Kabut",                     juzAwal:25, juzAkhir:25, tipe:"Makkiyyah"},
            {nomor:45, nama:"الجاثية",   namaLatin:"Al-Jasiyah",     jumlahAyat:37,  arti:"Yang Berlutut",             juzAwal:25, juzAkhir:25, tipe:"Makkiyyah"},
            {nomor:46, nama:"الأحقاف",   namaLatin:"Al-Ahqaf",       jumlahAyat:35,  arti:"Bukit-Bukit Pasir",         juzAwal:26, juzAkhir:26, tipe:"Makkiyyah"},
            {nomor:47, nama:"محمد",      namaLatin:"Muhammad",       jumlahAyat:38,  arti:"Nabi Muhammad",             juzAwal:26, juzAkhir:26, tipe:"Madaniyyah"},
            {nomor:48, nama:"الفتح",     namaLatin:"Al-Fath",        jumlahAyat:29,  arti:"Kemenangan",                juzAwal:26, juzAkhir:26, tipe:"Madaniyyah"},
            {nomor:49, nama:"الحجرات",   namaLatin:"Al-Hujurat",     jumlahAyat:18,  arti:"Kamar-Kamar",               juzAwal:26, juzAkhir:26, tipe:"Madaniyyah"},
            {nomor:50, nama:"ق",         namaLatin:"Qaf",            jumlahAyat:45,  arti:"Huruf Qaf",                 juzAwal:26, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:51, nama:"الذاريات",  namaLatin:"Az-Zariyat",     jumlahAyat:60,  arti:"Angin yang Menerbangkan",   juzAwal:26, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:52, nama:"الطور",     namaLatin:"At-Tur",         jumlahAyat:49,  arti:"Bukit Sinai",               juzAwal:27, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:53, nama:"النجم",     namaLatin:"An-Najm",        jumlahAyat:62,  arti:"Bintang",                   juzAwal:27, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:54, nama:"القمر",     namaLatin:"Al-Qamar",       jumlahAyat:55,  arti:"Bulan",                     juzAwal:27, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:55, nama:"الرحمن",    namaLatin:"Ar-Rahman",      jumlahAyat:78,  arti:"Yang Maha Pemurah",         juzAwal:27, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:56, nama:"الواقعة",   namaLatin:"Al-Waqi'ah",     jumlahAyat:96,  arti:"Hari Kiamat",               juzAwal:27, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:57, nama:"الحديد",    namaLatin:"Al-Hadid",       jumlahAyat:29,  arti:"Besi",                      juzAwal:27, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:58, nama:"المجادلة",  namaLatin:"Al-Mujadilah",   jumlahAyat:22,  arti:"Wanita yang Mengajukan Gugatan", juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:59, nama:"الحشر",     namaLatin:"Al-Hasyr",       jumlahAyat:24,  arti:"Pengusiran",                juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:60, nama:"الممتحنة",  namaLatin:"Al-Mumtahanah",  jumlahAyat:13,  arti:"Wanita yang Diuji",         juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:61, nama:"الصف",      namaLatin:"As-Saf",         jumlahAyat:14,  arti:"Satu Barisan",              juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:62, nama:"الجمعة",    namaLatin:"Al-Jumu'ah",     jumlahAyat:11,  arti:"Hari Jumat",                juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:63, nama:"المنافقون", namaLatin:"Al-Munafiqun",   jumlahAyat:11,  arti:"Orang-Orang Munafik",       juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:64, nama:"التغابن",   namaLatin:"At-Tagabun",     jumlahAyat:18,  arti:"Hari Dinampakkan Kesalahan",juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:65, nama:"الطلاق",    namaLatin:"At-Talaq",       jumlahAyat:12,  arti:"Talak",                     juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:66, nama:"التحريم",   namaLatin:"At-Tahrim",      jumlahAyat:12,  arti:"Mengharamkan",              juzAwal:28, juzAkhir:28, tipe:"Madaniyyah"},
            {nomor:67, nama:"الملك",     namaLatin:"Al-Mulk",        jumlahAyat:30,  arti:"Kerajaan",                  juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:68, nama:"القلم",     namaLatin:"Al-Qalam",       jumlahAyat:52,  arti:"Pena",                      juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:69, nama:"الحاقة",    namaLatin:"Al-Haqqah",      jumlahAyat:52,  arti:"Hari Kiamat",               juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:70, nama:"المعارج",   namaLatin:"Al-Ma'arij",     jumlahAyat:44,  arti:"Tempat-Tempat Naik",        juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:71, nama:"نوح",       namaLatin:"Nuh",            jumlahAyat:28,  arti:"Nabi Nuh",                  juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:72, nama:"الجن",      namaLatin:"Al-Jinn",        jumlahAyat:28,  arti:"Jin",                       juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:73, nama:"المزمل",    namaLatin:"Al-Muzzammil",   jumlahAyat:20,  arti:"Orang yang Berselimut",     juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:74, nama:"المدثر",    namaLatin:"Al-Muddassir",   jumlahAyat:56,  arti:"Orang yang Berkemul",       juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:75, nama:"القيامة",   namaLatin:"Al-Qiyamah",     jumlahAyat:40,  arti:"Hari Kiamat",               juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:76, nama:"الإنسان",   namaLatin:"Al-Insan",       jumlahAyat:31,  arti:"Manusia",                   juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:77, nama:"المرسلات",  namaLatin:"Al-Mursalat",    jumlahAyat:50,  arti:"Malaikat yang Diutus",      juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:78, nama:"النبإ",     namaLatin:"An-Naba'",       jumlahAyat:40,  arti:"Berita Besar",              juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:79, nama:"النازعات",  namaLatin:"An-Nazi'at",     jumlahAyat:46,  arti:"Malaikat yang Mencabut",    juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:80, nama:"عبس",       namaLatin:"'Abasa",         jumlahAyat:42,  arti:"Ia Bermuka Masam",          juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:81, nama:"التكوير",   namaLatin:"At-Takwir",      jumlahAyat:29,  arti:"Penggulungan",              juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:82, nama:"الانفطار",  namaLatin:"Al-Infitar",     jumlahAyat:19,  arti:"Terbelah",                  juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:83, nama:"المطففين",  namaLatin:"Al-Mutaffifin",  jumlahAyat:36,  arti:"Orang yang Curang",         juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:84, nama:"الانشقاق",  namaLatin:"Al-Insyiqaq",    jumlahAyat:25,  arti:"Terbelah",                  juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:85, nama:"البروج",    namaLatin:"Al-Buruj",       jumlahAyat:22,  arti:"Gugusan Bintang",           juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:86, nama:"الطارق",    namaLatin:"At-Tariq",       jumlahAyat:17,  arti:"Yang Datang di Malam Hari", juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:87, nama:"الأعلى",    namaLatin:"Al-A'la",        jumlahAyat:19,  arti:"Yang Paling Tinggi",        juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:88, nama:"الغاشية",   namaLatin:"Al-Gasyiyah",    jumlahAyat:26,  arti:"Hari Pembalasan",           juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:89, nama:"الفجر",     namaLatin:"Al-Fajr",        jumlahAyat:30,  arti:"Fajar",                     juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:90, nama:"البلد",     namaLatin:"Al-Balad",       jumlahAyat:20,  arti:"Negeri",                    juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:91, nama:"الشمس",     namaLatin:"Asy-Syams",      jumlahAyat:15,  arti:"Matahari",                  juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:92, nama:"الليل",     namaLatin:"Al-Lail",        jumlahAyat:21,  arti:"Malam",                     juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:93, nama:"الضحى",     namaLatin:"Ad-Duha",        jumlahAyat:11,  arti:"Waktu Duha",                juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:94, nama:"الشرح",     namaLatin:"Al-Insyirah",    jumlahAyat:8,   arti:"Melapangkan",               juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:95, nama:"التين",     namaLatin:"At-Tin",         jumlahAyat:8,   arti:"Buah Tin",                  juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:96, nama:"العلق",     namaLatin:"Al-'Alaq",       jumlahAyat:19,  arti:"Segumpal Darah",            juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:97, nama:"القدر",     namaLatin:"Al-Qadr",        jumlahAyat:5,   arti:"Kemuliaan",                 juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:98, nama:"البينة",    namaLatin:"Al-Bayyinah",    jumlahAyat:8,   arti:"Pembuktian",                juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:99, nama:"الزلزلة",   namaLatin:"Az-Zalzalah",    jumlahAyat:8,   arti:"Kegoncangan",               juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:100,nama:"العاديات",  namaLatin:"Al-'Adiyat",     jumlahAyat:11,  arti:"Kuda Perang",               juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:101,nama:"القارعة",   namaLatin:"Al-Qari'ah",     jumlahAyat:11,  arti:"Hari Kiamat",               juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:102,nama:"التكاثر",   namaLatin:"At-Takasur",     jumlahAyat:8,   arti:"Bermegah-Megahan",          juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:103,nama:"العصر",     namaLatin:"Al-'Asr",        jumlahAyat:3,   arti:"Masa",                      juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:104,nama:"الهمزة",    namaLatin:"Al-Humazah",     jumlahAyat:9,   arti:"Pengumpat",                 juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:105,nama:"الفيل",     namaLatin:"Al-Fil",         jumlahAyat:5,   arti:"Gajah",                     juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:106,nama:"قريش",      namaLatin:"Quraisy",        jumlahAyat:4,   arti:"Suku Quraisy",              juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:107,nama:"الماعون",   namaLatin:"Al-Ma'un",       jumlahAyat:7,   arti:"Barang-Barang yang Berguna",juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:108,nama:"الكوثر",    namaLatin:"Al-Kausar",      jumlahAyat:3,   arti:"Nikmat yang Berlimpah",     juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:109,nama:"الكافرون",  namaLatin:"Al-Kafirun",     jumlahAyat:6,   arti:"Orang-Orang Kafir",         juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:110,nama:"النصر",     namaLatin:"An-Nasr",        jumlahAyat:3,   arti:"Pertolongan",               juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:111,nama:"المسد",     namaLatin:"Al-Masad",       jumlahAyat:5,   arti:"Gejolak Api",               juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:112,nama:"الإخلاص",   namaLatin:"Al-Ikhlas",      jumlahAyat:4,   arti:"Ikhlas",                    juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:113,nama:"الفلق",     namaLatin:"Al-Falaq",       jumlahAyat:5,   arti:"Subuh",                     juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:114,nama:"الناس",     namaLatin:"An-Nas",         jumlahAyat:6,   arti:"Manusia",                   juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
        ],

        get juzInfo() {
            return this.juzMeta.find(j => j.no === this.id) || { arab: '', keterangan: '' };
        },

        get surahDalamJuz() {
            // Surah masuk dalam juz ini jika juzAwal <= id <= juzAkhir
            return this.allSurahs.filter(s => s.juzAwal <= this.id && s.juzAkhir >= this.id);
        }
    }));
});
</script>
@endpush