@extends('layouts.app-mobile')

@section('title', 'Kajian & Agenda DKM: DKM HUB')
@section('header_title', 'Agenda DKM')

@section('content')
@php
    $categories = ['Semua', 'Kajian & Dakwah', 'Sosial & ZIS', 'Ramadhan', 'Pembangunan', 'Ibadah', 'Kegiatan'];
    $eventsPayload = array_map(function ($e) {
        $date = $e['date'] ?? null;
        return [
            'id' => $e['id'],
            'title' => $e['title'],
            'category' => $e['category'],
            'year' => $e['year'],
            'day' => $date ? \Carbon\Carbon::parse($date)->format('d') : '--',
            'month' => $date ? \Carbon\Carbon::parse($date)->translatedFormat('M') : '--',
            'date_formatted' => $e['date_formatted'],
            'time_formatted' => $e['time_formatted'],
            'location' => $e['lokasi'],
            'summary' => $e['summary'],
            'description' => $e['description'],
            'thumbnail' => $e['thumbnail'] ?? (!empty($e['gambar']) ? asset('storage/'.$e['gambar']) : null),
            'photos' => $e['photos'] ?? [],
            'photos_count' => $e['photos_count'] ?? count($e['photos'] ?? []),
            'is_upcoming' => $e['is_upcoming'] ?? false,
        ];
    }, $events);
