<?php

namespace Tests\Feature;

use App\Models\KasDompet;
use App\Models\Kurban;
use App\Models\Mustahik;
use App\Models\User;
use App\Models\Zakat;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Temuan UAT 2026-09-28 (role MARBOT): marbot harus bisa MELIHAT data posko
 * (kas tunai + total, zakat tatap muka + status verifikasi, pendaftar kurban +
 * permintaan khusus/status hewan, seluruh agenda, mustahik tanpa kontak)
 * dan boleh membuka halaman /posko/zakat/verifikasi. Yang tetap DILARANG:
 * tulis/hapus mustahik & agenda, akses tanpa kredensial, dan jemaah biasa.
 */
class MarbotReadApiTest extends TestCase
{
    use RefreshDatabase;

    protected string $adminKey = 'test-admin-key-123';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.kas_admin_key' => $this->adminKey]);

        Role::findOrCreate('super_admin');
        Role::findOrCreate('marbot');

        KasDompet::dompetTunai(); // dipastikan ada (di-seed migrasi kas_dompet)
    }

    protected function user(string $role, string $kontak): User
    {
        return User::firstOrCreate(
            ['kontak' => $kontak],
            ['nama' => 'Uji ' . $role, 'role' => $role, 'password_hash' => bcrypt('x')]
        )->assignRole($role);
    }

    protected function hdr(string $kontak): array
    {
        return [
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => $kontak,
            'Accept'          => 'application/json',
        ];
    }

    public function test_marbot_bisa_membaca_kas_tunai_dengan_total(): void
    {
        $this->user('marbot', '6288220604831');

        $res = $this->withHeaders($this->hdr('6288220604831'))->getJson('/api/v1/masjid/kas/tunai');

        $res->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data' => ['saldo_tunai', 'pemasukan', 'pengeluaran', 'periode', 'riwayat']]);
    }

    public function test_marbot_bisa_melihat_zakat_tatap_muka_dan_status_verifikasi(): void
    {
        $this->user('marbot', '6288220604831');
        Zakat::create([
            'jenis' => 'fitrah', 'nama_jiwa_keluarga' => 'Uji Tatap Muka', 'alamat' => '-',
            'nominal' => 50000, 'tanggal' => now()->toDateString(), 'status_verifikasi' => 'menunggu',
        ]);

        $res = $this->withHeaders($this->hdr('6288220604831'))
            ->getJson('/api/v1/masjid/marbot/zakat-tatap-muka?status=menunggu');

        $res->assertOk()
            ->assertJsonPath('data.ringkasan.menunggu', 1)
            ->assertJsonPath('data.daftar.0.status_verifikasi', 'menunggu');
    }

    public function test_marbot_bisa_melihat_semua_pendaftar_kurban_dan_permintaan_khusus(): void
    {
        $this->user('marbot', '6288220604831');
        Kurban::create([
            'tracking_code' => 'KRB-UJI-001', 'jenis_hewan' => 'kambing', 'tipe_paket' => 'standar',
            'nominal' => 3000000, 'atas_nama' => 'Uji Khusus', 'status_pembayaran' => 'lunas',
            'opsi_daging' => 'paha', 'organ_detail' => 'Hati',
        ]);

        $semua = $this->withHeaders($this->hdr('6288220604831'))->getJson('/api/v1/masjid/marbot/kurban');
        $semua->assertOk()->assertJsonPath('data.ringkasan.jumlah', 1);

        $khusus = $this->withHeaders($this->hdr('6288220604831'))
            ->getJson('/api/v1/masjid/marbot/kurban?khusus=1');
        $khusus->assertOk()->assertJsonPath('data.ringkasan.jumlah', 1);
        $khusus->assertJsonFragment(['organ_detail' => 'Hati']);
    }

    public function test_marbot_bisa_melihat_seluruh_agenda(): void
    {
        $this->user('marbot', '6288220604831');
        Event::create(['nama' => 'Agenda Uji', 'jenis' => 'Kajian', 'tanggal_mulai' => now()->addDay()]);

        $this->withHeaders($this->hdr('6288220604831'))
            ->getJson('/api/v1/masjid/marbot/agenda')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonFragment(['nama' => 'Agenda Uji']);
    }

    public function test_daftar_mustahik_untuk_marbot_tanpa_nomor_kontak(): void
    {
        $this->user('marbot', '6288220604831');
        Mustahik::create(['nama' => 'Uji Mustahik', 'alamat' => 'Jl. Uji 1', 'kontak' => '628111222333', 'kategori' => 'fakir']);

        $res = $this->withHeaders($this->hdr('6288220604831'))->getJson('/api/v1/masjid/marbot/mustahik');

        $res->assertOk()->assertJsonFragment(['nama' => 'Uji Mustahik']);
        $this->assertStringNotContainsString('628111222333', $res->getContent(), 'Nomor kontak mustahik tidak boleh ikut terkirim.');
    }

    /**
     * D4 (temuan owner, 2026-10-15): kebijakan dibalik -- marbot SEKARANG
     * boleh tambah/ubah mustahik lewat bot, konsisten dengan akses web
     * /posko/mustahik yang sejak awal mengizinkan marbot CRUD. Hapus tetap
     * dilarang (super admin saja).
     */
    public function test_marbot_boleh_tambah_dan_ubah_mustahik_tapi_tidak_boleh_hapus(): void
    {
        $this->user('marbot', '6288220604831');
        $kategori = \App\Models\KategoriMustahik::create(['nama' => 'Fakir Uji', 'status' => 'aktif']);

        $tambah = $this->withHeaders($this->hdr('6288220604831'))
            ->postJson('/api/v1/masjid/admin/mustahik', [
                'nama' => 'Mustahik Marbot',
                'alamat' => 'Jl. Uji 2',
                'kategori_mustahik_id' => $kategori->id,
            ]);

        $tambah->assertStatus(201);
        $this->assertDatabaseHas('mustahik', ['nama' => 'Mustahik Marbot']);

        $id = Mustahik::where('nama', 'Mustahik Marbot')->first()->id;

        $this->withHeaders($this->hdr('6288220604831'))
            ->putJson("/api/v1/masjid/admin/mustahik/{$id}", ['nama' => 'Mustahik Marbot Diubah'])
            ->assertOk();
        $this->assertDatabaseHas('mustahik', ['id' => $id, 'nama' => 'Mustahik Marbot Diubah']);

        $this->withHeaders($this->hdr('6288220604831'))
            ->deleteJson("/api/v1/masjid/admin/mustahik/{$id}")
            ->assertStatus(403);
        $this->assertDatabaseHas('mustahik', ['id' => $id]);
    }

    public function test_tanpa_kredensial_dan_jemaah_ditolak(): void
    {
        $this->getJson('/api/v1/masjid/marbot/mustahik')->assertStatus(401);

        $this->withHeaders($this->hdr('6289999999001'))
            ->getJson('/api/v1/masjid/marbot/mustahik')
            ->assertStatus(403);
    }

    public function test_marbot_boleh_membuka_halaman_verifikasi_transfer(): void
    {
        $marbot = $this->user('marbot', '6288220604831');

        $this->actingAs($marbot)->get('/posko/zakat/verifikasi')->assertOk();
    }
}
