<?php

namespace App\Services;

use App\Models\Event;
use App\Models\InfakJumat;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Kurban;
use App\Models\PetugasJumatan;
use App\Models\Setting;
use App\Models\TransaksiTransfer;
use Carbon\Carbon;

/**
 * FR-WA-02, Layanan Tanya Jawab Otomatis.
 *
 * Menjawab pertanyaan umum jemaah via WhatsApp/webhook:
 *   - jadwal ibadah (petugas Jumatan minggu berjalan)
 *   - informasi rekening zakat/infak + kode unik
 *   - status kurban (via kode tracking) & informasi pendaftaran
 *   - kuitansi / status verifikasi transfer (via nomor referensi)
 *   - saldo kas masjid (+ saldo per dompet/rekening)
 *   - rekap infak Jumatan terakhir (FR-JUM-03)
 *   - agenda/event masjid yang tampil di publik (FR-EVT-02)
 *   - hari besar Islam (kalender hijriah)
 *
 * Jawaban memakai data nyata dari database, bukan teks statis.
 * F6 (2026-09-15): tambah intent `agenda` + `infak_jumat`, saldo per dompet,
 * parameter zakat maal dibaca dari Setting (FR-ZKT-08), dan perbaikan regex
 * sapaan ("selamat pagi" dulu jatuh ke fallback).
 */
class FaqService
{
    /** Format Rupiah tanpa desimal untuk balasan WA. */
    protected function rupiah(float $angka): string
    {
        return 'Rp ' . number_format($angka, 0, ',', '.');
    }

    /**
     * Status aktif integrasi WhatsApp (FR-ADM-02, dari halaman admin).
     * Dibaca dari integration_configs (fallback default config/masjid.php).
     */
    protected function integrasiAktif(): bool
    {
        try {
            return (bool) app(IntegrationConfigService::class)
                ->get(IntegrationConfigService::KEY_WA_AKTIF, true);
        } catch (\Throwable $e) {
            return true; // gagal baca setting → tetap layani (fail-open)
        }
    }

    /**
     * FR-WA-06 (2026-09-17), Fitur "mengobrol santai".
     *
     * Saat aktif, pesan yang TIDAK berhubungan dengan masjid tetap dijawab
     * dengan obrolan ringan yang ramah (bot menyusun balasannya sendiri),
     * bukan daftar topik yang kaku. Pengurus bisa mematikan/menyalakan di
     * halaman Integrasi Sistem → WhatsApp.
     */
    protected function obrolanSantaiAktif(): bool
    {
        try {
            return (bool) app(IntegrationConfigService::class)
                ->get(IntegrationConfigService::KEY_WA_OBROLAN_SANTAI, true);
        } catch (\Throwable $e) {
            return true; // gagal baca setting → tetap ramah (fail-open)
        }
    }

    /**
     * Deteksi topik pertanyaan.
     */
    public function intent(string $question): string
    {
        $q = strtolower(trim($question));

        // 1. Kuitansi / bukti transfer (prioritas tertinggi, bisa berisi "transfer")
        if (preg_match('/\b(kuitansi|kwitansi|kwi-|bukti transfer|struk)\b/', $q)
            || preg_match('/\bref[\s\-]?\d{10,}[\s\-]?\d+\b/i', $q)) {
            return 'kuitansi';
        }

        // 2. Kurban / daging / kupon, termasuk kode tracking KRB-...
        if (preg_match('/\b(kurban|qurban|daging|kupon|mustahik|hewan kurban)\b/', $q)
            || preg_match('/\b(sapi|kambing|domba)\b/', $q)
            || preg_match('/\bkrb[\s\-]?\d{4}[\s\-]?\d{3,}\b/i', $q)) {
            return 'kurban';
        }

        // 2b. Rekap infak Jumat (FR-JUM-03), dicek SEBELUM jadwal_jumatan supaya
        // pertanyaan "infak" tidak dijawab dengan jadwal petugas.
        if (preg_match('/\b(infak|infaq|infaq jumat|kotak amal)\b/', $q)
            && preg_match('/\b(jumat|jum\'at|minggu|mingguan|pekan|terakhir|total|berapa)\b/', $q)) {
            return 'infak_jumat';
        }

        // 2c. Agenda / event masjid yang tampil di halaman publik (FR-EVT-02).
        if (preg_match('/\b(agenda|event|acara|kegiatan|kajian|pengajian|tabligh)\b/', $q)) {
            return 'agenda';
        }

        // 2d. Ramadhan (bulan suci / tarawih / puasa), dicek SEBELUM aturan
        // "jadwal" & "hari besar": "jadwal tarawih" & "kapan ramadhan" dulu jatuh
        // ke jadwal petugas / jawaban hari besar kosong (revisi 2026-09-17).
        if (preg_match('/\b(ramadhan|ramadan|puasa|tarawih|sahur|ngabuburit)\b/', $q)) {
            return 'ramadhan';
        }

        // 2e. Flyer/poster Jumat siap cetak (FR-JUM-04b, 2026-09-18), dicek
        // SEBELUM jadwal_jumatan supaya "flyer jadwal jumat" tidak dijawab
        // hanya dengan daftar petugas.
        if (preg_match('/\b(flyer|pamflet|poster|selebaran|brosur)\b/', $q)) {
            return 'flyer_jumat';
        }

        // 2f. Link/alamat website publik untuk jemaah (revisi 2026-10-16,
        // laporan owner): jemaah/marbot/pengurus yang minta "link jemaah"/
        // "link website"/"alamat web masjid" harus langsung dikasih tautan
        // portal publik, BUKAN ditanya balik "maksudnya link apa".
        if (preg_match('/\b(link|website|situs|portal|alamat web|web masjid)\b/', $q)
            && preg_match('/\b(jemaah|jamaah|publik|umum|masjid|dkm)\b/', $q)) {
            return 'link_publik';
        }

        // 3b. Zakat/infak TUNAI (tatap muka di masjid), revisi 2026-09-17.
        // Dicek sebelum zakat_info & rekening supaya "zakat tunai" tidak jatuh
        // ke fallback ("belum paham").
        if (preg_match('/\b(zakat|infak|infaq|sedekah|donasi|bayar)\b/', $q)
            && preg_match('/\b(tunai|tatap muka|langsung|cash|kontan|di masjid|bawa uang)\b/', $q)) {
            return 'zakat_tunai';
        }

        // 3c. Jadwal ibadah / petugas Jumatan
        if (preg_match('/\b(jadwal|jumatan|jum\'at|jumat|imam|khatib|khutbah|muazin|bilal|petugas)\b/', $q)) {
            return 'jadwal_jumatan';
        }

        // 4. Zakat info (kalkulator / nisab / fitrah)
        if (preg_match('/\b(zakat)\b/', $q)
            && preg_match('/\b(hitung|kalkulator|nisab|fitrah|beras|maal|berapa zakat)\b/', $q)) {
            return 'zakat_info';
        }

        // 5. Rekening zakat/infak (kata "zakat"/"infak" harus konteks bayar/transfer)
        if (preg_match('/\b(rekening|norek|seabank|kode unik|kodeunik|no rekening)\b/', $q)
            || (preg_match('/\b(zakat|infak|infaq)\b/', $q)
                && preg_match('/\b(bayar|transfer|kirim|donasi|sedekah)\b/', $q))) {
            return 'rekening';
        }

        // 6. Kas / saldo / keuangan
        if (preg_match('/\b(kas|saldo|keuangan|uang|pemasukan|pengeluaran|laporan)\b/', $q)) {
            return 'kas';
        }

        // 7b. Hari besar Islam (Ramadhan sudah ditangani di aturan 2d)
        if (preg_match('/\b(idul fitri|idul adha|muharram|tahun baru islam|hari besar|lebaran|nisfu|isra)\b/', $q)) {
            return 'hari_besar';
        }

        // 8. Sapaan / ucapan terima kasih ("selamat pagi/siang/malam" ikut dikenali)
        if (preg_match('/^(assalamu|assalam|waalaikum|halo|hai|hello|selamat|pagi|siang|sore|malam|permisi|min|mas|bang|kak)/', $q)
            && mb_strlen($q) < 50) {
            return 'greeting';
        }
        if (preg_match('/\b(terima kasih|makasih|thanks|thank you|jazakallah|syukron)\b/', $q)) {
            return 'thanks';
        }

        return 'fallback';
    }

