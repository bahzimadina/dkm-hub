<?php

namespace Tests\Feature;

use App\Models\Jemaah;
use App\Models\Setting;
use App\Models\User;
use App\Models\Zakat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Valuasi beras zakat fitrah (2026-09-23).
 *
 * Kasus nyata yang dilaporkan owner: DKM menetapkan harga beras acuan
 * (mis. Rp 15.000/kg) tetapi muzakki punya beras yang nilainya berbeda
 * (mis. Rp 20.000/kg) dan tidak punya cara menyatakannya.
 *
 * Sekarang: muzakki/amil bisa mengisi `harga_beras_per_kg` → sistem menyimpan
 * harga + `nilai_beras` (= harga × berat), dan default acuan disamakan lewat
 * `config('masjid.zakat.harga_beras_per_kg_default')`.
 */
class ZakatValuasiBerasTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $marbot;
    protected string $adminKey = 'uji-kunci-valuasi-beras';

    protected function setUp(): void
    {
        parent::setUp();

        // Kunci tulis kas/zakat untuk jalur API (di produksi dari KAS_ADMIN_KEY .env).
        config(['services.kas_admin_key' => $this->adminKey]);

        Role::findOrCreate('super_admin');
        Role::findOrCreate('marbot');

        $this->admin = User::create([
            'nama'          => 'Admin Valuasi',
            'kontak'        => '628110099001',
            'role'          => 'super_admin',
            'password_hash' => bcrypt('password'),
            'status'        => 'aktif',
            'api_key'       => 'dkm_valuasi_key',
        ]);
        $this->admin->assignRole('super_admin');

        $this->marbot = User::create([
            'nama'          => 'Marbot Valuasi',
            'kontak'        => '628110099002',
            'role'          => 'marbot',
            'password_hash' => bcrypt('password'),
            'status'        => 'aktif',
            'api_key'       => 'dkm_valuasi_marbot_key',
        ]);
        $this->marbot->assignRole('marbot');

        // Periode fitrah dibuka agar form publik bisa dipakai.
        Setting::set('zakat_fitrah_periode_mulai', now()->subDay()->toDateString(), 'zakat_fitrah');
        Setting::set('zakat_fitrah_periode_selesai', now()->addDay()->toDateString(), 'zakat_fitrah');
        Setting::set('harga_beras_per_kg', 18000, 'zakat_fitrah');
    }

    protected function muatanFitrah(array $tambahan = []): array
    {
        return array_merge([
            'jenis'           => 'fitrah',
            'metode_pembayaran' => 'tunai',
            'tanggal'         => now()->toDateString(),
            'nama_muzakki'    => 'Muzakki Beras Uji',
            'alamat'          => 'Jl. Uji No. 1',
            'berat_beras_kg'  => 2.5,
        ], $tambahan);
    }

    public function test_fitrah_dengan_nilai_beras_sendiri_tersimpan(): void
    {
        // Muzakki menilai berasnya Rp 20.000/kg (lebih tinggi dari acuan DKM Rp 18.000).
        $response = $this->post(route('zakat.store'), $this->muatanFitrah([
            'harga_beras_per_kg' => 20000,
        ]));

        $response->assertRedirect();

        $zakat = Zakat::latest('id')->first();
        $this->assertNotNull($zakat);
        $this->assertSame('fitrah', $zakat->jenis);
        $this->assertEquals(20000, (float) $zakat->harga_beras_per_kg);
        $this->assertEquals(50000, (float) $zakat->nilai_beras); // 20.000 × 2,5 kg
        $this->assertEquals(2.5, (float) $zakat->berat_beras_kg);
    }

    public function test_fitrah_tanpa_nilai_beras_tidak_mengisi_nilai(): void
    {
        $this->post(route('zakat.store'), $this->muatanFitrah())->assertRedirect();

        $zakat = Zakat::latest('id')->first();
        $this->assertNull($zakat->harga_beras_per_kg);
        $this->assertNull($zakat->nilai_beras);
    }

    public function test_admin_tatap_muka_mencatat_nilai_beras(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.zakat.store-direct'), [
                'jenis'              => 'fitrah',
                'nama_jiwa_keluarga' => 'Ibu Beras Premium',
                'alamat'             => 'Jl. Uji',
                'nominal'            => 0,
                'berat_beras_kg'     => 3,
                'harga_beras_per_kg' => 22000,
                'tanggal'            => now()->toDateString(),
                'status_verifikasi'  => 'terverifikasi',
            ])->assertRedirect();

        $zakat = Zakat::where('nama_jiwa_keluarga', 'Ibu Beras Premium')->first();
        $this->assertNotNull($zakat);
        $this->assertEquals(22000, (float) $zakat->harga_beras_per_kg);
        $this->assertEquals(66000, (float) $zakat->nilai_beras); // 22.000 × 3 kg
    }

    public function test_api_marbot_tatap_muka_menerima_nilai_beras(): void
    {
        $response = $this->withHeaders([
            'X-Admin-Key'      => $this->adminKey,
            'X-Caller-Kontak'  => $this->marbot->kontak,
        ])->postJson('/api/v1/masjid/zakat/tatap-muka', [
            'jenis'              => 'fitrah',
            'nama_jiwa_keluarga' => 'Jemaah Beras Bot',
            'alamat'             => 'Jl. Bot',
            'nominal'            => 0,
            'berat_beras_kg'     => 2.5,
            'harga_beras_per_kg' => 20000,
            'tanggal'            => now()->toDateString(),
            'status_verifikasi'  => 'menunggu',
        ]);

        $response->assertSuccessful()->assertJsonPath('status', 'success');

        $zakat = Zakat::where('nama_jiwa_keluarga', 'Jemaah Beras Bot')->first();
        $this->assertNotNull($zakat);
        $this->assertEquals(50000, (float) $zakat->nilai_beras);
        $this->assertStringContainsString('Nilai beras', (string) $response->json('wa_reply'));
    }

    public function test_default_harga_beras_seragam_di_semua_halaman(): void
    {
        // Hapus setelan → fallback harus dari config (bukan 15.000 vs 18.000 yang berbeda-beda).
        Setting::where('key', 'harga_beras_per_kg')->delete();
        \Illuminate\Support\Facades\Cache::flush();

        $default = (float) config('masjid.zakat.harga_beras_per_kg_default');
        $this->assertSame(15000.0, $default);

        // Halaman pengaturan sistem memakai fallback yang sama (input angka mentah)
        $response = $this->actingAs($this->admin)->get(route('admin.pengaturan.sistem'));
        $response->assertOk();
        $response->assertSee('15000');

        // Form publik juga memakai fallback yang sama (placeholder acuan)
        $publik = $this->get(route('zakat.create'));
        $publik->assertOk();
        $publik->assertSee('15.000');
    }

    public function test_muzakki_tanpa_isi_harga_tetap_bisa_kirim_form(): void
    {
        // Regresi: field baru HARUS opsional (jangan sampai memblokir muzakki).
        $response = $this->post(route('zakat.store'), $this->muatanFitrah([
            'harga_beras_per_kg' => '',
        ]));

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertSame(1, Zakat::count());
    }
}
