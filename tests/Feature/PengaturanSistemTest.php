<?php

namespace Tests\Feature;

use App\Models\Kurban;
use App\Models\Setting;
use App\Models\User;
use App\Services\KurbanService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Revisi 2026-09-17 — Pengaturan Sistem:
 *  - semua field (profil masjid, periode, kurban, hak pekurban) TERSIMPAN ke DB
 *  - nilai yang tersimpan benar-benar DIKONSUMSI modul lain (dinamis)
 *  - tombol Zona Berbahaya berfungsi (queue restart & bersihkan cache)
 *  - export Excel panel admin tidak lagi 500
 */
class PengaturanSistemTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('super_admin');

        $this->admin = User::create([
            'nama'          => 'Admin Pengaturan',
            'kontak'        => '628110001111',
            'role'          => 'super_admin',
            'password_hash' => bcrypt('secret'),
            'status'        => 'aktif',
        ]);
        $this->admin->assignRole('super_admin');
    }

    protected function payloadPengaturan(array $override = []): array
    {
        return array_merge([
            'nama_masjid'               => 'Masjid Uji Pengaturan',
            'alamat_masjid'             => 'Jl. Pengaturan No. 7',
            'bank_masjid'               => 'SEABANK',
            'no_rekening'               => '901110038690',
            'nama_rekening'             => 'Margodemaz Putra Kusuma',
            'email_masjid'              => 'admin@masjid-uji.id',
            'kontak_masjid'             => '+62 822-0000-1111',
            'periode_mulai'             => '2026-09-10',
            'periode_selesai'           => '2026-09-20',
            'harga_beras'               => 15500,
            'kurban_mulai'              => '2026-06-01',
            'kurban_selesai'            => '2026-06-07',
            'alokasi_sapi'              => 7,
            'alokasi_kambing'           => 1,
            'estimasi_kambing_biasa'    => 11.5,
            'estimasi_kambing_premium'  => 15.5,
            'estimasi_sapi_patungan'    => 18.5,
            'estimasi_sapi_perorangan'  => 130,
            'sepertiga_persen'          => 30,
            'paha_cap_kg'               => 4,
        ], $override);
    }

    // ------------------------------------------------------------------
    // 1) SIMPAN KE DATABASE
    // ------------------------------------------------------------------

    public function test_semua_field_tersimpan_ke_tabel_settings(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/pengaturan/sistem', $this->payloadPengaturan())
            ->assertRedirect();

        // Profil masjid
        $this->assertSame('Masjid Uji Pengaturan', Setting::get('masjid.nama'));
        $this->assertSame('Jl. Pengaturan No. 7', Setting::get('masjid.alamat'));
        $this->assertSame('SEABANK', Setting::get('masjid.rekening_bank'));
        $this->assertSame('901110038690', Setting::get('masjid.rekening_no'));
        $this->assertSame('Margodemaz Putra Kusuma', Setting::get('masjid.rekening_an'));

        // Kurban
        $this->assertSame('7', (string) Setting::get('kurban.alokasi.sapi'));
        $this->assertSame('11.5', (string) Setting::get('kurban.estimasi.kambing_biasa'));
        $this->assertSame('18.5', (string) Setting::get('kurban.estimasi.sapi_patungan'));

        // Hak pekurban — dual-write: key .hak (dipakai halaman) + key lama (dibaca KurbanService)
        $this->assertSame('30', (string) Setting::get('kurban.hak.sepertiga_persen'));
        $this->assertSame('30', (string) Setting::get('kurban.sepertiga_persen'));
        $this->assertSame('4', (string) Setting::get('kurban.hak.paha_cap_kg'));
        $this->assertSame('4', (string) Setting::get('kurban.paha_cap_kg'));
    }

    public function test_nilai_kurban_tidak_lagi_ditimpa_default_hardcode(): void
    {
        // Simpan nilai non-default
        $this->actingAs($this->admin)
            ->post('/admin/pengaturan/sistem', $this->payloadPengaturan([
                'estimasi_kambing_biasa' => 12.75,
                'paha_cap_kg'            => 4.25,
            ]));

        // Halaman harus menampilkan nilai dari DB (bukan "10" / "3" hardcode)
        $this->actingAs($this->admin)
            ->get('/admin/pengaturan/sistem')
            ->assertOk()
            ->assertSee('value="12.75"', false)
            ->assertSee('value="4.25"', false);

        // Simpan ulang TANPA mengubah nilai → nilai DB harus tetap
        $this->actingAs($this->admin)
            ->post('/admin/pengaturan/sistem', $this->payloadPengaturan([
                'estimasi_kambing_biasa' => 12.75,
                'paha_cap_kg'            => 4.25,
            ]));

        $this->assertSame('12.75', (string) Setting::get('kurban.estimasi.kambing_biasa'));
    }

    // ------------------------------------------------------------------
    // 2) DINAMIS KE MODUL LAIN
    // ------------------------------------------------------------------

    public function test_kurban_service_membaca_setting_hak_pekurban(): void
    {
        // Hanya key .hak yang diisi (tanpa key legacy) → harus tetap terbaca
        Setting::set('kurban.hak.paha_cap_kg', 5, 'kurban');
        Setting::set('kurban.estimasi.sapi_patungan', 20, 'kurban');

        Kurban::create([
            'tracking_code'  => 'KRB-2026-901',
            'atas_nama'      => 'Pekurban Uji',
            'jenis_hewan'    => 'sapi',
            'tipe_paket'     => 'patungan',
            'opsi_daging'    => 'paha',
            'nominal'        => 2500000,
            'status'         => 'pendaftaran',
            'waktu_pendaftaran' => now(),
        ]);

        $hasil = app(KurbanService::class)->hitungKalkulasiDaging();

        // min(paha_cap = 5, estimasi 20) = 5
        $this->assertEquals(5, (float) $hasil['total_hak_pekurban_kg']);
    }

    public function test_setting_persen_sepertiga_dipakai_perhitungan(): void
    {
        Setting::set('kurban.sepertiga_persen', 25, 'kurban');
        Setting::set('kurban.estimasi.sapi_patungan', 20, 'kurban');

        Kurban::create([
            'tracking_code'  => 'KRB-2026-902',
            'atas_nama'      => 'Pekurban Sepertiga',
            'jenis_hewan'    => 'sapi',
            'tipe_paket'     => 'patungan',
            'opsi_daging'    => 'sepertiga',
            'nominal'        => 2500000,
            'status'         => 'pendaftaran',
            'waktu_pendaftaran' => now(),
        ]);

        $hasil = app(KurbanService::class)->hitungKalkulasiDaging();

        // 20 kg × 25% = 5 kg
        $this->assertEquals(5, (float) $hasil['total_hak_pekurban_kg']);
    }

    public function test_nama_masjid_dinamis_di_layout_admin(): void
    {
        Setting::set('masjid.nama', 'Masjid Dinamis Uji', 'profil');

        $this->actingAs($this->admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Masjid Dinamis Uji', false);
    }

    public function test_logo_masjid_dinamis_di_layout_admin(): void
    {
        Setting::set('masjid.logo', null, 'profil');
        $res = $this->actingAs($this->admin)->get('/admin/dashboard');
        $res->assertOk();
        $res->assertSee('mosque</span>', false);

        Setting::set('masjid.logo', 'masjid/logo-masjid-uji.jpg', 'profil');
        $res2 = $this->actingAs($this->admin)->get('/admin/dashboard');
        $res2->assertOk();
        $res2->assertSee('storage/masjid/logo-masjid-uji.jpg', false);
    }

    public function test_hapus_logo_masjid_dari_pengaturan_sistem(): void
    {
        Setting::set('masjid.logo', 'masjid/logo-lama.jpg', 'profil');

        $this->actingAs($this->admin)
            ->post('/admin/pengaturan/sistem', $this->payloadPengaturan([
                'hapus_logo' => true,
            ]))
            ->assertRedirect();

        $this->assertNull(Setting::get('masjid.logo'));
    }

    public function test_settings_service_mengembalikan_nilai_terbaru(): void
    {
        Setting::set('kurban.alokasi.sapi', 9, 'kurban');

        $this->assertSame('9', (string) app(SettingsService::class)->get('kurban.alokasi.sapi', 7));
    }

    // ------------------------------------------------------------------
    // 3) TOMBOL ZONA BERBAHAYA & EXPORT EXCEL
    // ------------------------------------------------------------------

    public function test_reset_queue_dan_bersihkan_cache_berfungsi(): void
    {
        $this->actingAs($this->admin)
            ->post('/admin/pengaturan/reset-queue')
            ->assertRedirect();

        $this->actingAs($this->admin)
            ->post('/admin/pengaturan/bersihkan-cache')
            ->assertRedirect();
    }

    public function test_export_excel_panel_admin_tidak_500(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/kas/export/excel');

        $response->assertOk();
        // Sejak revisi 2026-09-17 berkasnya .xlsx asli (OOXML), bukan HTML .xls
        $this->assertStringContainsString(
            'spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));
    }

    public function test_halaman_pengaturan_sistem_menampilkan_dompet_kas(): void
    {
        \App\Models\KasDompet::create([
            'nama_dompet'    => 'Bank Syariah Indonesia (BSI)',
            'tipe_akun'      => 'rekening',
            'nomor_rekening' => '7123456789',
            'atas_nama'      => 'DKM Al-Hikmah',
            'is_active'      => true,
        ]);

        $this->actingAs($this->admin)
            ->get('/admin/pengaturan/sistem')
            ->assertOk()
            ->assertSee('Dompet Kas Masjid')
            ->assertSee('7123456789')
            ->assertSee('DKM Al-Hikmah');
    }

    public function test_nama_dan_logo_masjid_dinamis_di_halaman_publik(): void
    {
        Setting::set('masjid.nama', 'Masjid Raya Al-Bayan', 'profil');
        Setting::set('masjid.logo', 'masjid/logo-bayan.png', 'profil');

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Masjid Raya Al-Bayan', false);
        $response->assertSee('storage/masjid/logo-bayan.png', false);
    }

    public function test_nama_masjid_dinamis_dan_tanpa_emoji_di_halaman_marbot(): void
    {
        Role::findOrCreate('marbot');
        $marbot = User::create([
            'nama'          => 'Kang Marbot',
            'kontak'        => '6281299998888',
            'role'          => 'marbot',
            'password_hash' => bcrypt('secret'),
            'status'        => 'aktif',
        ]);
        $marbot->assignRole('marbot');

        Setting::set('masjid.nama', 'Masjid Raya Al-Bayan', 'profil');

        $response = $this->actingAs($marbot)->get('/posko');
        $response->assertOk();
        $response->assertSee('Masjid Raya Al-Bayan', false);
        $response->assertSee('Posko Marbot', false);
        $response->assertSee(url('posko'), false);
        $response->assertDontSee('🙏', false);
    }

    public function test_jadwal_sholat_halaman_publik_dinamis_dan_selaras_pwa(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Jadwal Shalat Berjamaah', false);
        // Memastikan tidak lagi memakai data statis demo lama (15:05)
        $response->assertDontSee('>15:05<', false);
        // Memastikan nama-nama shalat tersaji
        $response->assertSee('Subuh', false);
        $response->assertSee('Dzuhur', false);
        $response->assertSee('Ashar', false);
        $response->assertSee('Maghrib', false);
        $response->assertSee('Isya', false);
        // Memastikan script sinkronisasi PWA / client-side engine tersedia
        $response->assertSee('syncPrayerTimesWithPWA', false);
        $response->assertSee('updatePrayerState', false);
        $response->assertSee('isNextPrayer', false);
    }
}