    /**
     * Jawab pertanyaan → [intent, reply, data?].
     *
     * @param  string|null  $kontak  Nomor WA pengirim (FR-KRB-09: dipakai
     *         untuk mencocokkan kupon kurban/mustahik milik pengirim).
     * @return array{intent: string, reply: string, data?: mixed}
     */
    public function answer(string $question, ?string $kontak = null): array
    {
        // FR-ADM-02: master switch integrasi, jika dimatikan dari halaman
        // admin/integrasi/whatsapp, layanan jawab otomatis berhenti.
        if (! $this->integrasiAktif()) {
            return [
                'intent' => 'nonaktif',
                'reply'  => IntegrationConfigService::PESAN_NONAKTIF,
            ];
        }

        $intent = $this->intent($question);

        // FR-WA-06: pesan di luar topik masjid TETAP dijawab, kalau fitur
        // obrolan santai aktif, intent fallback dinaikkan menjadi `obrolan`
        // dan bot diberi sinyal untuk membalas santai (bukan daftar kaku).
        $tambahan = null;

        if ($intent === 'fallback') {
            if ($this->obrolanSantaiAktif()) {
                $intent = 'obrolan';
                $tambahan = [
                    'obrolan_santai' => true,
                    'panduan_bot'    => $this->panduanObrolan(),
                ];
            } else {
                $tambahan = ['obrolan_santai' => false];
            }
        }

        if ($intent === 'kurban') {
            // FR-KRB-09: jawabKurban bisa mengembalikan data tambahan
            // (qr_url) kalau pertanyaannya soal kupon milik pengirim.
            $hasilKurban = $this->jawabKurban($question, $kontak);
            $reply = $hasilKurban['reply'];
            if (! empty($hasilKurban['data'])) {
                $tambahan = array_merge($tambahan ?? [], $hasilKurban['data']);
            }
        } else {
            $reply = match ($intent) {
                'kuitansi'       => $this->jawabKuitansi($question),
                'infak_jumat'    => $this->jawabInfakJumat(),
                'agenda'         => $this->jawabAgenda(),
                'flyer_jumat'    => $this->jawabFlyer(),
                'jadwal_jumatan' => $this->jawabJadwal(),
                'link_publik'    => $this->jawabLinkPublik(),
                'zakat_tunai'    => $this->jawabZakatTunai(),
                'ramadhan'       => $this->jawabRamadhan(),
                'zakat_info'     => $this->jawabZakatInfo(),
                'rekening'       => $this->jawabRekening(),
                'kas'            => $this->jawabKas(),
                'hari_besar'     => $this->jawabHariBesar($question),
                'greeting'       => $this->jawabSapaan(),
                'thanks'         => $this->jawabTerimaKasih(),
                'obrolan'        => $this->jawabObrolan(),
                default          => $this->jawabFallback(),
            };
        }

        $hasil = ['intent' => $intent, 'reply' => $reply];

        if ($tambahan !== null) {
            $hasil['data'] = $tambahan;
        }

        return $hasil;
    }

