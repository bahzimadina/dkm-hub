@extends('layouts.app-mobile')

@section('title', 'Al-Qur\'an Digital: DKM HUB')
@section('header_title')
    <span id="headerSurahName">Loading...</span>
@endsection

@section('content')
    <div class="px-4 py-4" x-data="surahApp('{{ $id }}')">

        <!-- Loading State -->
        <div x-show="loading" class="flex justify-center items-center py-32">
            <div class="animate-spin rounded-full h-10 w-10 border-b-2 border-emerald"></div>
        </div>

        <!-- Surah Header Info Card -->
        <div x-show="!loading" x-cloak
            class="bg-primary text-on-primary rounded-3xl p-6 shadow-card mb-5 text-center relative overflow-hidden">
            <div class="absolute inset-0 opacity-10"
                style="background-image: url('https://www.transparenttextures.com/patterns/arabesque.png');"></div>
            <div class="relative z-10">
                <h2 class="text-3xl font-bold font-arabic mb-1 text-amber-300" x-text="surah.nama"></h2>
                <h3 class="text-xl font-extrabold mb-1" x-text="surah.namaLatin"></h3>
                <p class="text-xs text-emerald-100 opacity-90 mb-3" x-text="surah.arti"></p>
                <div
                    class="inline-block bg-white/15 backdrop-blur-md rounded-full px-3 py-1 text-[11px] uppercase tracking-wider font-semibold border border-white/20">
                    <span x-text="surah.tempatTurun"></span> • <span x-text="surah.jumlahAyat + ' Ayat'"></span>
                </div>
            </div>
        </div>

        <!-- Murottal Audio Player -->
        <div x-show="!loading" x-cloak
            class="mb-5 bg-white border border-slate-100 rounded-2xl p-3.5 flex items-center gap-3 shadow-card">
            <button @click="togglePlay"
                class="w-10 h-10 rounded-xl bg-primary text-on-primary flex items-center justify-center flex-shrink-0 shadow-sm active:scale-95 transition-transform">
                <span class="material-symbols-outlined text-xl"
                    x-text="isPlaying ? 'pause' : 'play_arrow'">play_arrow</span>
            </button>
            <div class="flex-1 min-w-0">
                <div class="flex justify-between items-center mb-1">
                    <p class="text-xs font-bold text-on-primary-container truncate">Audio Murottal (Misyari Rasyid)</p>
                    <span class="text-[10px] text-primary font-semibold" x-text="isPlaying ? 'Memutar...' : 'Putar'"></span>
                </div>
                <div class="w-full bg-surface-container-low rounded-full h-1.5 overflow-hidden">
                    <div class="bg-primary h-1.5 rounded-full transition-all duration-300"
                        :style="`width: ${audioProgress}%`"></div>
                </div>
            </div>
            <audio x-ref="audioPlayer" :src="surah.audioFull ? surah.audioFull['05'] : ''" @timeupdate="updateProgress"
                @ended="isPlaying = false"></audio>
        </div>

        <!-- Ayah List -->
        <div class="space-y-4 pb-8" x-show="!loading" x-cloak>

            <!-- Bismillah -->
            <div x-show="surah.nomor !== 1 && surah.nomor !== 9"
                class="text-center py-4 bg-white rounded-2xl border border-slate-100 shadow-sm">
                <p class="text-2xl font-arabic text-on-primary-container">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
            </div>

            <template x-for="ayat in surah.ayat" :key="ayat.nomorAyat">
                <div class="bg-white rounded-2xl shadow-card border border-slate-100 overflow-hidden">
                    <div class="bg-surface/80 px-4 py-2 border-b border-slate-100 flex justify-between items-center">
                        <div
                            class="w-7 h-7 rounded-xl bg-primary text-on-primary text-xs font-extrabold flex items-center justify-center">
                            <span x-text="ayat.nomorAyat"></span>
                        </div>
                    </div>
                    <div class="p-4">
                        <p class="text-2xl font-arabic text-right text-on-surface leading-loose mb-4" dir="rtl"
                            x-text="ayat.teksArab"></p>
                        <p class="text-xs text-on-primary-container font-medium mb-2 italic leading-relaxed"
                            x-text="ayat.teksLatin"></p>
                        <p class="text-xs text-on-container leading-relaxed bg-primary-container p-2.5 rounded-xl border-l-2 border-primary"
                            x-text="ayat.teksIndonesia"></p>
                    </div>
                </div>
            </template>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('surahApp', (id) => ({
                id: id,
                surah: {},
                loading: true,
                isPlaying: false,
                audioProgress: 0,

                init() {
                    this.fetchSurah();
                },

                fetchSurah() {
                    fetch(`https://equran.id/api/v2/surat/${this.id}`)
                        .then(res => res.json())
                        .then(data => {
                            this.surah = data.data;
                            document.getElementById('headerSurahName').innerText = this.surah.namaLatin;
                            this.loading = false;
                        })
                        .catch(err => {
                            console.error('Error fetching surah:', err);
                            this.loading = false;
                        });
                },

                togglePlay() {
                    const audio = this.$refs.audioPlayer;
                    if (audio.paused) {
                        audio.play();
                        this.isPlaying = true;
                    } else {
                        audio.pause();
                        this.isPlaying = false;
                    }
                },

                updateProgress() {
                    const audio = this.$refs.audioPlayer;
                    if (audio.duration) {
                        this.audioProgress = (audio.currentTime / audio.duration) * 100;
                    }
                }
            }));
        });
    </script>
@endpush