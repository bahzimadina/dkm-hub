<?php

require __DIR__ . '/../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Event;

$catalogFile = storage_path('app/public/events/katalog_dokumentasi.json');
if (! file_exists($catalogFile)) {
    echo "Berkas katalog tidak ditemukan: {$catalogFile}\n";
    exit(1);
}

$catalog = json_decode(file_get_contents($catalogFile), true);
$updated = 0;

foreach ($catalog as $cat) {
    $name = trim($cat['activityName']);
    $event = Event::where('nama', 'like', '%' . $name . '%')->first();
    if (! $event) {
        echo "Event tidak ditemukan di DB: {$name}\n";
        continue;
    }

    $photos = array_map(fn($p) => $p['localPath'], $cat['photos'] ?? []);
    $sampul = $photos[0] ?? null;
    $galeri = count($photos) > 1 ? array_slice($photos, 1) : null;

    $event->update([
        'gambar_url' => $sampul,
        'galeri'     => $galeri,
    ]);

    $totalGaleri = is_array($galeri) ? count($galeri) : 0;
    echo "✓ [{$event->nama}] Sampul: {$sampul} | Galeri: {$totalGaleri} foto\n";
    $updated++;
}

echo "\nSelesai! {$updated} event berhasil diperbarui dengan foto dokumentasi.\n";