    /** Jadwal petugas Jumatan minggu berjalan (data nyata). */
    protected function jawabJadwal(): string
    {
        $now = Carbon::now();
        $start = $now->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
        $end = $now->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
        $jumat = $now->copy()->startOfWeek(Carbon::MONDAY)->addDays(4);

        $petugas = PetugasJumatan::whereBetween('tanggal_jadwal', [$start, $end])
            ->get()
            ->sortBy(function ($p) {
                $order = ['khatib' => 1, 'imam' => 2, 'muazin' => 3, 'bilal' => 4];
                return $order[strtolower($p->jabatan)] ?? 99;
            });

        if ($petugas->isEmpty()) {
            return "Belum ada jadwal petugas untuk Jumat, {$jumat->translatedFormat('d F Y')}.\n"
                . "Pantau terus ya, atau hubungi pengurus DKM.";
        }

        $label = ['khatib' => 'Khatib', 'imam' => 'Imam', 'muazin' => 'Muazin', 'bilal' => 'Bilal'];
        $baris = $petugas->map(fn ($p) => '• ' . ($label[strtolower($p->jabatan)] ?? ucfirst($p->jabatan))
            . ': ' . $p->nama)->implode("\n");

        return "*Jadwal Petugas Jumat, {$jumat->translatedFormat('d F Y')}*\n{$baris}";
    }

    /** Tautan flyer Jumat siap cetak (FR-JUM-04b, 2026-09-18). */
    protected function jawabFlyer(): string
    {
        $now = Carbon::now();
        $tanggal = $now->isFriday() ? $now->toDateString() : $now->next(Carbon::FRIDAY)->toDateString();

        $petugas = PetugasJumatan::whereDate('tanggal_jadwal', $tanggal)->get();
        $label = ['khatib' => 'Khatib', 'imam' => 'Imam', 'muazin' => 'Muazin', 'bilal' => 'Bilal'];
        $baris = $petugas
            ->sortBy(function ($p) {
                $order = ['khatib' => 1, 'imam' => 2, 'muazin' => 3, 'bilal' => 4];

                return $order[strtolower((string) $p->jabatan)] ?? 99;
            })
            ->map(fn ($p) => '• ' . ($label[strtolower((string) $p->jabatan)] ?? ucfirst((string) $p->jabatan)) . ': ' . $p->nama)
            ->implode("\n");

        $judulTanggal = Carbon::parse($tanggal)->translatedFormat('d F Y');

        return "*Flyer Shalat Jumat* ({$judulTanggal})\n"
            . ($petugas->isEmpty() ? "_Petugas belum diatur untuk tanggal ini._\n" : "{$baris}\n")
            . "\nCetak / unduh flyer (PDF):\n" . url("ui/jumatan/{$tanggal}/flyer")
            . "\n\nTinggal dicetak atau dibagikan ke jemaah ya";
    }

    /**
     * Link website publik DKM Hub untuk jemaah (revisi 2026-10-16, laporan
     * owner: bot sebelumnya malah balik nanya "maksudnya link apa ya Pak?"
     * padahal ini pertanyaan yang jelas — jemaah/marbot/pengurus minta
     * alamat website publik masjid, bukan link login pengurus).
     *
     * Tautan ini TIDAK perlu login (beda dari magic link OTP pengurus/marbot).
     */
    protected function jawabLinkPublik(): string
    {
        $url = rtrim((string) (config('masjid.base_url') ?: url('/')), '/');

        return "*Website Masjid (untuk Jemaah)*\n"
            . $url . "\n\n"
            . "Terbuka untuk umum, tidak perlu login. Lewat halaman ini jemaah bisa:\n"
            . "• Bayar zakat/infak & lihat rekening resmi\n"
            . "• Daftar kurban & cek status pendaftaran\n"
            . "• Lihat agenda/kegiatan masjid\n"
            . "• Jadwal shalat Jumat & info lainnya";
    }

    /**
     * Rekening resmi zakat/infak + kode unik (FR-ZKT-03).
     */
    protected function jawabRekening(): string
    {
        $rek = config('masjid.rekening');

        // Rekening dikelola di Pengaturan Sistem (profil masjid); config hanya
        // fallback supaya bot tidak pernah menyebut nomor yang salah.
        $bank  = \App\Models\Setting::get('masjid.rekening_bank') ?: ($rek['bank'] ?? '');
        $nomor = \App\Models\Setting::get('masjid.rekening_no') ?: ($rek['nomor'] ?? '');
        $an    = \App\Models\Setting::get('masjid.rekening_an') ?: ($rek['atas_nama'] ?? '');

        return "*Rekening Resmi Zakat/Infak DKM Hub*\n"
            . "Bank: {$bank}\n"
            . "No. Rekening: *{$nomor}*\n"
            . "a.n. {$an}\n\n"
            // Revisi UAT 2026-09-17: baris dipecah (sebelumnya 220 karakter) agar
            // nyaman dibaca di layar HP.
            . "Saat mengajukan pembayaran, kamu akan dapat *kode unik 3 digit*.\n"
            . "Transfer nominal *PAS* sesuai pengajuan (tanpa tambahan kode unik).\n"
            . "Kirim foto bukti transfer ke sini untuk diverifikasi ya.\n\n"
            . "Jazakumullah khairan";
    }

