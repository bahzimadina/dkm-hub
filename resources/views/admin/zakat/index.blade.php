@extends('layouts.panel')

@section('title', 'Zakat & Infak')
@section('page-title', 'Zakat & Infak')
@section('page-subtitle', 'Pantauan & statistik zakat fitrah, maal, dan infak transfer')

@section('content')
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-primary mb-1">Zakat &amp; Infak</h1>
                <p class="text-on-surface-variant text-sm">Pantauan &amp; statistik zakat fitrah, maal, dan infak transfer</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <x-m3.tombol jenis="secondary" ukuran="aksi" href="{{ route('admin.zakat.data') }}" ikon="list_alt">
                    Data Zakat
                </x-m3.tombol>
                <x-m3.tombol jenis="utama" ukuran="aksi" href="{{ route('admin.zakat.verifikasi') }}" ikon="fact_check">
                    Verifikasi Transfer
                </x-m3.tombol>
            </div>
        </div>

        <!-- Statistics Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <!-- Zakat Fitrah -->
            <x-m3.kartu class="h-full flex flex-col justify-between p-5">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-10 h-10 rounded-xl bg-success-container/40 text-success flex items-center justify-center shrink-0 border border-success/20">
                        <span class="material-symbols-outlined text-[22px]">volunteer_activism</span>
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-success bg-success-container px-2.5 py-1 rounded-full border border-success/20">Fitrah</span>
                </div>
                <div>
                    <h3 class="text-2xl font-bold text-primary mb-1">{{ $totalFitrah }}</h3>
                    <p class="text-sm text-on-surface-variant">Total Zakat Fitrah</p>
                    <p class="text-xs text-on-surface-variant/70 mt-1">sepanjang data tercatat</p>
                </div>
            </x-m3.kartu>

            <!-- Zakat Maal -->
            <x-m3.kartu class="h-full flex flex-col justify-between p-5">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-10 h-10 rounded-xl bg-tertiary-container text-on-tertiary-container flex items-center justify-center shrink-0 border border-tertiary/20">
                        <span class="material-symbols-outlined text-[22px]">account_balance</span>
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-on-tertiary-container bg-tertiary-container px-2.5 py-1 rounded-full border border-tertiary/20">Maal</span>
                </div>
                <div>
                    <h3 class="text-2xl font-bold text-primary mb-1">{{ $totalMaal }}</h3>
                    <p class="text-sm text-on-surface-variant">Total Zakat Maal</p>
                    <p class="text-xs text-on-surface-variant/70 mt-1">sepanjang data tercatat</p>
                </div>
            </x-m3.kartu>

            <!-- Infak Transfer -->
            <x-m3.kartu class="h-full flex flex-col justify-between p-5">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-10 h-10 rounded-xl bg-primary-container/30 text-primary flex items-center justify-center shrink-0 border border-primary/20">
                        <span class="material-symbols-outlined text-[22px]">payments</span>
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-on-primary-container bg-primary-container px-2.5 py-1 rounded-full border border-primary/20">Infak</span>
                </div>
                <div>
                    <h3 class="text-2xl font-bold text-primary mb-1">{{ $totalInfak }}</h3>
                    <p class="text-sm text-on-surface-variant">Total Infak Transfer</p>
                    <p class="text-xs text-on-surface-variant/70 mt-1">sepanjang data tercatat</p>
                </div>
            </x-m3.kartu>

            <!-- Pending Verifikasi -->
            <x-m3.kartu class="h-full flex flex-col justify-between p-5">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-10 h-10 rounded-xl bg-warning-container/40 text-warning flex items-center justify-center shrink-0 border border-warning/20">
                        <span class="material-symbols-outlined text-[22px]">pending</span>
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-warning bg-warning-container px-2.5 py-1 rounded-full border border-warning/20">Menunggu</span>
                </div>
                <div>
                    <h3 class="text-2xl font-bold text-warning mb-1">{{ $pending }}</h3>
                    <p class="text-sm text-on-surface-variant">Menunggu Verifikasi</p>
                    <p class="text-xs text-on-surface-variant/70 mt-1">per {{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}</p>
                </div>
            </x-m3.kartu>

            <!-- Terverifikasi -->
            <x-m3.kartu class="h-full flex flex-col justify-between p-5">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-10 h-10 rounded-xl bg-success-container/40 text-success flex items-center justify-center shrink-0 border border-success/20">
                        <span class="material-symbols-outlined text-[22px]">check_circle</span>
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-success bg-success-container px-2.5 py-1 rounded-full border border-success/20">Selesai</span>
                </div>
                <div>
                    <h3 class="text-2xl font-bold text-success mb-1">{{ $verified }}</h3>
                    <p class="text-sm text-on-surface-variant">Transfer Terverifikasi</p>
                    <p class="text-xs text-on-surface-variant/70 mt-1">per {{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}</p>
                </div>
            </x-m3.kartu>

            <!-- Ditolak -->
            <x-m3.kartu class="h-full flex flex-col justify-between p-5">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-10 h-10 rounded-xl bg-error-container/40 text-error flex items-center justify-center shrink-0 border border-error/20">
                        <span class="material-symbols-outlined text-[22px]">cancel</span>
                    </div>
                    <span class="text-xs font-bold uppercase tracking-wider text-error bg-error-container px-2.5 py-1 rounded-full border border-error/20">Ditolak</span>
                </div>
                <div>
                    <h3 class="text-2xl font-bold text-error mb-1">{{ $rejected }}</h3>
                    <p class="text-sm text-on-surface-variant">Transfer Ditolak</p>
                    <p class="text-xs text-on-surface-variant/70 mt-1">per {{ \Carbon\Carbon::now()->translatedFormat('d M Y') }}</p>
                </div>
            </x-m3.kartu>
        </div>

        <!-- Chart: Zakat per Bulan -->
        <x-m3.kartu>
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-4">
                <h2 class="text-lg font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">bar_chart</span>
                    Trend Zakat & Infak (6 Bulan Terakhir)
                </h2>

                <!-- Chart Dataset Controls: MD3 Interactive Filter Chips -->
                <div class="flex flex-wrap gap-2">
                    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-outline-variant text-xs font-semibold cursor-pointer select-none transition-all has-[:checked]:bg-primary-container has-[:checked]:text-on-primary-container has-[:checked]:border-primary shadow-xs">
                        <input type="checkbox" id="checkFitrah" class="sr-only" checked>
                        <span class="material-symbols-outlined text-[15px]">check</span>
                        <span>Zakat Fitrah</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-outline-variant text-xs font-semibold cursor-pointer select-none transition-all has-[:checked]:bg-secondary-container has-[:checked]:text-on-secondary-container has-[:checked]:border-secondary shadow-xs">
                        <input type="checkbox" id="checkMaal" class="sr-only" checked>
                        <span class="material-symbols-outlined text-[15px]">check</span>
                        <span>Zakat Maal</span>
                    </label>
                    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-outline-variant text-xs font-semibold cursor-pointer select-none transition-all has-[:checked]:bg-success-container has-[:checked]:text-success has-[:checked]:border-success shadow-xs">
                        <input type="checkbox" id="checkInfak" class="sr-only" checked>
                        <span class="material-symbols-outlined text-[15px]">check</span>
                        <span>Infak Transfer</span>
                    </label>
                </div>
            </div>

            <!-- Chart Container -->
            <div class="relative w-full h-80">
                <div id="grafik-memuat" class="absolute inset-0 flex items-center justify-center bg-surface/50 backdrop-blur-[1px]">
                    <x-m3.keadaan-memuat baris="5" />
                </div>
                <canvas id="zakatChart"></canvas>
            </div>
        </x-m3.kartu>

        <!-- Recent Transactions -->
        <x-m3.kartu>
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-4">
                <h2 class="text-lg font-bold text-primary flex items-center gap-2">
                    <span class="material-symbols-outlined text-[20px]">receipt_long</span>
                    Transaksi Terbaru
                </h2>
                <x-m3.tombol jenis="teks" href="{{ route('admin.zakat.data') }}" ikon="arrow_forward">
                    Lihat Semua
                </x-m3.tombol>
            </div>

            <!-- Mobile View (Card List) -->
            <div class="md:hidden space-y-3">
                @forelse($recentTransactions as $zakat)
                    <div class="p-4 border border-outline-variant rounded-2xl bg-surface relative">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <p class="text-xs text-on-surface-variant mb-0.5">
                                    {{ \Carbon\Carbon::parse($zakat->tanggal)->format('d M Y, H:i') }}
                                </p>
                                <p class="font-mono text-xs font-bold text-primary">#{{ $zakat->id }}</p>
                            </div>
                            @if($zakat->transaksiTransfer && $zakat->transaksiTransfer->status_verifikasi === 'terverifikasi')
                                <x-m3.lencana nada="berhasil">Terverifikasi</x-m3.lencana>
                            @elseif($zakat->transaksiTransfer && $zakat->transaksiTransfer->status_verifikasi === 'ditolak')
                                <x-m3.lencana nada="galat">Ditolak</x-m3.lencana>
                            @elseif($zakat->transaksiTransfer && $zakat->transaksiTransfer->status_verifikasi === 'pending')
                                <x-m3.lencana nada="menunggu">Menunggu</x-m3.lencana>
                            @else
                                <x-m3.lencana nada="netral">Tatap muka</x-m3.lencana>
                            @endif
                        </div>

                        <div class="flex justify-between items-center border-t border-outline-variant pt-2 mt-2">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md font-mono text-xs font-bold bg-surface-container-high text-primary">
                                {{ strtoupper($zakat->jenis) }}
                            </span>
                            <span class="font-bold text-success text-sm">
                                Rp {{ number_format($zakat->nominal, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @empty
                    <x-m3.keadaan-kosong ikon="receipt_long" judul="Belum ada transaksi" penjelasan="Belum ada transaksi yang tercatat.">
                        <x-m3.tombol jenis="kedua" href="{{ route('admin.zakat.data') }}">Lihat Data Zakat</x-m3.tombol>
                    </x-m3.keadaan-kosong>
                @endforelse
            </div>

            <!-- Desktop View (Table) -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="bg-surface-container-low text-on-surface-variant text-xs uppercase tracking-wider">
                            <th class="p-4 border-b border-outline-variant">ID & Tanggal</th>
                            <th class="p-4 border-b border-outline-variant">Jenis</th>
                            <th class="p-4 border-b border-outline-variant text-right">Nominal</th>
                            <th class="p-4 border-b border-outline-variant text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant text-on-surface">
                        @forelse($recentTransactions as $zakat)
                            <tr class="hover:bg-surface-container transition-colors">
                                <td class="p-4">
                                    <p class="font-mono text-xs font-bold text-primary">#{{ $zakat->id }}</p>
                                    <p class="text-xs text-on-surface-variant mt-0.5">
                                        {{ \Carbon\Carbon::parse($zakat->tanggal)->format('d M Y, H:i') }}
                                    </p>
                                </td>
                                <td class="p-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-mono text-xs font-bold bg-surface-container-high text-primary">
                                        {{ strtoupper($zakat->jenis) }}
                                    </span>
                                </td>
                                <td class="p-4 text-right font-bold text-success whitespace-nowrap">
                                    Rp {{ number_format($zakat->nominal, 0, ',', '.') }}
                                </td>
                                <td class="p-4 text-center">
                                    @if($zakat->transaksiTransfer && $zakat->transaksiTransfer->status_verifikasi === 'terverifikasi')
                                        <x-m3.lencana nada="berhasil">Sudah terverifikasi</x-m3.lencana>
                                    @elseif($zakat->transaksiTransfer && $zakat->transaksiTransfer->status_verifikasi === 'ditolak')
                                        <x-m3.lencana nada="galat">Ditolak</x-m3.lencana>
                                    @elseif($zakat->transaksiTransfer && $zakat->transaksiTransfer->status_verifikasi === 'pending')
                                        <x-m3.lencana nada="menunggu">Menunggu verifikasi</x-m3.lencana>
                                    @else
                                        <x-m3.lencana nada="netral">Tatap muka</x-m3.lencana>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-4">
                                    <x-m3.keadaan-kosong ikon="receipt_long" judul="Belum ada transaksi" penjelasan="Belum ada transaksi yang tercatat.">
                                        <x-m3.tombol jenis="kedua" href="{{ route('admin.zakat.data') }}">Lihat Data Zakat</x-m3.tombol>
                                    </x-m3.keadaan-kosong>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-m3.kartu>
    </div>
@endsection

@push('scripts')
    <!-- Chart.js -->
    <script src="{{ asset('vendor/chartjs-4.4.0.min.js') }}"></script>
    <script>
        const ctx = document.getElementById('zakatChart').getContext('2d');
        const g = (n) => getComputedStyle(document.documentElement).getPropertyValue(n).trim();

        const chartData = @json($chartData);

        setTimeout(() => {
            const memuatElement = document.getElementById('grafik-memuat');
            if (memuatElement) {
                memuatElement.remove();
            }

            const cFitrah = g('--md-sys-color-primary') || '#003626';
            const cMaal = g('--md-sys-color-secondary') || '#775A19';
            const cInfak = g('--md-sys-color-success') || '#1B6D4F';
            const cGrid = g('--md-sys-color-outline-variant') || '#C0C9C2';
            const cText = g('--md-sys-color-on-surface-variant') || '#404944';

            const chart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: chartData.map(item => item.label),
                    datasets: [{
                        label: 'Zakat Fitrah',
                        data: chartData.map(item => item.fitrah),
                        borderColor: cFitrah,
                        backgroundColor: cFitrah + '1A',
                        tension: 0.4
                    }, {
                        label: 'Zakat Maal',
                        data: chartData.map(item => item.maal),
                        borderColor: cMaal,
                        backgroundColor: cMaal + '1A',
                        tension: 0.4
                    }, {
                        label: 'Infak Transfer',
                        data: chartData.map(item => item.infak),
                        borderColor: cInfak,
                        backgroundColor: cInfak + '1A',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.parsed.y + ' transaksi';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                color: cGrid
                            },
                            ticks: {
                                color: cText
                            }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1,
                                color: cText
                            },
                            grid: {
                                color: cGrid
                            }
                        }
                    }
                }
            });

            document.getElementById('checkFitrah').addEventListener('change', function(e) {
                chart.setDatasetVisibility(0, e.target.checked);
                chart.update();
            });

            document.getElementById('checkMaal').addEventListener('change', function(e) {
                chart.setDatasetVisibility(1, e.target.checked);
                chart.update();
            });

            document.getElementById('checkInfak').addEventListener('change', function(e) {
                chart.setDatasetVisibility(2, e.target.checked);
                chart.update();
            });
        }, 100);
    </script>
@endpush