@endphp
<div class="px-4 py-4 space-y-4 pb-28" x-data="agendaApp()">

    <!-- Hero Header Card -->
    <div class="bg-primary rounded-3xl p-5 text-on-primary shadow-card relative overflow-hidden border border-primary-container">
        <div class="relative z-10">
            <div class="flex items-center gap-2 mb-2">
                <span class="inline-flex items-center gap-1.5 bg-white/15 px-3 py-1 rounded-full text-[11px] font-bold text-secondary-fixed font-sans">
                    <span class="material-symbols-outlined text-xs">campaign</span>
                    <span>Agenda & Kajian Resmi</span>
                </span>
            </div>
            <h2 class="text-xl font-bold font-sans mb-1 text-white">Jadwal Kegiatan & Dakwah</h2>
            <p class="text-xs text-primary-fixed leading-relaxed font-sans">
                Informasi kajian rutin, bakti sosial, dan agenda kemakmuran masjid terkini.
            </p>
        </div>
    </div>

    <!-- Filter Bar (Sticky) -->
    <div class="sticky top-[3.25rem] z-20 bg-surface pt-2 pb-3 -mx-4 px-4 shadow-xs">
        <!-- Search Input -->
        <div class="relative mb-3">
            <input type="text" x-model="searchQuery" placeholder="Cari nama agenda atau lokasi..."
                class="w-full bg-surface-container-lowest border border-outline-variant/60 rounded-2xl pl-10 pr-4 py-2.5 text-xs text-on-surface placeholder:text-outline focus:border-primary focus:ring-1 focus:ring-primary shadow-xs transition-all font-sans">
            <span class="material-symbols-outlined absolute left-3 top-2.5 text-outline text-lg">search</span>
            <button x-show="searchQuery.length > 0" @click="searchQuery = ''" type="button"
                class="absolute right-3 top-2.5 text-outline hover:text-on-surface cursor-pointer min-w-[28px] min-h-[28px] flex items-center justify-center">
                <span class="material-symbols-outlined text-base">close</span>
            </button>
        </div>

        <!-- MD3 Category Filter Chips -->
        <div class="flex gap-2 overflow-x-auto pb-1 no-scrollbar" role="tablist">
            <template x-for="cat in categories" :key="cat">
                <button @click="selectedCategory = cat"
                    type="button"
                    :class="selectedCategory === cat
                        ? 'bg-primary text-on-primary font-bold shadow-sm'
                        : 'bg-surface-container-high text-on-surface-variant hover:bg-surface-container-highest border border-outline-variant/60 font-medium'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs whitespace-nowrap transition-all active:scale-95 cursor-pointer min-h-[44px]">
                    <span x-show="selectedCategory === cat" class="material-symbols-outlined text-[16px]">check</span>
                    <span x-text="cat"></span>
                </button>
            </template>
        </div>
    </div>

    <!-- Agenda Cards List -->
    <div class="space-y-3.5">
        <template x-for="event in filteredEvents" :key="event.id">
            <div class="bg-surface-container-lowest rounded-3xl p-4 shadow-sm border border-outline-variant/40 hover:border-primary/30 transition-all flex flex-col gap-3">

                <!-- Thumbnail (if photo exists) -->
                <div x-show="event.thumbnail" class="w-full h-36 rounded-2xl overflow-hidden bg-surface-container border border-outline-variant/30 relative">
                    <img :src="event.thumbnail" :alt="event.title" class="w-full h-full object-cover">
                    <div x-show="event.photos_count > 1" class="absolute bottom-2 right-2 bg-black/60 backdrop-blur-md text-white text-[10px] font-bold px-2 py-0.5 rounded-full flex items-center gap-1">
                        <span class="material-symbols-outlined text-xs">photo_library</span>
                        <span x-text="`${event.photos_count} Foto`"></span>
                    </div>
                </div>

                <div class="flex items-start gap-3">
                    <!-- Date Pill (when no thumbnail or for date identification) -->
                    <div x-show="!event.thumbnail" class="w-13 h-13 shrink-0 rounded-2xl bg-primary/10 border border-primary/20 flex flex-col items-center justify-center text-primary">
                        <span class="text-base font-extrabold leading-none font-sans" x-text="event.day"></span>
                        <span class="text-[10px] font-bold uppercase tracking-wider mt-0.5 font-sans" x-text="event.month"></span>
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1 flex-wrap">
                            <span class="bg-secondary-fixed/30 text-on-secondary-fixed text-[9px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wide font-sans"
                                x-text="event.category"></span>
                            <span x-show="event.is_upcoming" class="bg-success-container/70 text-success text-[9px] px-2 py-0.5 rounded-full font-bold uppercase tracking-wide font-sans">
                                Terjadwal
                            </span>
                        </div>
                        <h3 class="font-bold text-on-surface text-sm line-clamp-2 font-sans leading-snug" x-text="event.title"></h3>
                    </div>
                </div>

                <!-- Info Badges (Date, Time, Location) -->
                <div class="flex flex-col gap-1 text-[11px] text-on-surface-variant font-sans border-t border-outline-variant/20 pt-2.5">
                    <div class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-xs text-primary shrink-0">calendar_today</span>
                        <span x-text="event.date_formatted"></span>
                        <span x-show="event.time_formatted">&bull;</span>
                        <span x-show="event.time_formatted" x-text="event.time_formatted"></span>
                    </div>
                    <div x-show="event.location" class="flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-xs text-primary shrink-0">location_on</span>
                        <span class="truncate" x-text="event.location"></span>
                    </div>
                </div>

                <!-- Summary -->
                <p x-show="event.summary" class="text-xs text-on-surface-variant line-clamp-2 leading-relaxed font-sans" x-text="event.summary"></p>

                <!-- Action Button -->
                <button @click="openEventDetail(event)"
                    type="button"
                    class="w-full min-h-[44px] flex items-center justify-center gap-2 bg-surface-container hover:bg-surface-container-high text-primary font-bold text-xs rounded-2xl py-2.5 transition-colors cursor-pointer active:scale-98">
                    <span>Lihat Detail Agenda</span>
                    <span class="material-symbols-outlined text-sm">arrow_forward</span>
                </button>
            </div>
        </template>

        <!-- Empty State -->
        <div x-show="filteredEvents.length === 0"
            class="text-center py-12 px-4 bg-surface-container-lowest rounded-3xl border border-dashed border-outline-variant space-y-3">
            <span class="material-symbols-outlined text-4xl text-outline">event_busy</span>
            <div>
                <p class="text-xs font-bold text-on-surface font-sans">Tidak ada agenda yang cocok</p>
                <p class="text-[11px] text-on-surface-variant mt-1 font-sans">Coba ubah kata kunci pencarian atau kategori filter.</p>
            </div>
            <button @click="selectedCategory = 'Semua'; searchQuery = ''" type="button"
                class="inline-flex items-center gap-1.5 px-4 py-2 min-h-[44px] bg-primary text-on-primary rounded-full text-xs font-bold shadow-xs cursor-pointer active:scale-95">
                <span class="material-symbols-outlined text-xs">refresh</span>
                <span>Reset Filter</span>
            </button>
        </div>
    </div>

    <!-- Event Detail Bottom Sheet / Modal -->
    <div x-show="activeModalEvent !== null"
        x-cloak
        class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-xs p-0 sm:p-4"
        @keydown.escape.window="activeModalEvent = null">
        <div @click.outside="activeModalEvent = null"
            class="w-full max-w-lg bg-surface rounded-t-3xl sm:rounded-3xl shadow-2xl max-h-[85vh] flex flex-col overflow-hidden animate-in slide-in-from-bottom duration-200">

            <!-- Modal Header -->
            <div class="p-4 bg-surface-container-low border-b border-outline-variant/30 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2 min-w-0 pr-2">
                    <span class="bg-secondary-fixed/30 text-on-secondary-fixed text-[10px] px-2.5 py-0.5 rounded-full font-bold uppercase tracking-wide font-sans shrink-0"
                        x-text="activeModalEvent?.category"></span>
                    <h3 class="font-bold text-on-surface text-sm truncate font-sans" x-text="activeModalEvent?.title"></h3>
                </div>
                <button @click="activeModalEvent = null" type="button"
                    class="w-10 h-10 min-w-[40px] min-h-[40px] rounded-full flex items-center justify-center text-outline hover:text-on-surface hover:bg-surface-container-high transition-colors cursor-pointer"
                    aria-label="Tutup Detail">
                    <span class="material-symbols-outlined text-xl">close</span>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="p-5 overflow-y-auto space-y-4">
                <div>
                    <h2 class="text-base font-bold text-on-surface font-sans" x-text="activeModalEvent?.title"></h2>
                    <div class="flex flex-col gap-1 text-xs text-on-surface-variant font-sans mt-2">
                        <div class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-sm text-primary">calendar_month</span>
                            <span x-text="activeModalEvent?.date_formatted"></span>
                            <span x-show="activeModalEvent?.time_formatted">&bull;</span>
                            <span x-show="activeModalEvent?.time_formatted" x-text="activeModalEvent?.time_formatted"></span>
                        </div>
                        <div x-show="activeModalEvent?.location" class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-sm text-primary">location_on</span>
                            <span x-text="activeModalEvent?.location"></span>
                        </div>
                    </div>
                </div>

                <div x-show="activeModalEvent?.description" class="border-t border-outline-variant/30 pt-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-outline mb-1.5 font-sans">Deskripsi Kegiatan</h4>
                    <p class="text-xs text-on-surface leading-relaxed font-sans whitespace-pre-line" x-text="activeModalEvent?.description"></p>
                </div>

                <!-- Photos Grid if any -->
                <div x-show="activeModalEvent?.photos && activeModalEvent.photos.length > 0" class="border-t border-outline-variant/30 pt-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-outline mb-2 font-sans">Dokumentasi Foto</h4>
                    <div class="grid grid-cols-2 gap-2">
                        <template x-for="(photo, pIdx) in (activeModalEvent?.photos || [])" :key="pIdx">
                            <a :href="photo.url" target="_blank" rel="noopener" class="block aspect-video rounded-xl overflow-hidden bg-surface-container border border-outline-variant/30 hover:opacity-90">
                                <img :src="photo.url" :alt="photo.caption" class="w-full h-full object-cover">
                            </a>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="p-4 bg-surface-container-low border-t border-outline-variant/30 shrink-0">
                <button @click="activeModalEvent = null" type="button"
                    class="w-full min-h-[44px] bg-primary text-on-primary font-bold text-xs rounded-2xl py-3 transition-colors cursor-pointer active:scale-98">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('agendaApp', () => ({
        searchQuery: '',
        selectedCategory: 'Semua',
        categories: @json($categories),
        events: @json($eventsPayload),
        activeModalEvent: null,

        get filteredEvents() {
            return this.events.filter(item => {
                const matchCat = this.selectedCategory === 'Semua' || item.category === this.selectedCategory;
                const matchSearch = !this.searchQuery ||
                    item.title.toLowerCase().includes(this.searchQuery.toLowerCase()) ||
                    (item.location && item.location.toLowerCase().includes(this.searchQuery.toLowerCase())) ||
                    (item.summary && item.summary.toLowerCase().includes(this.searchQuery.toLowerCase()));
                return matchCat && matchSearch;
            });
        },

        openEventDetail(event) {
            this.activeModalEvent = event;
        }
    }));
});
</script>
@endpush