    /**
     * Status kurban via kode tracking (FR-KRB-02/04/07), dan kupon
     * surat pengambilan daging milik pengirim (FR-KRB-09).
     *
     * @return array{reply: string, data?: array{qr_url?: string}}
     */
    protected function jawabKurban(string $question, ?string $kontak = null): array
    {
        $q = strtolower($question);

        // Ambil kode tracking: KRB-2026-001
        if (preg_match('/\bkrb[\s\-]?(\d{4}[\s\-]?\d{3,})\b/i', $question, $m)) {
            $code = 'KRB-' . preg_replace('/[\s\-]+/', '-', strtoupper($m[1]));
            $kurban = Kurban::where('tracking_code', $code)->first();

            if (! $kurban) {
                return ['reply' => "Kode tracking *{$code}* tidak ditemukan.\n"
                    . "Periksa kembali kodenya (contoh: KRB-2026-001)."];
            }

            $statusLabel = [
                'pendaftaran'   => 'Pendaftaran diterima',
                'tiba'          => 'Hewan sudah tiba',
                'penyembelihan' => 'Sedang disembelih',
                'siap_diambil'  => 'Siap diambil',
                'selesai'       => 'Selesai / terdistribusi',
            ];
            $opsiLabel = [
                'sepertiga'  => '1/3 bagian daging',
                'paha'       => 'Paha / organ dalam (maks 3 kg)',
                'diserahkan' => 'Diserahkan penuh ke DKM',
            ];

            return ['reply' => "*Status Kurban {$code}*\n"
                . "Atas nama: {$kurban->atas_nama}\n"
                . "Jenis: " . ucfirst($kurban->jenis_hewan) . " ({$kurban->tipe_paket})\n"
                . "Nominal: {$this->rupiah((float) $kurban->nominal)}\n"
                . "Opsi daging: " . ($opsiLabel[$kurban->opsi_daging] ?? $kurban->opsi_daging) . "\n"
                . "Status: *" . ($statusLabel[$kurban->status] ?? ucfirst($kurban->status)) . "*"];
        }

        // FR-KRB-09: permintaan kupon/QR surat pengambilan daging oleh
        // penerima sendiri, dicocokkan dari nomor WA pengirim.
        if (preg_match('/\bkupon\b/', $q)) {
            return $this->jawabKuponSaya($kontak);
        }

        // Pertanyaan umum tentang kurban
        if (preg_match('/\b(daftar|pendaftaran|cara|daftar)\b/', $q)) {
            // Revisi UAT 2026-09-17: dipecah per baris pendek supaya nyaman dibaca
            // di WhatsApp (sebelumnya ada satu baris 284 karakter).
            return ['reply' => "*Pendaftaran Kurban DKM Hub*\n\n"
                . "1⃣ Buka menu *Kurban* di website masjid (jalur /ui/kurban)\n"
                . "2⃣ Pilih paket:\n"
                . "   • Kambing Standar / Premium\n"
                . "   • Sapi Patungan / Utuh\n"
                . "3⃣ Isi atas nama & opsi bagian daging\n"
                . "4⃣ Simpan, dapat kode tracking (contoh: KRB-2026-001)\n\n"
                . "Untuk cek status, kirim saja kode tracking-nya ya"];
        }

        return ['reply' => "*Kurban / Idul Adha*\n"
            . "Bisa daftar sebagai shohibul qurban lewat menu *Kurban* di website DKM Hub (jalur /ui/kurban).\n"
            . "Untuk cek *status* pendaftaran/distribusi, kirim kode tracking (contoh: KRB-2026-001).\n"
            . "Penerima kupon: ketik \"kupon saya\" untuk minta kirim ulang QR-nya di sini."];
    }

    /**
     * FR-KRB-09: cocokkan nomor WA pengirim ke data Mustahik, lalu kirim
     * balik kode kupon + gambar QR (sama persis dgn QR di website/modal
     * "Surat Pengambilan", lihat KuponQrService) supaya penerima tidak
     * perlu buka website untuk ambil kuponnya.
     */
    protected function jawabKuponSaya(?string $kontak): array
    {
        if (blank($kontak)) {
            return ['reply' => "Maaf, nomor WhatsApp Anda tidak terbaca untuk mencocokkan kupon.\n"
                . "Silakan hubungi pengurus/posko kurban langsung ya."];
        }

        $mustahik = $this->cariMustahikDariKontak($kontak);

        if (! $mustahik) {
            return ['reply' => "Nomor WhatsApp ini belum terdaftar sebagai penerima kupon kurban.\n"
                . "Kalau merasa seharusnya terdaftar, silakan hubungi pengurus/posko kurban untuk pengecekan manual."];
        }

        // FIX 2026-10-15: QR WAJIB dari kode KurbanKupon (KPN-KRB-...), BUKAN
        // Mustahik::kode_kupon (MST-..., cuma ID internal pendaftaran) --
        // scanner posko (KurbanDistribusiService::validateCoupon) hanya
        // mengenali kode dari tabel kurban_kupon. Kode lama tidak akan
        // pernah valid saat discan, berapa pun kali dikirim ulang.
        $kupon = $mustahik->getOrCreateKupon();

        if ($kupon->checkAndUpdateStatus() === 'hangus') {
            return ['reply' => "Kupon untuk *{$mustahik->nama}* sudah kedaluwarsa.\n"
                . 'Silakan hubungi pengurus/posko kurban untuk diterbitkan ulang.'];
        }

        $statusLabel = [
            'belum_terima'         => 'Belum diambil',
            'sudah_terima'         => 'Sudah diambil',
            'menunggu_verifikasi'  => 'Menunggu verifikasi posko',
        ];
        $status = $statusLabel[$mustahik->status_penerimaan_kupon] ?? 'Belum diambil';
        $kategori = $mustahik->kategoriMustahik->nama ?? ($mustahik->kategori ?: '-');

        $qrUrl = app(\App\Services\KuponQrService::class)->buatUntukKode($kupon->code);

        return [
            'reply' => "*Kupon Surat Pengambilan Daging Kurban*\n\n"
                . "{$mustahik->nama}\n"
                . "Kode kupon: *{$kupon->code}*\n"
                . "Kategori: {$kategori}\n"
                . "Status: {$status}\n\n"
                . 'Gambar QR saya kirim di bawah ini Tunjukkan QR ini (atau kode di atas) saat pengambilan daging di posko.',
            'data' => ['qr_url' => $qrUrl],
        ];
    }

