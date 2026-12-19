@extends('layouts.app-mobile')

@section('title', 'Jadwal Sholat Bulanan: DKM HUB')
@section('header_title', 'Jadwal Sholat')

@section('content')
<div class="px-4 py-4 space-y-4 pb-28" x-data="jadwalFullApp({{ $selectedYear }}, {{ $selectedMonth }}, {{ json_encode($monthOptions) }})">

    <!-- Header Card (MD3 Primary Container Structure) -->
    <div class="bg-primary text-on-primary rounded-3xl p-5 shadow-xs border border-primary-container/40 relative overflow-hidden">
        <div class="relative z-10">
            <div class="flex items-center gap-2 mb-1.5">
                <span class="material-symbols-outlined text-secondary-fixed text-lg">calendar_month</span>
                <span class="text-xs font-semibold uppercase tracking-wider text-secondary-fixed font-sans">Jadwal Sholat Bulanan</span>
            </div>

            <h2 class="text-xl sm:text-2xl font-bold font-sans tracking-tight text-white mb-1.5"
                x-text="`Jadwal Sholat ${currentMonthName} ${selectedYear}`">
                Jadwal Sholat
            </h2>

            <p class="text-xs text-primary-fixed/85 font-sans mb-4">
                Waktu sholat fardhu satu bulan penuh dihitung presisi berdasarkan koordinat wilayah Anda.
            </p>

            <!-- MD3 Assist Chips Row (Location & Calculation Source) -->
            <div class="flex flex-wrap items-center gap-2">
                <!-- Location Assist Chip -->
                <div class="min-h-[44px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-primary-container/80 text-on-primary-container border border-outline-variant/30 text-xs font-semibold font-sans">
                    <span class="material-symbols-outlined text-on-primary-container text-[18px]">location_on</span>
                    <span x-text="locationNameClean">Bandung</span>
                </div>

                <!-- Source Calculation Assist Chip -->
                <div class="min-h-[44px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-primary-container/80 text-on-primary-container border border-outline-variant/30 text-xs font-semibold font-sans">
                    <span class="material-symbols-outlined text-on-primary-container text-[18px]">verified</span>
                    <span>Kemenag RI / Aladhan</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Month Selector Filter Chips Rail -->
    <div>
        <div class="flex items-center justify-between mb-2 px-1">
            <h3 class="text-xs font-bold text-on-surface uppercase tracking-wider flex items-center gap-1.5 font-sans">
                <span class="material-symbols-outlined text-primary text-base">view_timeline</span>
                <span>Pilih Bulan</span>
            </h3>
            <span class="text-[11px] text-on-surface-variant font-medium font-sans" x-text="`${listJadwal.length} hari`"></span>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-1" role="tablist" aria-label="Pilih Bulan Jadwal Sholat">
            <template x-for="(m, idx) in monthList" :key="`${m.year}-${m.month}`">
                <button type="button"
                    @click="selectMonth(m.year, m.month)"
                    :class="isSelected(m.year, m.month)
                        ? 'bg-secondary-container text-on-secondary-container border-secondary-container font-bold shadow-xs'
                        : 'bg-surface-container-low text-on-surface-variant hover:bg-surface-container border-outline-variant/60 font-medium'"
                    class="min-h-[44px] px-4 py-2 rounded-full text-xs whitespace-nowrap shrink-0 border transition-all inline-flex items-center gap-1.5 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary-container active:scale-95 font-sans"
                    :aria-selected="isSelected(m.year, m.month)"
                    role="tab">
                    <span class="material-symbols-outlined text-[16px] text-secondary" x-show="isSelected(m.year, m.month)">check</span>
                    <span x-text="m.label"></span>
                </button>
            </template>
        </div>
    </div>

    <!-- Loading State -->
    <div x-show="loading" class="flex flex-col justify-center items-center py-16 gap-3">
        <div class="animate-spin rounded-full h-9 w-9 border-2 border-primary border-t-transparent"></div>
        <p class="text-xs text-on-surface-variant font-medium font-sans">Memuat jadwal sholat satu bulan...</p>
    </div>

    <!-- Error State -->
    <div x-show="error && !loading" x-cloak class="bg-surface-container-lowest rounded-3xl p-6 text-center border border-outline-variant/60 shadow-xs">
        <span class="material-symbols-outlined text-outline text-3xl mb-2">signal_wifi_off</span>
        <p class="text-xs text-on-surface-variant font-medium font-sans mb-3" x-text="errorMessage || 'Gagal memuat jadwal sholat. Pastikan koneksi internet aktif.'"></p>
        <button type="button"
            @click="fetchMonthJadwal(selectedYear, selectedMonth)"
            class="min-h-[44px] px-4 py-2 rounded-full bg-primary text-on-primary hover:text-on-primary-container text-xs font-bold inline-flex items-center gap-1.5 hover:bg-primary-container transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary-fixed">
            <span class="material-symbols-outlined text-sm">refresh</span>
            <span>Coba Lagi</span>
        </button>
    </div>

    <!-- Empty State -->
    <div x-show="!loading && !error && listJadwal.length === 0" x-cloak class="bg-surface-container-lowest rounded-3xl p-6 text-center border border-outline-variant/60 border-dashed shadow-xs">
        <span class="material-symbols-outlined text-outline text-3xl mb-1">calendar_today</span>
        <p class="text-xs text-on-surface-variant font-medium font-sans">Belum ada data jadwal untuk bulan ini</p>
    </div>

    <!-- MD3 Schedule Data Table Card with Horizontal Slider -->
    <div x-show="!loading && !error && listJadwal.length > 0" x-cloak class="bg-surface-container-lowest rounded-3xl shadow-xs border border-outline-variant/60 overflow-hidden">
        
        <!-- Horizontal Slider Controller (Slide Left / Right to view Maghrib & Isya) -->
        <div class="px-4 py-2.5 bg-surface-container-low border-b border-outline-variant/60 flex items-center gap-2.5">
            <button type="button"
                @click="scrollTableBy(-140)"
                class="w-8 h-8 rounded-full bg-surface-container-lowest hover:bg-surface-container border border-outline-variant/60 flex items-center justify-center text-on-surface transition-all active:scale-95 cursor-pointer shrink-0"
                title="Geser ke kiri"
                aria-label="Geser ke kiri">
                <span class="material-symbols-outlined text-base">chevron_left</span>
            </button>

            <div class="flex-1 flex flex-col justify-center gap-1">
                <div class="flex justify-between items-center text-[10px] font-bold text-on-surface-variant font-sans px-0.5">
                    <span>Tanggal & Subuh</span>
                    <span class="text-[9px] text-primary font-semibold flex items-center gap-0.5">
                        <span class="material-symbols-outlined text-[12px]">swipe</span>
                        <span>Geser Horizontal</span>
                    </span>
                    <span>Maghrib & Isya</span>
                </div>
                <input type="range"
                    min="0"
                    :max="maxScroll"
                    x-model="scrollPos"
                    @input="onSliderInput()"
                    class="w-full h-2 bg-surface-container-highest rounded-lg appearance-none cursor-pointer accent-primary focus:outline-none"
                    aria-label="Slider horizontal jadwal sholat">
            </div>

            <button type="button"
                @click="scrollTableBy(140)"
                class="w-8 h-8 rounded-full bg-surface-container-lowest hover:bg-surface-container border border-outline-variant/60 flex items-center justify-center text-on-surface transition-all active:scale-95 cursor-pointer shrink-0"
                title="Geser ke kanan"
                aria-label="Geser ke kanan">
                <span class="material-symbols-outlined text-base">chevron_right</span>
            </button>
        </div>

        <!-- Horizontal Scroll Table Container (Native Horizontal Overflow with Mouse Drag & Touch Pan) -->
        <div x-ref="tableContainer"
             @scroll.passive="onTableScroll()"
             @mousedown="startDrag($event)"
             @mousemove="doDrag($event)"
             @mouseup="stopDrag()"
             @mouseleave="stopDrag()"
             class="w-full overflow-x-auto touch-pan-x cursor-grab active:cursor-grabbing select-none"
             style="-webkit-overflow-scrolling: touch;">
            
            <table class="w-full min-w-[640px] text-xs text-left text-on-surface whitespace-nowrap">
                <!-- Column Headers with crisp MD3 Label/Body Typography -->
                <thead class="text-[11px] uppercase font-bold tracking-wider bg-surface-container-low text-on-surface-variant border-b border-outline-variant/60 font-sans">
                    <tr>
                        <th scope="col" class="min-w-[160px] px-4 py-3.5 whitespace-nowrap">Tanggal</th>
                        <th scope="col" class="min-w-[90px] px-3 py-3.5 text-center whitespace-nowrap">Subuh</th>
                        <th scope="col" class="min-w-[90px] px-3 py-3.5 text-center whitespace-nowrap">Dzuhur</th>
                        <th scope="col" class="min-w-[90px] px-3 py-3.5 text-center whitespace-nowrap">Ashar</th>
                        <th scope="col" class="min-w-[90px] px-3 py-3.5 text-center whitespace-nowrap">Maghrib</th>
                        <th scope="col" class="min-w-[90px] px-3 py-3.5 text-center whitespace-nowrap">Isya</th>
                    </tr>
                </thead>

                <!-- Body Rows with Active Day Tonal Highlight -->
                <tbody class="divide-y divide-outline-variant/30 font-sans">
                    <template x-for="(day, idx) in listJadwal" :key="idx">
                        <tr :class="day.isToday
                                ? 'bg-secondary-container/35 font-bold text-on-surface ring-1 ring-inset ring-secondary-container/60'
                                : (day.isFriday ? 'bg-surface-container-low/40 hover:bg-surface-container-low/80' : 'hover:bg-surface-container-low/50')">
                            
                            <!-- 1. Tanggal Column -->
                            <td class="min-w-[160px] px-4 py-3.5 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-on-surface text-xs" x-text="day.dayNum"></span>
                                    <span class="text-[11px] text-on-surface-variant" x-text="day.dayName"></span>
                                    <template x-if="day.isToday">
                                        <span class="inline-flex items-center gap-1 ml-1 px-2 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-[10px] font-extrabold border border-secondary-container/80 shadow-xs">
                                            <span class="w-1.5 h-1.5 rounded-full bg-secondary" aria-hidden="true"></span>
                                            Hari Ini
                                        </span>
                                    </template>
                                </div>
                            </td>

                            <!-- 2. Subuh Column -->
                            <td class="min-w-[90px] px-3 py-3.5 text-center font-medium whitespace-nowrap" :class="day.isToday ? 'font-bold text-on-surface' : 'text-on-surface'" x-text="day.timings.Fajr"></td>

                            <!-- 3. Dzuhur Column -->
                            <td class="min-w-[90px] px-3 py-3.5 text-center font-medium whitespace-nowrap" :class="day.isToday ? 'font-bold text-on-surface' : 'text-on-surface'" x-text="day.timings.Dhuhr"></td>

                            <!-- 4. Ashar Column -->
                            <td class="min-w-[90px] px-3 py-3.5 text-center font-medium whitespace-nowrap" :class="day.isToday ? 'font-bold text-on-surface' : 'text-on-surface'" x-text="day.timings.Asr"></td>

                            <!-- 5. Maghrib Column -->
                            <td class="min-w-[90px] px-3 py-3.5 text-center font-medium whitespace-nowrap" :class="day.isToday ? 'font-bold text-on-surface' : 'text-on-surface'" x-text="day.timings.Maghrib"></td>

                            <!-- 6. Isya Column -->
                            <td class="min-w-[90px] px-3 py-3.5 text-center font-medium whitespace-nowrap" :class="day.isToday ? 'font-bold text-on-surface' : 'text-on-surface'" x-text="day.timings.Isha"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const masehiMonthsIndo = [
        "Januari", "Februari", "Maret", "April", "Mei", "Juni",
        "Juli", "Agustus", "September", "Oktober", "November", "Desember"
    ];

    const daysIndo = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];

    document.addEventListener('alpine:init', () => {
        Alpine.data('jadwalFullApp', (initialYear, initialMonth, serverMonths) => ({
            loading: true,
            error: false,
            errorMessage: '',
            scrollPos: 0,
            maxScroll: 100,
            isDragging: false,
            startX: 0,
            startScrollLeft: 0,
            selectedYear: initialYear || new Date().getFullYear(),
            selectedMonth: initialMonth || (new Date().getMonth() + 1),
            monthList: serverMonths && serverMonths.length > 0 ? serverMonths : [],
            locationNameClean: (localStorage.getItem('dkm_location_name') || 'Bandung').replace('📍 ', ''),
            listJadwal: [],

            init() {
                if (this.monthList.length === 0) {
                    this.initFallbackMonths();
                }
                this.fetchMonthJadwal(this.selectedYear, this.selectedMonth);
                window.addEventListener('resize', () => this.updateMaxScroll());
            },

            updateMaxScroll() {
                this.$nextTick(() => {
                    if (this.$refs.tableContainer) {
                        const el = this.$refs.tableContainer;
                        this.maxScroll = Math.max(0, el.scrollWidth - el.clientWidth);
                        this.scrollPos = el.scrollLeft;
                    }
                });
            },

            onTableScroll() {
                if (this.$refs.tableContainer && !this.isDragging) {
                    this.scrollPos = this.$refs.tableContainer.scrollLeft;
                }
            },

            onSliderInput() {
                if (this.$refs.tableContainer) {
                    this.$refs.tableContainer.scrollLeft = parseInt(this.scrollPos);
                }
            },

            scrollTableBy(offset) {
                if (this.$refs.tableContainer) {
                    this.$refs.tableContainer.scrollBy({ left: offset, behavior: 'smooth' });
                    setTimeout(() => this.updateMaxScroll(), 250);
                }
            },

            startDrag(e) {
                this.isDragging = true;
                this.startX = e.pageX - this.$refs.tableContainer.offsetLeft;
                this.startScrollLeft = this.$refs.tableContainer.scrollLeft;
            },

            doDrag(e) {
                if (!this.isDragging) return;
                e.preventDefault();
                const x = e.pageX - this.$refs.tableContainer.offsetLeft;
                const walk = (x - this.startX) * 1.5;
                this.$refs.tableContainer.scrollLeft = this.startScrollLeft - walk;
                this.scrollPos = this.$refs.tableContainer.scrollLeft;
            },

            stopDrag() {
                if (this.isDragging) {
                    this.isDragging = false;
                    this.updateMaxScroll();
                }
            },

            get currentMonthName() {
                return masehiMonthsIndo[this.selectedMonth - 1] || '';
            },

            isSelected(year, month) {
                return this.selectedYear === year && this.selectedMonth === month;
            },

            initFallbackMonths() {
                const options = [];
                const now = new Date();
                for (let i = 0; i < 6; i++) {
                    const d = new Date(now.getFullYear(), now.getMonth() + i, 1);
                    const y = d.getFullYear();
                    const m = d.getMonth() + 1;
                    options.push({
                        year: y,
                        month: m,
                        label: `${masehiMonthsIndo[d.getMonth()]} ${y}`,
                        short_label: `${masehiMonthsIndo[d.getMonth()].slice(0, 3)} ${y}`,
                        is_current: i === 0
                    });
                }
                this.monthList = options;
            },

            selectMonth(year, month) {
                if (this.selectedYear === year && this.selectedMonth === month) return;
                this.selectedYear = year;
                this.selectedMonth = month;
                this.fetchMonthJadwal(year, month);
            },

            fetchMonthJadwal(year, month) {
                this.loading = true;
                this.error = false;
                this.errorMessage = '';

                let lat = parseFloat(localStorage.getItem('dkm_lat')) || -6.9175;
                let lng = parseFloat(localStorage.getItem('dkm_lng')) || 107.6191;

                fetch(`https://api.aladhan.com/v1/calendar/${year}/${month}?latitude=${lat}&longitude=${lng}&method=11`)
                    .then(res => {
                        if (!res.ok) throw new Error('Jaringan bermasalah saat memuat jadwal');
                        return res.json();
                    })
                    .then(data => {
                        if (data.code !== 200 || !Array.isArray(data.data)) {
                            throw new Error('Data jadwal tidak tersedia');
                        }

                        const now = new Date();
                        const isCurrentSelectedMonth = (now.getFullYear() === year && (now.getMonth() + 1) === month);
                        const todayDate = now.getDate();

                        this.listJadwal = data.data.map(d => {
                            const dayNum = parseInt(d.date.gregorian.day);
                            const dateObj = new Date(year, month - 1, dayNum);
                            const dayName = daysIndo[dateObj.getDay()];

                            return {
                                dayNum: dayNum,
                                dayName: dayName,
                                isToday: isCurrentSelectedMonth && (dayNum === todayDate),
                                isFriday: dateObj.getDay() === 5,
                                timings: {
                                    Fajr: d.timings.Fajr.split(' ')[0],
                                    Dhuhr: d.timings.Dhuhr.split(' ')[0],
                                    Asr: d.timings.Asr.split(' ')[0],
                                    Maghrib: d.timings.Maghrib.split(' ')[0],
                                    Isha: d.timings.Isha.split(' ')[0]
                                }
                            };
                        });
                        this.loading = false;
                        this.updateMaxScroll();
                    })
                    .catch(err => {
                        console.error("Error fetching monthly prayer times:", err);
                        this.error = true;
                        this.errorMessage = 'Gagal memuat jadwal sholat. Pastikan koneksi internet aktif.';
                        this.loading = false;
                    });
            }
        }));
    });
</script>
@endpush
