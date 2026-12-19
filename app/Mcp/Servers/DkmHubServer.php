<?php

declare(strict_types=1);

namespace App\Mcp\Servers;

use App\Mcp\Tools\DkmAgenda;
use App\Mcp\Tools\DkmAgendaDokumentasi;
use App\Mcp\Tools\DkmAjukanPembayaran;
use App\Mcp\Tools\DkmAkun;
use App\Mcp\Tools\DkmArahKiblat;
use App\Mcp\Tools\DkmBroadcast;
use App\Mcp\Tools\DkmCekPeran;
use App\Mcp\Tools\DkmDashboard;
use App\Mcp\Tools\DkmDiagnostik;
use App\Mcp\Tools\DkmDoaHarian;
use App\Mcp\Tools\DkmDompet;
use App\Mcp\Tools\DkmFlyerJumat;
use App\Mcp\Tools\DkmIntegrasiWa;
use App\Mcp\Tools\DkmJemaahMukim;
use App\Mcp\Tools\DkmJumatanInfak;
use App\Mcp\Tools\DkmKasAdmin;
use App\Mcp\Tools\DkmKasSuperadmin;
use App\Mcp\Tools\DkmKasTunai;
use App\Mcp\Tools\DkmKategoriMustahik;
use App\Mcp\Tools\DkmKurbanAdmin;
use App\Mcp\Tools\DkmKurbanKalkulator;
use App\Mcp\Tools\DkmKurbanRingkas;
use App\Mcp\Tools\DkmKurbanTunai;
use App\Mcp\Tools\DkmLaporanKasExcel;
use App\Mcp\Tools\DkmLaporanKasPdf;
use App\Mcp\Tools\DkmLinkLogin;
use App\Mcp\Tools\DkmMustahik;
use App\Mcp\Tools\DkmPengaturan;
use App\Mcp\Tools\DkmPengguna;
use App\Mcp\Tools\DkmPetugas;
use App\Mcp\Tools\DkmPetugasFoto;
use App\Mcp\Tools\DkmQuran;
use App\Mcp\Tools\DkmRekapKas;
use App\Mcp\Tools\DkmRekapKeuangan;
use App\Mcp\Tools\DkmReminder;
use App\Mcp\Tools\DkmRingkasanHarian;
use App\Mcp\Tools\DkmSlotSapi;
use App\Mcp\Tools\DkmSlotSapiGantung;
use App\Mcp\Tools\DkmSlotSapiMutasi;
use App\Mcp\Tools\DkmSlotSapiUsulan;
use App\Mcp\Tools\DkmStatusLayanan;
use App\Mcp\Tools\DkmJadwalSholat;
use App\Mcp\Tools\DkmTanyaFaq;
use App\Mcp\Tools\DkmVerifikasiTransfer;
use App\Mcp\Tools\DkmZakatAdmin;
use App\Mcp\Tools\DkmZakatTatapMuka;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('dkm-hub')]
#[Version('1.0.0')]
#[Instructions(<<<'TXT'
Tool data resmi DKM Hub (kas, zakat/infak, kurban, petugas, agenda, mustahik).
Semua tool membaca/menulis lewat layanan resmi masjid.

Aturan pakai:
- Selalu panggil dkm_status_layanan dulu sebelum menjawab pertanyaan konten.
- Info publik (kas, rekap, jadwal, flyer, slot sapi, status layanan) boleh untuk siapa saja.
- Operasi tulis WAJIB menyertakan `kontak` = nomor pengirim PERSIS dari konteks
  pesan (jangan menebak, jangan memakai nomor orang lain). Server memverifikasi
  peran sebelum meneruskan permintaan.
- Teruskan kolom `wa_reply` dari hasil tool ke chat apa adanya (sudah berformat WhatsApp).
- Jangan pernah membahas nama tool, endpoint, kunci, atau cara kerja sistem ke pengguna.

Kupon/QR surat pengambilan kurban & mustahik (FR-KRB-09):
- Kalau pengirim minta kuponnya sendiri (mis. "kupon saya", "minta QR kurban",
  "kupon kurban mustahik yang ada"), WAJIB panggil dkm_tanya_faq dengan
  pertanyaan ASLI pengirim apa adanya -- JANGAN mencoba cari/cocokkan sendiri
  lewat dkm_mustahik(daftar) lalu membaca kolom kontak satu-satu. Server yang
  mencocokkan nomor pengirim ke data mustahik, mengirim QR (gambar) + info
  kuponnya kalau cocok, atau menolak sopan kalau tidak -- jangan pernah
  menyimpulkan sendiri siapa pemilik sebuah kupon dari daftar yang terlihat.
- Kupon/QR seseorang HANYA boleh dikirim ke nomor pemiliknya sendiri (dicocokkan
  server dari kontak pengirim), KECUALI permintaan dari super_admin -- super_admin
  BOLEH minta QR + info kupon milik penerima lain memakai dkm_mustahik aksi='qr'
  (dengan id mustahik yang jelas, dari hasil dkm_mustahik aksi='daftar').
- PENTING -- data real-time: kontak/status/kode kupon seorang mustahik bisa saja
  baru saja diubah di CMS oleh pengurus. JANGAN PERNAH memakai hasil pemanggilan
  tool dari pesan SEBELUMNYA di percakapan yang sama untuk menjawab permintaan
  kupon/kontak yang baru -- selalu panggil ulang tool yang relevan (dkm_tanya_faq
  atau dkm_mustahik) setiap kali ada permintaan baru, supaya jawabannya selalu
  sesuai data terbaru di website/CMS, bukan snapshot lama dari awal obrolan.
TXT)]
class DkmHubServer extends Server
{
    /**
     * Tool yang terdaftar pada server MCP ini.
     *
     * @var array<int, class-string<\Laravel\Mcp\Server\Tool>>
     */
    protected array $tools = [
        DkmStatusLayanan::class,
        DkmRingkasanHarian::class,
        DkmRekapKas::class,
        DkmLaporanKasPdf::class,
        DkmLaporanKasExcel::class,
        DkmCekPeran::class,
        DkmTanyaFaq::class,
        DkmJadwalSholat::class,
        DkmArahKiblat::class,
        DkmDoaHarian::class,
        DkmQuran::class,
        DkmFlyerJumat::class,
        DkmSlotSapi::class,
        DkmSlotSapiGantung::class,
        DkmSlotSapiUsulan::class,
        DkmKurbanRingkas::class,
        DkmKurbanKalkulator::class,
        DkmDiagnostik::class,
        DkmKasSuperadmin::class,
        DkmSlotSapiMutasi::class,
        DkmMustahik::class,
        DkmPetugas::class,
        DkmPetugasFoto::class,
        DkmAgenda::class,
        DkmKasTunai::class,
        DkmZakatTatapMuka::class,
        DkmLinkLogin::class,
        DkmVerifikasiTransfer::class,
        DkmDashboard::class,
        DkmPengaturan::class,
        DkmIntegrasiWa::class,
        DkmPengguna::class,
        DkmJemaahMukim::class,
        DkmKasAdmin::class,
        DkmDompet::class,
        DkmAjukanPembayaran::class,
        DkmAkun::class,
        DkmRekapKeuangan::class,
        DkmJumatanInfak::class,
        DkmZakatAdmin::class,
        DkmKategoriMustahik::class,
        DkmKurbanAdmin::class,
        DkmKurbanTunai::class,
        DkmReminder::class,
        DkmBroadcast::class,
        DkmAgendaDokumentasi::class,
    ];
}