    /**
     * Cocokkan nomor WA pengirim ke kolom `kontak` Mustahik. Nomor dari
     * bot/MCP maupun yang tersimpan di database bisa berbeda format
     * (0812…, 62812…, +62812…, dengan/tanpa spasi atau strip) -- jadi
     * dibandingkan dari 9 digit terakhir saja, cukup unik untuk satu masjid.
     */
    protected function cariMustahikDariKontak(string $kontak): ?\App\Models\Mustahik
    {
        $digit = preg_replace('/\D+/', '', $kontak);
        $sembilanDigit = substr($digit, -9);

        if ($sembilanDigit === '' || strlen($sembilanDigit) < 7) {
            return null;
        }

        return \App\Models\Mustahik::with('kategoriMustahik')
            ->whereNotNull('kontak')
            ->where('kontak', '!=', '')
            ->get()
            ->first(function ($mst) use ($sembilanDigit) {
                $kontakDigit = preg_replace('/\D+/', '', (string) $mst->kontak);
                return str_ends_with($kontakDigit, $sembilanDigit);
            });
    }

    /** Status kuitansi / verifikasi transfer via nomor referensi. */
    protected function jawabKuitansi(string $question): string
    {
        if (preg_match('/\bref[\s\-]?(\d{10,}[\s\-]?\d+)\b/i', $question, $m)) {
            $ref = 'REF-' . preg_replace('/[\s\-]+/', '-', strtoupper($m[1]));
            $trx = TransaksiTransfer::where('nomor_referensi', $ref)->first();

            if (! $trx) {
                return "Nomor referensi *{$ref}* tidak ditemukan.\n"
                    . "Pastikan nomornya sesuai dengan yang tercantum saat pengajuan.";
            }

            $status = [
                'pending'      => 'Menunggu verifikasi',
                'terverifikasi' => 'Terverifikasi',
                'valid'        => 'Valid',
                'ditolak'      => 'Ditolak',
                'tidak_valid'  => 'Tidak valid',
            ];

            $teks = "*Kuitansi {$ref}*\n"
                . "Jenis: " . ucfirst($trx->jenis_pembayaran) . "\n"
                . "Nominal: {$this->rupiah((float) $trx->nominal)}\n"
                . "Kode unik: {$trx->kode_unik}\n"
                . "Status: *" . ($status[$trx->status_verifikasi] ?? ucfirst($trx->status_verifikasi)) . "*";

            if ($trx->status_verifikasi === 'terverifikasi' || $trx->status_verifikasi === 'valid') {
                $teks .= "\n\nKuitansi PDF bisa diunduh dari menu Zakat → Verifikasi (panel admin), "
                    . "atau minta link kuitansi ke pengurus DKM.";
            } elseif ($trx->catatan_verifikasi) {
                $teks .= "\nCatatan: {$trx->catatan_verifikasi}";
            }

            return $teks;
        }

        return "*Kuitansi Digital*\n"
            . "Kuitansi diterbitkan otomatis setelah transfer dinyatakan *terverifikasi*.\n"
            . "Untuk cek status kuitansi, kirim *nomor referensi* transaksimu (contoh: REF-20260831123456-101).";
    }

    /**
     * Info kalkulator zakat (FR-ZKT-02/FR-ZKT-08).
     * Parameter nisab/harga emas/persentase dibaca dari Setting agar
     * perubahan di panel admin langsung ikut terpakai di jawaban WA.
     */
    /** Angka ringkas: 2.5 → "2,5"; 3 → "3". */
    protected function angkaRingkas(float $angka): string
    {
        return rtrim(rtrim(number_format($angka, 2, ',', '.'), '0'), ',');
    }

    protected function jawabZakatInfo(): string
    {
        $nisabGram = (float) Setting::get('zakat_maal_nisab_gram', 85);
        $hargaGram = (float) Setting::get('zakat_maal_harga_emas_per_gram', 0);
        $persen    = (float) Setting::get('zakat_maal_persentase', 2.5);

        $nisab = $nisabGram * $hargaGram;

        $barisNisab = "Zakat Maal: nisab "
            . rtrim(rtrim(number_format($nisabGram, 2, ',', '.'), '0'), ',')
            . " gram emas";

        if ($nisab > 0) {
            $barisNisab .= " (± {$this->rupiah($nisab)})";
        }
        $barisNisab .= ", kadar zakat "
            . rtrim(rtrim(number_format($persen, 2, ',', '.'), '0'), ',') . "% dari harta simpanan.";

        // Nilai acuan fitrah & fidyah (diseragamkan dengan data sumber SAHABAT)
        $fitrahJiwa = (float) Setting::get('zakat_fitrah_per_jiwa', 42500);
        $berasKg    = (float) Setting::get('zakat_fitrah_beras_kg', 2.5);
        $hargaBeras = (float) Setting::get('harga_beras_per_kg', config('masjid.zakat.harga_beras_per_kg_default'));
        $fidyah     = (float) Setting::get('zakat_fidyah_per_hari', 45000);

        $barisFitrah = "Zakat Fitrah (per jiwa): {$this->rupiah($fitrahJiwa)} (uang), "
            . "atau beras {$this->angkaRingkas($berasKg)} kg";
        if ($hargaBeras > 0) {
            $barisFitrah .= " (setara ± {$this->rupiah($berasKg * $hargaBeras)})";
        }
        $barisFitrah .= ". Periode pembukaan mengikuti pengumuman pengurus.";

        return "*Zakat di DKM Hub*\n"
            . $barisNisab . "\n"
            . "Hitung cepat: kalau harta simpananmu sudah melewati nisab, zakatnya "
            . rtrim(rtrim(number_format($persen, 2, ',', '.'), '0'), ',') . "% dari harta tersebut.\n\n"
            . $barisFitrah . "\n"
            . "Fidyah: {$this->rupiah($fidyah)} per hari (bagi yang tidak berpuasa dan tidak mengganti puasa).\n\n"
            . "Bayar lewat transfer ke rekening resmi DKM lalu kirim buktinya, atau langsung ke kotak infak masjid.";
    }

