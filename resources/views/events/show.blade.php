<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $event->nama }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-surface-container-low text-on-surface">
    <div class="max-w-3xl mx-auto py-10 px-4">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold">{{ $event->nama }}</h1>
                <p class="text-on-surface-variant">{{ $event->jenis }}</p>
            </div>
            <a href="{{ route('events.index') }}" class="text-on-surface-variant hover:text-slate-800">Kembali</a>
        </div>

        <div class="rounded-xl bg-white p-6 shadow-sm border border-outline-variant space-y-4">
            <div>
                <p class="text-sm font-medium text-on-surface-variant">Tanggal Mulai</p>
                <p>{{ $event->tanggal_mulai->format('d M Y, H:i') }}</p>
            </div>
            <div>
                <p class="text-sm font-medium text-on-surface-variant">Tanggal Selesai</p>
                <p>{{ $event->tanggal_selesai->format('d M Y, H:i') }}</p>
            </div>
            <div>
                <p class="text-sm font-medium text-on-surface-variant">Status</p>
                <span class="inline-flex rounded-full px-2 py-1 text-xs font-semibold {{ $event->status === 'aktif' ? 'bg-success-container text-success' : 'bg-surface-container text-on-surface' }}">
                    {{ $event->status }}
                </span>
            </div>
            <div>
                <p class="text-sm font-medium text-on-surface-variant">Deskripsi</p>
                <p class="whitespace-pre-line">{{ $event->deskripsi ?: '-' }}</p>
            </div>
        </div>
    </div>
</body>
</html>
