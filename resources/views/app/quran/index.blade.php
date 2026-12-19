@extends('layouts.app-mobile')

@section('title', "Al-Qur'an Digital: DKM HUB")
@section('header_title', "Al-Qur'an Digital")

@section('content')
<div class="px-4 py-4 pb-28" x-data="quranApp()">

    {{-- Header Card --}}
    <div class="bg-primary rounded-3xl p-5 mb-5 text-on-primary shadow-lg relative overflow-hidden">
        <div class="absolute right-4 top-3 text-[80px] opacity-10 font-arabic leading-none">القرآن</div>
        <p class="text-[10px] uppercase font-bold text-blue-200 tracking-widest mb-1">DKM Hub</p>
        <h1 class="text-xl font-extrabold mb-0.5">Al-Qur'an Digital</h1>
                <p class="text-[11px] text-blue-100 opacity-90">114 Surah &bull; 30 Juz &bull; 6.666 Ayat</p>
        <div class="flex gap-2 mt-4">
            <div class="bg-white/20 rounded-xl px-3 py-2 text-center flex-1">
                <p class="text-[10px] text-blue-100">Surah</p>
                <p class="text-base font-extrabold">114</p>
            </div>
            <div class="bg-white/20 rounded-xl px-3 py-2 text-center flex-1">
                <p class="text-[10px] text-blue-100">Juz</p>
                <p class="text-base font-extrabold">30</p>
            </div>
            <div class="bg-white/20 rounded-xl px-3 py-2 text-center flex-1">
                <p class="text-[10px] text-blue-100">Ayat</p>
                <p class="text-base font-extrabold">6.666</p>
            </div>
        </div>
    </div>

    {{-- Search Bar & Juz Filter --}}
    <div class="sticky top-0 z-20 bg-surface pb-3">
        <div class="flex gap-2 items-center">
            <div class="relative flex-1">
                <input type="text" x-model="searchQuery" placeholder="Cari surah (misal: Al-Kahf, Yasin, 18)..."
                    class="w-full bg-white border border-outline-variant rounded-xl pl-10 pr-4 py-3 text-xs focus:border-primary focus:ring focus:ring-primary/20 shadow-sm transition-all">
                <span class="material-symbols-outlined absolute left-3 top-2.5 text-outline text-xl">search</span>
            </div>

            {{-- Juz Dropdown Custom --}}
            <div class="relative shrink-0" x-data="juzDropdown()" @click.outside="open = false">
                <button @click="open = !open" type="button"
                    class="flex items-center gap-1.5 bg-primary text-on-primary font-bold rounded-xl px-3 py-3 text-xs shadow-md focus:outline-none min-w-[72px] justify-between">
                    <span x-text="selected ? 'Juz ' + selected : 'Juz'" class="whitespace-nowrap"></span>
                    <span class="material-symbols-outlined text-base transition-transform duration-200" :class="open ? 'rotate-180' : ''">arrow_drop_down</span>
                </button>
                {{-- Dropdown Panel --}}
                <div x-show="open" x-transition
                    class="absolute right-0 top-full mt-1.5 w-56 bg-white rounded-2xl shadow-xl border border-slate-100 z-50 overflow-y-auto"
                    style="max-height: 320px;" x-cloak>
                    <template x-for="juz in juzList" :key="juz.no">
                        <button type="button"
                            @click="go(juz.no)"
                            class="w-full flex items-center justify-between px-4 py-2.5 hover:bg-primary/5 transition-colors"
                            :class="selected == juz.no ? 'bg-primary/10' : ''">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-full flex items-center justify-center text-[11px] font-extrabold shrink-0"
                                    :class="selected == juz.no ? 'bg-primary text-on-primary' : 'bg-surface-container-low text-on-surface-variant'"
                                    x-text="juz.no"></span>
                                <span class="text-[11px] font-semibold text-on-surface-variant" x-text="'Juz ' + juz.no"></span>
                            </div>
                            <span class="font-arabic text-sm text-primary leading-none" x-text="juz.arab"></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        {{-- Filter Badges --}}
        <div class="flex gap-2 mt-2.5 overflow-x-auto pb-1 scrollbar-hide">
            <button @click="filterType = ''"
                :class="filterType === '' ? 'bg-primary text-on-primary' : 'bg-surface text-on-surface-variant border border-outline-variant'"
                class="shrink-0 px-3 py-1.5 rounded-full text-[10px] font-bold transition-colors">Semua</button>
            <button @click="filterType = 'Makkiyyah'"
                :class="filterType === 'Makkiyyah' ? 'bg-primary text-on-primary' : 'bg-surface text-on-surface-variant border border-outline-variant'"
                class="shrink-0 px-3 py-1.5 rounded-full text-[10px] font-bold transition-colors">Makkiyyah</button>
            <button @click="filterType = 'Madaniyyah'"
                :class="filterType === 'Madaniyyah' ? 'bg-primary text-on-primary' : 'bg-surface text-on-surface-variant border border-outline-variant'"
                class="shrink-0 px-3 py-1.5 rounded-full text-[10px] font-bold transition-colors">Madaniyyah</button>
        </div>
    </div>

    {{-- Surah List --}}
    <div class="space-y-2 mt-1">
        <template x-for="surah in filteredSurahs" :key="surah.nomor">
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
                        <span class="text-[10px] text-outline whitespace-nowrap" x-text="`Juz ${surah.juzAwal}${surah.juzAkhir && surah.juzAkhir !== surah.juzAwal ? '–'+surah.juzAkhir : ''}`"></span>
                        <span class="text-slate-300 text-[10px]">•</span>
                        <span class="text-[10px] px-1.5 py-0.5 rounded-full whitespace-nowrap"
                            :class="surah.tipe === 'Makkiyyah' ? 'bg-primary/10 text-success' : 'bg-orange-100 text-orange-700'"
                            x-text="surah.tipe"></span>
                    </div>
                </div>
                {{-- Nama Arab --}}
                <div class="text-right shrink-0">
                    <p class="font-bold text-primary text-lg font-arabic leading-none" x-text="surah.nama"></p>
                </div>
            </a>
        </template>

        <div x-show="filteredSurahs.length === 0"
            class="text-center py-16 text-outline bg-white rounded-2xl border border-dashed border-outline-variant">
            <span class="material-symbols-outlined text-4xl text-slate-300 mb-2">search_off</span>
            <p class="text-xs font-medium">Surah tidak ditemukan</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {

    // ── Juz Dropdown ──────────────────────────────────────────────────────────
    Alpine.data('juzDropdown', () => ({
        open: false,
        selected: null,
        juzList: [
            { no:  1, arab: 'الۤمۤ' },
            { no:  2, arab: 'سَيَقُولُ' },
            { no:  3, arab: 'تِلۡكَ ٱلرُّسُلُ' },
            { no:  4, arab: 'لَن تَنَالُواْ' },
            { no:  5, arab: 'وَٱلۡمُحۡصَنَٰتُ' },
            { no:  6, arab: 'لَا يُحِبُّ ٱللَّهُ' },
            { no:  7, arab: 'وَإِذَا سَمِعُواْ' },
            { no:  8, arab: 'وَلَوۡ أَنَّنَا' },
            { no:  9, arab: 'قَالَ ٱلۡمَلَأُ' },
            { no: 10, arab: 'وَٱعۡلَمُوٓاْ' },
            { no: 11, arab: 'يَعۡتَذِرُونَ' },
            { no: 12, arab: 'وَمَا مِن دَآبَّةٍ' },
            { no: 13, arab: 'وَمَآ أُبَرِّئُ' },
            { no: 14, arab: 'رُبَمَا' },
            { no: 15, arab: 'سُبۡحَٰنَ ٱلَّذِيٓ' },
            { no: 16, arab: 'قَالَ أَلَمۡ' },
            { no: 17, arab: 'ٱقۡتَرَبَ لِلنَّاسِ' },
            { no: 18, arab: 'قَدۡ أَفۡلَحَ' },
            { no: 19, arab: 'وَقَالَ ٱلَّذِينَ' },
            { no: 20, arab: 'أَمَّن خَلَقَ' },
            { no: 21, arab: 'ٱتۡلُ مَآ أُوحِيَ' },
            { no: 22, arab: 'وَمَن يَقۡنُتۡ' },
            { no: 23, arab: 'وَمَآ لِيَ' },
            { no: 24, arab: 'فَمَن أَظۡلَمُ' },
            { no: 25, arab: 'إِلَيۡهِ يُرَدُّ' },
            { no: 26, arab: 'حمٓ' },
            { no: 27, arab: 'قَالَ فَمَا خَطۡبُكُمۡ' },
            { no: 28, arab: 'قَدۡ سَمِعَ ٱللَّهُ' },
            { no: 29, arab: 'تَبَٰرَكَ ٱلَّذِي' },
            { no: 30, arab: 'عَمَّ يَتَسَآءَلُونَ' },
        ],
        go(no) {
            this.selected = no;
            this.open = false;
            window.location.href = '/app/quran/juz/' + no;
        }
    }));

    // ── Quran App ─────────────────────────────────────────────────────────────
    Alpine.data('quranApp', () => ({
        searchQuery: '',
        filterType: '',

        // Data lengkap 114 surah sesuai urutan mushaf Al-Quran
        // juzAwal = Juz pertama surah ini, juzAkhir = Juz terakhir (bila lintas juz)
        // tipe: Makkiyyah / Madaniyyah (sesuai 8 surah Madaniyyah yang ditetapkan)
        surahs: [
            {nomor:1,  nama:"الفاتحة",        namaLatin:"Al-Fatihah",      jumlahAyat:7,   arti:"Pembukaan",                    juzAwal:1,  juzAkhir:1,  tipe:"Makkiyyah"},
            {nomor:2,  nama:"البقرة",          namaLatin:"Al-Baqarah",      jumlahAyat:286, arti:"Sapi Betina",                   juzAwal:1,  juzAkhir:3,  tipe:"Madaniyyah"},
            {nomor:3,  nama:"آل عمران",        namaLatin:"Ali 'Imran",      jumlahAyat:200, arti:"Keluarga Imran",                juzAwal:3,  juzAkhir:4,  tipe:"Madaniyyah"},
            {nomor:4,  nama:"النساء",          namaLatin:"An-Nisa'",        jumlahAyat:176, arti:"Wanita",                       juzAwal:4,  juzAkhir:5,  tipe:"Makkiyyah"},
            {nomor:5,  nama:"المائدة",         namaLatin:"Al-Ma'idah",      jumlahAyat:120, arti:"Hidangan",                     juzAwal:6,  juzAkhir:7,  tipe:"Makkiyyah"},
            {nomor:6,  nama:"الأنعام",         namaLatin:"Al-An'am",        jumlahAyat:165, arti:"Binatang Ternak",               juzAwal:7,  juzAkhir:8,  tipe:"Makkiyyah"},
            {nomor:7,  nama:"الأعراف",         namaLatin:"Al-A'raf",        jumlahAyat:206, arti:"Tempat Tertinggi",              juzAwal:8,  juzAkhir:9,  tipe:"Makkiyyah"},
            {nomor:8,  nama:"الأنفال",         namaLatin:"Al-Anfal",        jumlahAyat:75,  arti:"Rampasan Perang",              juzAwal:9,  juzAkhir:10, tipe:"Makkiyyah"},
            {nomor:9,  nama:"التوبة",          namaLatin:"At-Taubah",       jumlahAyat:129, arti:"Pengampunan",                  juzAwal:10, juzAkhir:11, tipe:"Makkiyyah"},
            {nomor:10, nama:"يونس",            namaLatin:"Yunus",           jumlahAyat:109, arti:"Nabi Yunus",                   juzAwal:11, juzAkhir:11, tipe:"Makkiyyah"},
            {nomor:11, nama:"هود",             namaLatin:"Hud",             jumlahAyat:123, arti:"Nabi Hud",                     juzAwal:11, juzAkhir:12, tipe:"Makkiyyah"},
            {nomor:12, nama:"يوسف",            namaLatin:"Yusuf",           jumlahAyat:111, arti:"Nabi Yusuf",                   juzAwal:12, juzAkhir:13, tipe:"Makkiyyah"},
            {nomor:13, nama:"الرعد",           namaLatin:"Ar-Ra'd",         jumlahAyat:43,  arti:"Guruh",                        juzAwal:13, juzAkhir:13, tipe:"Makkiyyah"},
            {nomor:14, nama:"إبراهيم",         namaLatin:"Ibrahim",         jumlahAyat:52,  arti:"Nabi Ibrahim",                 juzAwal:13, juzAkhir:13, tipe:"Makkiyyah"},
            {nomor:15, nama:"الحجر",           namaLatin:"Al-Hijr",         jumlahAyat:99,  arti:"Al-Hijr",                      juzAwal:14, juzAkhir:14, tipe:"Makkiyyah"},
            {nomor:16, nama:"النحل",           namaLatin:"An-Nahl",         jumlahAyat:128, arti:"Lebah",                        juzAwal:14, juzAkhir:14, tipe:"Makkiyyah"},
            {nomor:17, nama:"الإسراء",         namaLatin:"Al-Isra'",        jumlahAyat:111, arti:"Perjalanan Malam",             juzAwal:15, juzAkhir:15, tipe:"Makkiyyah"},
            {nomor:18, nama:"الكهف",           namaLatin:"Al-Kahf",         jumlahAyat:110, arti:"Gua",                          juzAwal:15, juzAkhir:16, tipe:"Makkiyyah"},
            {nomor:19, nama:"مريم",            namaLatin:"Maryam",          jumlahAyat:98,  arti:"Maryam",                       juzAwal:16, juzAkhir:16, tipe:"Makkiyyah"},
            {nomor:20, nama:"طه",              namaLatin:"Ta Ha",           jumlahAyat:135, arti:"Ta Ha",                        juzAwal:16, juzAkhir:16, tipe:"Makkiyyah"},
            {nomor:21, nama:"الأنبياء",        namaLatin:"Al-Anbiya'",      jumlahAyat:112, arti:"Para Nabi",                    juzAwal:17, juzAkhir:17, tipe:"Makkiyyah"},
            {nomor:22, nama:"الحج",            namaLatin:"Al-Hajj",         jumlahAyat:78,  arti:"Haji",                         juzAwal:17, juzAkhir:17, tipe:"Makkiyyah"},
            {nomor:23, nama:"المؤمنون",        namaLatin:"Al-Mu'minun",     jumlahAyat:118, arti:"Orang-Orang Beriman",          juzAwal:18, juzAkhir:18, tipe:"Makkiyyah"},
            {nomor:24, nama:"النور",           namaLatin:"An-Nur",          jumlahAyat:64,  arti:"Cahaya",                       juzAwal:18, juzAkhir:18, tipe:"Madaniyyah"},
            {nomor:25, nama:"الفرقان",         namaLatin:"Al-Furqan",       jumlahAyat:77,  arti:"Pembeda",                      juzAwal:18, juzAkhir:19, tipe:"Makkiyyah"},
            {nomor:26, nama:"الشعراء",         namaLatin:"Asy-Syu'ara'",    jumlahAyat:227, arti:"Para Penyair",                 juzAwal:19, juzAkhir:19, tipe:"Makkiyyah"},
            {nomor:27, nama:"النمل",           namaLatin:"An-Naml",         jumlahAyat:93,  arti:"Semut",                        juzAwal:19, juzAkhir:20, tipe:"Makkiyyah"},
            {nomor:28, nama:"القصص",           namaLatin:"Al-Qasas",        jumlahAyat:88,  arti:"Kisah-Kisah",                  juzAwal:20, juzAkhir:20, tipe:"Makkiyyah"},
            {nomor:29, nama:"العنكبوت",        namaLatin:"Al-'Ankabut",     jumlahAyat:69,  arti:"Laba-Laba",                    juzAwal:20, juzAkhir:21, tipe:"Makkiyyah"},
            {nomor:30, nama:"الروم",           namaLatin:"Ar-Rum",          jumlahAyat:60,  arti:"Bangsa Romawi",                juzAwal:21, juzAkhir:21, tipe:"Makkiyyah"},
            {nomor:31, nama:"لقمان",           namaLatin:"Luqman",          jumlahAyat:34,  arti:"Luqman",                       juzAwal:21, juzAkhir:21, tipe:"Makkiyyah"},
            {nomor:32, nama:"السجدة",          namaLatin:"As-Sajdah",       jumlahAyat:30,  arti:"Sujud",                        juzAwal:21, juzAkhir:21, tipe:"Makkiyyah"},
            {nomor:33, nama:"الأحزاب",         namaLatin:"Al-Ahzab",        jumlahAyat:73,  arti:"Golongan-Golongan",            juzAwal:21, juzAkhir:22, tipe:"Madaniyyah"},
            {nomor:34, nama:"سبإ",             namaLatin:"Saba'",           jumlahAyat:54,  arti:"Kaum Saba'",                   juzAwal:22, juzAkhir:22, tipe:"Makkiyyah"},
            {nomor:35, nama:"فاطر",            namaLatin:"Fatir",           jumlahAyat:45,  arti:"Pencipta",                     juzAwal:22, juzAkhir:22, tipe:"Makkiyyah"},
            {nomor:36, nama:"يس",              namaLatin:"Ya Sin",          jumlahAyat:83,  arti:"Ya Sin",                       juzAwal:22, juzAkhir:23, tipe:"Makkiyyah"},
            {nomor:37, nama:"الصافات",         namaLatin:"As-Saffat",       jumlahAyat:182, arti:"Yang Bershaf-Shaf",            juzAwal:23, juzAkhir:23, tipe:"Makkiyyah"},
            {nomor:38, nama:"ص",               namaLatin:"Sad",             jumlahAyat:88,  arti:"Huruf Shad",                   juzAwal:23, juzAkhir:23, tipe:"Makkiyyah"},
            {nomor:39, nama:"الزمر",           namaLatin:"Az-Zumar",        jumlahAyat:75,  arti:"Rombongan-Rombongan",          juzAwal:23, juzAkhir:24, tipe:"Makkiyyah"},
            {nomor:40, nama:"غافر",            namaLatin:"Gafir",           jumlahAyat:85,  arti:"Yang Maha Pengampun",          juzAwal:24, juzAkhir:24, tipe:"Makkiyyah"},
            {nomor:41, nama:"فصلت",            namaLatin:"Fussilat",        jumlahAyat:54,  arti:"Yang Dijelaskan",              juzAwal:24, juzAkhir:25, tipe:"Makkiyyah"},
            {nomor:42, nama:"الشورى",          namaLatin:"Asy-Syura",       jumlahAyat:53,  arti:"Musyawarah",                   juzAwal:25, juzAkhir:25, tipe:"Makkiyyah"},
            {nomor:43, nama:"الزخرف",          namaLatin:"Az-Zukhruf",      jumlahAyat:89,  arti:"Perhiasan",                    juzAwal:25, juzAkhir:25, tipe:"Makkiyyah"},
            {nomor:44, nama:"الدخان",          namaLatin:"Ad-Dukhan",       jumlahAyat:59,  arti:"Kabut",                        juzAwal:25, juzAkhir:25, tipe:"Makkiyyah"},
            {nomor:45, nama:"الجاثية",         namaLatin:"Al-Jasiyah",      jumlahAyat:37,  arti:"Yang Berlutut",                juzAwal:25, juzAkhir:25, tipe:"Makkiyyah"},
            {nomor:46, nama:"الأحقاف",         namaLatin:"Al-Ahqaf",        jumlahAyat:35,  arti:"Bukit-Bukit Pasir",            juzAwal:26, juzAkhir:26, tipe:"Makkiyyah"},
            {nomor:47, nama:"محمد",            namaLatin:"Muhammad",        jumlahAyat:38,  arti:"Nabi Muhammad",                juzAwal:26, juzAkhir:26, tipe:"Madaniyyah"},
            {nomor:48, nama:"الفتح",           namaLatin:"Al-Fath",         jumlahAyat:29,  arti:"Kemenangan",                   juzAwal:26, juzAkhir:26, tipe:"Madaniyyah"},
            {nomor:49, nama:"الحجرات",         namaLatin:"Al-Hujurat",      jumlahAyat:18,  arti:"Kamar-Kamar",                  juzAwal:26, juzAkhir:26, tipe:"Madaniyyah"},
            {nomor:50, nama:"ق",               namaLatin:"Qaf",             jumlahAyat:45,  arti:"Huruf Qaf",                    juzAwal:26, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:51, nama:"الذاريات",        namaLatin:"Az-Zariyat",      jumlahAyat:60,  arti:"Angin yang Menerbangkan",      juzAwal:26, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:52, nama:"الطور",           namaLatin:"At-Tur",          jumlahAyat:49,  arti:"Bukit Sinai",                  juzAwal:27, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:53, nama:"النجم",           namaLatin:"An-Najm",         jumlahAyat:62,  arti:"Bintang",                      juzAwal:27, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:54, nama:"القمر",           namaLatin:"Al-Qamar",        jumlahAyat:55,  arti:"Bulan",                        juzAwal:27, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:55, nama:"الرحمن",          namaLatin:"Ar-Rahman",       jumlahAyat:78,  arti:"Yang Maha Pemurah",            juzAwal:27, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:56, nama:"الواقعة",         namaLatin:"Al-Waqi'ah",      jumlahAyat:96,  arti:"Hari Kiamat",                  juzAwal:27, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:57, nama:"الحديد",          namaLatin:"Al-Hadid",        jumlahAyat:29,  arti:"Besi",                         juzAwal:27, juzAkhir:27, tipe:"Makkiyyah"},
            {nomor:58, nama:"المجادلة",        namaLatin:"Al-Mujadilah",    jumlahAyat:22,  arti:"Wanita yang Mengajukan Gugatan",juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:59, nama:"الحشر",           namaLatin:"Al-Hasyr",        jumlahAyat:24,  arti:"Pengusiran",                   juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:60, nama:"الممتحنة",        namaLatin:"Al-Mumtahanah",   jumlahAyat:13,  arti:"Wanita yang Diuji",            juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:61, nama:"الصف",            namaLatin:"As-Saf",          jumlahAyat:14,  arti:"Satu Barisan",                 juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:62, nama:"الجمعة",          namaLatin:"Al-Jumu'ah",      jumlahAyat:11,  arti:"Hari Jumat",                   juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:63, nama:"المنافقون",       namaLatin:"Al-Munafiqun",    jumlahAyat:11,  arti:"Orang-Orang Munafik",          juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:64, nama:"التغابن",         namaLatin:"At-Tagabun",      jumlahAyat:18,  arti:"Hari Dinampakkan Kesalahan",   juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:65, nama:"الطلاق",          namaLatin:"At-Talaq",        jumlahAyat:12,  arti:"Talak",                        juzAwal:28, juzAkhir:28, tipe:"Makkiyyah"},
            {nomor:66, nama:"التحريم",         namaLatin:"At-Tahrim",       jumlahAyat:12,  arti:"Mengharamkan",                 juzAwal:28, juzAkhir:28, tipe:"Madaniyyah"},
            {nomor:67, nama:"الملك",           namaLatin:"Al-Mulk",         jumlahAyat:30,  arti:"Kerajaan",                     juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:68, nama:"القلم",           namaLatin:"Al-Qalam",        jumlahAyat:52,  arti:"Pena",                         juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:69, nama:"الحاقة",          namaLatin:"Al-Haqqah",       jumlahAyat:52,  arti:"Hari Kiamat",                  juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:70, nama:"المعارج",         namaLatin:"Al-Ma'arij",      jumlahAyat:44,  arti:"Tempat-Tempat Naik",           juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:71, nama:"نوح",             namaLatin:"Nuh",             jumlahAyat:28,  arti:"Nabi Nuh",                     juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:72, nama:"الجن",            namaLatin:"Al-Jinn",         jumlahAyat:28,  arti:"Jin",                          juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:73, nama:"المزمل",          namaLatin:"Al-Muzzammil",    jumlahAyat:20,  arti:"Orang yang Berselimut",        juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:74, nama:"المدثر",          namaLatin:"Al-Muddassir",    jumlahAyat:56,  arti:"Orang yang Berkemul",          juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:75, nama:"القيامة",         namaLatin:"Al-Qiyamah",      jumlahAyat:40,  arti:"Hari Kiamat",                  juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:76, nama:"الإنسان",         namaLatin:"Al-Insan",        jumlahAyat:31,  arti:"Manusia",                      juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:77, nama:"المرسلات",        namaLatin:"Al-Mursalat",     jumlahAyat:50,  arti:"Malaikat yang Diutus",         juzAwal:29, juzAkhir:29, tipe:"Makkiyyah"},
            {nomor:78, nama:"النبإ",           namaLatin:"An-Naba'",        jumlahAyat:40,  arti:"Berita Besar",                 juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:79, nama:"النازعات",        namaLatin:"An-Nazi'at",      jumlahAyat:46,  arti:"Malaikat yang Mencabut",       juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:80, nama:"عبس",             namaLatin:"'Abasa",          jumlahAyat:42,  arti:"Ia Bermuka Masam",             juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:81, nama:"التكوير",         namaLatin:"At-Takwir",       jumlahAyat:29,  arti:"Penggulungan",                 juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:82, nama:"الانفطار",        namaLatin:"Al-Infitar",      jumlahAyat:19,  arti:"Terbelah",                     juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:83, nama:"المطففين",        namaLatin:"Al-Mutaffifin",   jumlahAyat:36,  arti:"Orang yang Curang",            juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:84, nama:"الانشقاق",        namaLatin:"Al-Insyiqaq",     jumlahAyat:25,  arti:"Terbelah",                     juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:85, nama:"البروج",          namaLatin:"Al-Buruj",        jumlahAyat:22,  arti:"Gugusan Bintang",              juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:86, nama:"الطارق",          namaLatin:"At-Tariq",        jumlahAyat:17,  arti:"Yang Datang di Malam Hari",    juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:87, nama:"الأعلى",          namaLatin:"Al-A'la",         jumlahAyat:19,  arti:"Yang Paling Tinggi",           juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:88, nama:"الغاشية",         namaLatin:"Al-Gasyiyah",     jumlahAyat:26,  arti:"Hari Pembalasan",              juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:89, nama:"الفجر",           namaLatin:"Al-Fajr",         jumlahAyat:30,  arti:"Fajar",                        juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:90, nama:"البلد",           namaLatin:"Al-Balad",        jumlahAyat:20,  arti:"Negeri",                       juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:91, nama:"الشمس",           namaLatin:"Asy-Syams",       jumlahAyat:15,  arti:"Matahari",                     juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:92, nama:"الليل",           namaLatin:"Al-Lail",         jumlahAyat:21,  arti:"Malam",                        juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:93, nama:"الضحى",           namaLatin:"Ad-Duha",         jumlahAyat:11,  arti:"Waktu Duha",                   juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:94, nama:"الشرح",           namaLatin:"Al-Insyirah",     jumlahAyat:8,   arti:"Melapangkan",                  juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:95, nama:"التين",           namaLatin:"At-Tin",          jumlahAyat:8,   arti:"Buah Tin",                     juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:96, nama:"العلق",           namaLatin:"Al-'Alaq",        jumlahAyat:19,  arti:"Segumpal Darah",               juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:97, nama:"القدر",           namaLatin:"Al-Qadr",         jumlahAyat:5,   arti:"Kemuliaan",                    juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:98, nama:"البينة",          namaLatin:"Al-Bayyinah",     jumlahAyat:8,   arti:"Pembuktian",                   juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:99, nama:"الزلزلة",         namaLatin:"Az-Zalzalah",     jumlahAyat:8,   arti:"Kegoncangan",                  juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:100,nama:"العاديات",        namaLatin:"Al-'Adiyat",      jumlahAyat:11,  arti:"Kuda Perang",                  juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:101,nama:"القارعة",         namaLatin:"Al-Qari'ah",      jumlahAyat:11,  arti:"Hari Kiamat",                  juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:102,nama:"التكاثر",         namaLatin:"At-Takasur",      jumlahAyat:8,   arti:"Bermegah-Megahan",             juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:103,nama:"العصر",           namaLatin:"Al-'Asr",         jumlahAyat:3,   arti:"Masa",                         juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:104,nama:"الهمزة",          namaLatin:"Al-Humazah",      jumlahAyat:9,   arti:"Pengumpat",                    juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:105,nama:"الفيل",           namaLatin:"Al-Fil",          jumlahAyat:5,   arti:"Gajah",                        juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:106,nama:"قريش",            namaLatin:"Quraisy",         jumlahAyat:4,   arti:"Suku Quraisy",                 juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:107,nama:"الماعون",         namaLatin:"Al-Ma'un",        jumlahAyat:7,   arti:"Barang-Barang yang Berguna",   juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:108,nama:"الكوثر",          namaLatin:"Al-Kausar",       jumlahAyat:3,   arti:"Nikmat yang Berlimpah",        juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:109,nama:"الكافرون",        namaLatin:"Al-Kafirun",      jumlahAyat:6,   arti:"Orang-Orang Kafir",            juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:110,nama:"النصر",           namaLatin:"An-Nasr",         jumlahAyat:3,   arti:"Pertolongan",                  juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:111,nama:"المسد",           namaLatin:"Al-Masad",        jumlahAyat:5,   arti:"Gejolak Api",                  juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:112,nama:"الإخلاص",         namaLatin:"Al-Ikhlas",       jumlahAyat:4,   arti:"Ikhlas",                       juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:113,nama:"الفلق",           namaLatin:"Al-Falaq",        jumlahAyat:5,   arti:"Subuh",                        juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
            {nomor:114,nama:"الناس",           namaLatin:"An-Nas",          jumlahAyat:6,   arti:"Manusia",                      juzAwal:30, juzAkhir:30, tipe:"Makkiyyah"},
        ],

        get filteredSurahs() {
            let result = this.surahs;

            if (this.filterType) {
                result = result.filter(s => s.tipe === this.filterType);
            }

            if (this.searchQuery !== '') {
                const q = this.searchQuery.toLowerCase();
                result = result.filter(s =>
                    s.namaLatin.toLowerCase().includes(q) ||
                    s.arti.toLowerCase().includes(q) ||
                    s.nomor.toString() === q
                );
            }

            return result;
        }
    }));

});
</script>
@endpush