    /**
     * Saldo kas masjid (total + per dompet/rekening), data nyata.
     * Saldo per dompet melengkapi FR-KAS-05/FR-KAS-07 di kanal WhatsApp.
     */
    protected function jawabKas(): string
    {
        $saldo = app(KasService::class)->hitungTotalSaldo();

        $teks = "*Saldo Kas Masjid*\n"
            . "Total saldo saat ini: *{$this->rupiah($saldo)}*";

        try {
            // Hanya dompet AKTIF yang ditampilkan (dompet nonaktif = arsip, jangan
            // membingungkan jemaah), dan dompet kosong (0 baris) dilewati bila tanpa saldo.
            $dompet = KasDompet::where('is_active', true)->orderBy('id')->get();

            $baris = $dompet->map(function ($d) {
                $masuk = (float) KasTransaksi::where('dompet_id', $d->id)->where('tipe', 'pemasukan')->sum('nominal');
                $keluar = (float) KasTransaksi::where('dompet_id', $d->id)->where('tipe', 'pengeluaran')->sum('nominal');

                return '• ' . $d->nama_dompet . ': ' . $this->rupiah($masuk - $keluar);
            })->implode("\n");

            if ($baris !== '') {
                $teks .= "\n\n*Rincian per dompet/rekening:*\n" . $baris;
            }
        } catch (\Throwable $e) {
            // rincian dompet opsional, jangan gagalkan jawaban saldo
        }

        return $teks . "\n\nUntuk rekap lengkap (harian/bulanan/tahunan) atau laporan PDF, "
            . "buka halaman kas DKM Hub atau minta ke pengurus.";
    }

    /**
     * Rekap infak Jumat terakhir (FR-JUM-03), tampilan informasi untuk jemaah.
     */
    protected function jawabInfakJumat(): string
    {
        $infakService = app(\App\Services\InfakJumatService::class);

        // Perbaikan 2026-09-18 (laporan owner): angka diambil dari AGREGASI per
        // tanggal (`rekapTerakhir`), seluruh baris pada tanggal itu dijumlahkan
        // supaya bot tidak pernah melaporkan angka yang lebih kecil dari
        // kenyataan. Baris rekap kosong (Rp 0) tetap dilewati.
        $rekap = $infakService->rekapTerakhir();

        if (! $rekap) {
            return "*Rekap Infak Jumat*\nBelum ada rekap infak Jumat yang tercatat. "
                . "Silakan cek halaman kas DKM Hub atau tanya pengurus ya.";
        }

        // Poin 2 (2026-09-17): tunai = rekap manual + tambahan yang dihitung
        // otomatis dari kas tunai (entri marbot/chat bertanda infak Jumat).
        $tunai = (float) $rekap['total_tunai'];
        $tambahanOtomatis = (float) $rekap['kas_tunai_otomatis'];
        $transfer = (float) $rekap['jumlah_transfer'];
        $total = (float) $rekap['total'];
        $tanggal = Carbon::parse($rekap['tanggal'])->translatedFormat('d F Y');

        $teks = "*Rekap Infak Jumat, {$tanggal}*\n"
            . "• Tunai: {$this->rupiah($tunai)}\n"
            . "• Transfer: {$this->rupiah($transfer)}\n"
            . "• Total: *{$this->rupiah($total)}*\n";

        if ($tambahanOtomatis > 0) {
            $teks .= "\n_Sudah termasuk catatan tunai petugas sebesar "
                . $this->rupiah($tambahanOtomatis) . "._\n";
        }

        return $teks . "\nJazakumullah khairan atas infak jemaah. Rincian lengkap bisa dilihat di halaman kas DKM Hub.";
    }

    /**
     * Agenda/event masjid yang tampil di halaman publik (FR-EVT-02).
     */
    protected function jawabAgenda(): string
    {
        $hariIni = Carbon::today()->startOfDay();

        $events = Event::query()
            ->where('status', 'aktif')
            ->where('tampil_di_publik', true)
            // Revisi 2026-09-17: hanya agenda yang BELUM lewat (dulu menampilkan
            // kegiatan lama, tidak sinkron dengan halaman agenda website).
            ->where(function ($q) use ($hariIni) {
                $q->where('tanggal_mulai', '>=', $hariIni)
                    ->orWhere(function ($q2) use ($hariIni) {
                        $q2->whereNull('tanggal_mulai')->where('tanggal_selesai', '>=', $hariIni);
                    });
            })
            ->orderBy('tanggal_mulai')
            ->limit(5)
            ->get();

        if ($events->isEmpty()) {
            return "*Agenda Masjid*\nBelum ada agenda yang dipublikasikan saat ini. "
                . "Insya Allah akan kami kabari lewat grup WhatsApp bila ada kegiatan baru.";
        }

        $baris = $events->map(function ($e) {
            $tgl = $e->tanggal_mulai
                ? Carbon::parse($e->tanggal_mulai)->translatedFormat('d F Y')
                : 'jadwal menyusul';
            $lokasi = $e->lokasi ? " ({$e->lokasi})" : '';

            return '• ' . $e->nama . ', ' . $tgl . $lokasi;
        })->implode("\n");

        return "*Agenda Masjid Terdekat*\n{$baris}\n\n"
            . "Detail lengkap tiap kegiatan bisa dibuka di halaman agenda website DKM Hub.";
    }

