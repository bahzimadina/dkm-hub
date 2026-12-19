# Catatan pakai file ini: cek status LIVE sebelum percaya entrinya

File ini TIDAK auto-update begitu owner/agent lain memperbaiki sesuatu di WIP
yang belum di-commit. Pernah kejadian: entri di bawah bilang "belum
diperbaiki", padahal pas dicek ulang kode produksinya SUDAH benar (fix-nya
nyelip di commit/WIP tanpa ada yang balik update catatan ini). Sebelum
menjawab owner dari entri manapun di file ini, `grep` dulu nama
service/kolom yang disebut di kode SAAT INI untuk konfirmasi masih relevan —
kalau ternyata sudah fixed, update/hapus entrinya di sini juga saat itu
juga, jangan biarkan jadi informasi basi yang diulang-ulang ke owner.

# [FIXED] Tabel "Riwayat Rekap Infak" di halaman Jumatan tidak ikut kas_tunai_otomatis

Sudah diperbaiki: `InfakJumat::getTotalTunaiAttribute()` sekarang menjumlahkan
`jumlah_tunai + kas_tunai_otomatis`, dan `resources/views/admin/jumatan/index.blade.php`
(variabel `$tunaiBaris` di loop riwayat) ikut memakainya — kartu ringkasan dan
baris tabel riwayat sekarang konsisten. Test regresi: `JumatanRiwayatTableTest`.
Kalau laporan serupa muncul lagi (kartu beda dari tabel), cek dulu apakah
komponen yang dilapor masih baca `jumlah_tunai` murni tanpa `kas_tunai_otomatis`.

Terpisah dari itu (masih berlaku): command `infak:hitung-rekap` (scheduler
harian) cuma menghitung ulang 5 Jumat TERAKHIR (`--minggu=5` default) dan baris
yang nilainya nol otomatis dihapus — jadi kalau tanggal terbaru yang muncul di
riwayat jauh di belakang (mis. beberapa bulan), itu tandanya belum ada kas
tunai bertanda `infak_jumat` yang masuk sejak tanggal itu, BUKAN bug tampilan.