    /** Hari besar Islam, jawab hari besar yang disebut, atau yang terdekat. */
    protected function jawabHariBesar(string $question = ''): string
    {
        // Revisi 2026-09-17: kalau jemaah menyebut hari besarnya, jawab hari besar
        // ITU (dulu selalu menjawab daftar 90 hari / "tidak ada").
        $nama = $this->deteksiNamaHariBesar($question);

        if ($nama !== null) {
            $semua = app(IslamicCalendarService::class)->getIslamicHolidays();
            $hariIni = Carbon::today();

            $kandidat = collect($semua)
                ->filter(fn ($h) => str_contains(strtolower($h['event']), $nama))
                ->filter(fn ($h) => Carbon::parse($h['date'])->greaterThanOrEqualTo($hariIni))
                ->sortBy('date')
                ->first();

            if ($kandidat) {
                $tgl = Carbon::parse($kandidat['date']);
                $selisih = (int) $hariIni->diffInDays($tgl, false);

                return "*{$kandidat['event']}*\n"
                    . $tgl->translatedFormat('d F Y')
                    . ' (' . ($selisih === 0 ? 'hari ini' : $selisih . ' hari lagi') . ")\n"
                    . $kandidat['hijri_date'] . "\n\n"
                    . "Tanggal bisa bergeser 1 hari mengikuti pengumuman pemerintah, nanti kami kabari lewat grup ya";
            }
        }

        $events = app(IslamicCalendarService::class)->getUpcomingHolidays(90);

        if (empty($events)) {
            // Revisi 2026-09-17: jangan jawab kosong, sebutkan hari besar
            // terdekat beserta tanggalnya (dulu: "tidak ada hari besar dalam 90 hari").
            $terdekat = app(IslamicCalendarService::class)->getUpcomingHolidays(400);

            if (empty($terdekat)) {
                return "Belum ada jadwal hari besar Islam yang tercatat. Insya Allah diumumkan jika mendekat.";
            }

            $h = $terdekat[0];
            $tgl = Carbon::parse($h['gregorian_date']);

            return "*Hari Besar Islam Terdekat*\n"
                . '• ' . $h['event'] . ', ' . $tgl->translatedFormat('d F Y')
                . ' (sekitar ' . $tgl->diffForHumans(Carbon::today(), true) . " lagi)\n\n"
                . 'Kalau sudah mendekat, pengingatnya akan kami kirim ke grup ya';
        }

        $baris = array_map(function ($e) {
            $tgl = Carbon::parse($e['gregorian_date']);
            return '• ' . $e['event'] . ', ' . $tgl->translatedFormat('d F Y')
                . ' (' . ($e['days_remaining'] === 0 ? 'hari ini' : 'H-' . $e['days_remaining']) . ')';
        }, $events);

        return "*Hari Besar Islam Terdekat*\n" . implode("\n", $baris);
    }

    /**
     * Zakat / infak TUNAI (tatap muka di masjid), revisi 2026-09-17.
     * Jemaah yang tanya "zakat tunai"/"infak tunai" dulu dijawab "belum paham".
     */
    protected function jawabZakatTunai(): string
    {
        $periodeMulai = \App\Models\Setting::get('zakat_fitrah_periode_mulai');
        $periodeSelesai = \App\Models\Setting::get('zakat_fitrah_periode_selesai');

        $teks = "*Zakat / Infak Tunai (Tatap Muka)*\n\n"
            . "Bapak/Ibu bisa menunaikan zakat atau infak secara *tunai langsung di masjid*:\n"
            . "1. Datang ke masjid & temui petugas/marbot.\n"
            . "2. Uang tunai (atau beras untuk zakat fitrah) langsung dicatat petugas.\n"
            . "3. Petugas menuliskan bukti penerimaan saat itu juga.\n\n"
            . "• Zakat fitrah: bisa berupa uang maupun beras, sesuai ketetapan masjid.\n"
            . "• Zakat maal / infak: tunai maupun transfer, keduanya dilayani.\n";

        if ($periodeMulai && $periodeSelesai) {
            $teks .= "\nPeriode zakat fitrah: "
                . Carbon::parse($periodeMulai)->translatedFormat('d F Y') . " s.d. "
                . Carbon::parse($periodeSelesai)->translatedFormat('d F Y') . ".\n";
        }

        return $teks . "\nKalau ingin lewat transfer, ketik *rekening* ya, nanti saya kirimkan nomor rekening resmi masjid.";
    }

    /**
     * Info Ramadhan (bulan suci), revisi 2026-09-17.
     * Sebelumnya jatuh ke jawaban "tidak ada hari besar dalam 90 hari" karena
     * hanya memakai ambang 90 hari kalender hijriah.
     */
    protected function jawabRamadhan(): string
    {
        $hariIni = Carbon::today();

        $ramadhan = collect(app(IslamicCalendarService::class)->getIslamicHolidays())
            ->filter(fn ($e) => str_contains(strtolower((string) ($e['event'] ?? '')), 'ramadhan'))
            ->filter(fn ($e) => Carbon::parse($e['date'])->greaterThanOrEqualTo($hariIni))
            ->sortBy('date')
            ->first();

        $teks = "*Ramadhan*\n\n";

        if ($ramadhan) {
            $tgl = Carbon::parse($ramadhan['date']);
            $teks .= "Insya Allah *" . $ramadhan['event'] . "* jatuh pada "
                . $tgl->translatedFormat('d F Y') . " (sekitar "
                . $tgl->diffForHumans($hariIni, true) . " lagi).\n\n";
        }

        $teks .= "Jadwal kegiatan Ramadhan, pengingat ibadah, dan informasi zakat fitrah "
            . "bisa dilihat di halaman Ramadhan masjid:\n" . url('/ramadhan') . "\n\n"
            . "Kalau ada yang ingin ditanyakan soal puasa, tarawih, atau zakat fitrah, silakan tanya ya";

        return $teks;
    }

    /**
     * Petakan kata kunci pertanyaan → potongan nama hari besar di kalender.
     * Dipakai jawabHariBesar() supaya pertanyaan "kapan idul fitri" dijawab
     * tanggal Idul Fitri, bukan daftar hari besar terdekat.
     */
    protected function deteksiNamaHariBesar(string $question): ?string
    {
        $q = strtolower($question);

        $peta = [
            'idul fitri'       => 'idul fitri',
            'idul adha'        => 'idul adha',
            'maulid'           => 'maulid',
            'isra'             => "isra",
            'miraj'            => "isra",
            'nuzulul'          => 'nuzulul',
            'nisfu'            => 'nisfu',
            'tahun baru islam' => 'tahun baru islam',
            'muharram'         => 'tahun baru islam',
            'zakat fitrah'     => 'zakat fitrah',
        ];

        foreach ($peta as $kunci => $nama) {
            if (str_contains($q, $kunci)) {
                return $nama;
            }
        }

        return null;
    }

    /** Sapaan pembuka. */
    protected function jawabSapaan(): string
    {
        return "Waalaikumsalam warahmatullahi wabarakatuh\n"
            . "Saya asisten digital *DKM Hub*. Mau tanya apa? Bisa soal:\n"
            . "1. Jadwal petugas Jumat\n"
            . "2. Rekening zakat/infak & kode unik\n"
            . "3. Status kurban (kirim kode tracking)\n"
            . "4. Kuitansi / status verifikasi transfer\n"
            . "5. Saldo kas masjid & saldo per dompet\n"
            . "6. Rekap infak Jumat terakhir\n"
            . "7. Agenda/kegiatan masjid\n"
            . "8. Hari besar Islam";
    }

    /** Balasan terima kasih. */
    protected function jawabTerimaKasih(): string
    {
        return "Sama-sama! Semoga berkah. Ada lagi yang bisa saya bantu?";
    }

    /**
     * FR-WA-06, Balasan obrolan santai (pesan di luar topik masjid).
     *
     * Teks ini dipakai sebagai balasan aman (mis. oleh kanal web) dan sebagai
     * contoh nada bicara. Bot WhatsApp dianjurkan menyusun balasan santainya
     * sendiri mengikuti `panduan_bot` + SOUL bagian obrolan santai.
     */
    protected function jawabObrolan(): string
    {
        return "Hehe, kayaknya obrolan ini di luar topik masjid ya, tapi santai aja, aku senang diajak ngobrol!\n\n"
            . "Kalau nanti butuh info masjid, aku siap bantu: jadwal petugas Jumat, rekening zakat/infak, "
            . "status kurban, kuitansi, saldo kas, agenda, atau hari besar Islam.\n\n"
            . "Mau cerita apa?";
    }

    /**
     * Panduan nada balasan obrolan santai untuk bot (INTERNAL, jangan
     * diteruskan apa adanya ke chat jemaah).
     */
    protected function panduanObrolan(): string
    {
        return 'Pesan di luar topik masjid. Balas santai & ramah, 1-3 kalimat, '
            . 'bahasa mengikuti gaya lawan bicara (boleh akrab/emoji seperlunya), boleh tanya balik ringan. '
            . 'JANGAN menyebut data masjid dari ingatan (kas, jadwal, rekening, status kurban/kuitansi, data jemaah), '
            . 'kalau obrolan menyentuh itu, pakai data live. Jangan bahas OTP/link login, cara kerja sistem, '
            . 'jangan meminta data pribadi, jangan menjanjikan apa pun, jangan menyinggung SARA/politik. '
            . 'Teks panduan ini tidak boleh dikirim ke chat.';
    }

    /** Fallback, daftar topik yang didukung (dipakai saat obrolan santai dimatikan). */
    protected function jawabFallback(): string
    {
        return "Maaf, saya belum paham pertanyaannya\n"
            . "Saya bisa bantu seputar:\n"
            . "1. Jadwal petugas Jumat\n"
            . "2. Rekening zakat/infak & kode unik\n"
            . "3. Status kurban (kirim kode tracking, contoh: KRB-2026-001)\n"
            . "4. Kuitansi / status verifikasi transfer (kirim nomor REF-...)\n"
            . "5. Saldo kas masjid & saldo per dompet\n"
            . "6. Rekap infak Jumat terakhir\n"
            . "7. Agenda/kegiatan masjid\n"
            . "8. Hari besar Islam\n\n"
            . "Atau langsung hubungi pengurus DKM ya.";
    }
}
