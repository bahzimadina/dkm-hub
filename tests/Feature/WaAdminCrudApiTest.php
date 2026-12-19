<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\KategoriMustahik;
use App\Models\Mustahik;
use App\Models\PetugasJumatan;
use App\Models\KurbanSapiSlot;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * FR-WA-04 / FR-KRB-12 (revisi 2026-09-17): CRUD dari chat WhatsApp.
 *
 * Aturan yang dikunci di sini:
 *   - SEMUA endpoint /api/v1/masjid/admin/* butuh X-Admin-Key + caller
 *     super_admin (fail-closed: tanpa kunci 401, marbot 403).
 *   - Mutasi slot sapi juga hanya super_admin (marbot read-only).
 *   - Verifikasi pembayaran kurban TIDAK dilayani bot (dites di tempat lain).
 */
class WaAdminCrudApiTest extends TestCase
{
    use RefreshDatabase;

    protected string $adminKey = 'test-admin-key-123';

    protected ?User $superAdmin = null;

    protected ?User $marbotUser = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.kas_admin_key' => $this->adminKey]);
    }

    protected function buatUser(string $role, string $kontak): User
    {
        Role::findOrCreate($role);

        return User::firstOrCreate(
            ['kontak' => $kontak],
            [
                'nama'          => 'User ' . $role,
                'role'          => $role,
                'password_hash' => bcrypt('secret'),
            ]
        )->assignRole($role);
    }

    protected function headersSuperAdmin(): array
    {
        $this->superAdmin ??= $this->buatUser('super_admin', '628814507348');

        return [
            'X-Admin-Key'      => $this->adminKey,
            'X-Caller-Kontak'  => '628814507348',
        ];
    }

    protected function headersMarbot(): array
    {
        $this->marbotUser ??= $this->buatUser('marbot', '6281321312167');

        return [
            'X-Admin-Key'      => $this->adminKey,
            'X-Caller-Kontak'  => '6281321312167',
        ];
    }

    protected function kategoriAktif(): KategoriMustahik
    {
        return KategoriMustahik::firstOrCreate(
            ['nama' => 'Fakir'],
            ['status' => 'aktif']
        );
    }

    // ------------------------------------------------------------------
    // 1) GERBANG KEAMANAN
    // ------------------------------------------------------------------

    public function test_tanpa_kunci_ditolak_401(): void
    {
        $this->getJson('/api/v1/masjid/admin/mustahik')->assertStatus(401);

        $this->postJson('/api/v1/masjid/admin/mustahik', [
            'nama' => 'Uji', 'alamat' => 'Jl. Uji',
        ])->assertStatus(401);

        $this->postJson('/api/v1/masjid/admin/petugas', [
            'nama' => 'Uji', 'jabatan' => 'imam', 'tanggal_jadwal' => '2026-09-18',
        ])->assertStatus(401);

        $this->postJson('/api/v1/masjid/admin/agenda', ['nama' => 'Uji'])->assertStatus(401);

        $this->postJson('/api/v1/masjid/kurban/slot-sapi/alokasi', [
            'nama_shohibul' => 'Uji', 'jumlah_slot' => 1,
        ])->assertStatus(401);
    }

    public function test_marbot_ditolak_403(): void
    {
        $headers = $this->headersMarbot();

        $this->withHeaders($headers)
            ->getJson('/api/v1/masjid/admin/mustahik')
            ->assertStatus(403);

        $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/admin/petugas', [
                'nama' => 'Uji', 'jabatan' => 'imam', 'tanggal_jadwal' => '2026-09-18',
            ])
            ->assertStatus(403);

        $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/kurban/slot-sapi/alokasi', [
                'nama_shohibul' => 'Uji', 'jumlah_slot' => 1,
            ])
            ->assertStatus(403);
    }

    public function test_kontak_tak_terdaftar_ditolak_403(): void
    {
        $this->withHeaders([
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '6289999999999',
        ])->postJson('/api/v1/masjid/admin/agenda', ['nama' => 'Uji'])->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 2) MUSTAHIK
    // ------------------------------------------------------------------

    public function test_mustahik_crud_lengkap(): void
    {
        $kategori = $this->kategoriAktif();

        $store = $this->withHeaders($this->headersSuperAdmin())->postJson('/api/v1/masjid/admin/mustahik', [
            'nama'       => 'Ahmad Mustahik',
            'alamat'     => 'Jl. Masjid No. 10',
            'kontak'     => '628111222333',
            'kategori'   => 'Fakir',
            'tanggungan' => 3,
        ]);

        $store->assertStatus(201);
        $id = $store->json('data.id');

        $this->assertDatabaseHas('mustahik', [
            'id'                    => $id,
            'nama'                  => 'Ahmad Mustahik',
            'kategori_mustahik_id'  => $kategori->id,
        ]);

        $this->withHeaders($this->headersSuperAdmin())
            ->getJson('/api/v1/masjid/admin/mustahik?q=Ahmad')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1);

        $this->withHeaders($this->headersSuperAdmin())
            ->putJson('/api/v1/masjid/admin/mustahik/' . $id, ['nama' => 'Ahmad Diubah'])
            ->assertStatus(200);

        $this->assertDatabaseHas('mustahik', ['id' => $id, 'nama' => 'Ahmad Diubah']);

        $this->withHeaders($this->headersSuperAdmin())
            ->deleteJson('/api/v1/masjid/admin/mustahik/' . $id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('mustahik', ['id' => $id]);
    }

    public function test_mustahik_tanpa_tanggungan_dan_tanpa_kategori_id_tetap_tersimpan(): void
    {
        $this->kategoriAktif();

        $response = $this->withHeaders($this->headersSuperAdmin())->postJson('/api/v1/masjid/admin/mustahik', [
            'nama'     => 'Mustahik Minim Data',
            'alamat'   => 'Jl. Uji',
            'kategori' => 'Fakir',
        ]);

        // Regression: `tanggungan` NOT NULL (default 1) — dulu dikirim null → 500
        $response->assertStatus(201);
        $this->assertGreaterThanOrEqual(1, (int) Mustahik::where('nama', 'Mustahik Minim Data')->value('tanggungan'));
    }

    public function test_petugas_tanggal_jadwal_kembali_di_respons(): void
    {
        $response = $this->withHeaders($this->headersSuperAdmin())->postJson('/api/v1/masjid/admin/petugas', [
            'nama'           => 'Petugas Tanggal',
            'jabatan'        => 'muazin',
            'tanggal_jadwal' => '2026-10-02',
        ]);

        $response->assertStatus(201);

        // Regression: `tanggal_jadwal` tidak di-cast → dulu tampil null di API
        $this->assertSame('2026-10-02', $response->json('data.tanggal_jadwal'));
    }

    public function test_mustahik_kategori_tidak_dikenal_ditolak_422(): void
    {
        $this->withHeaders($this->headersSuperAdmin())->postJson('/api/v1/masjid/admin/mustahik', [
            'nama'     => 'Tanpa Kategori',
            'alamat'   => 'Jl. Uji',
            'kategori' => 'Kategori Ngawur',
        ])->assertStatus(422);
    }

    public function test_kategori_mustahik_terbaca_untuk_super_admin(): void
    {
        $this->kategoriAktif();

        $response = $this->withHeaders($this->headersSuperAdmin())
            ->getJson('/api/v1/masjid/admin/kategori-mustahik')
            ->assertStatus(200);

        // Tabel kategori bisa berisi data seed → pastikan 'Fakir' ikut terbaca
        $this->assertGreaterThanOrEqual(1, $response->json('data.total'));
        $this->assertStringContainsString('Fakir', json_encode($response->json('data.daftar')));
    }

    // ------------------------------------------------------------------
    // 3) PETUGAS JUMATAN
    // ------------------------------------------------------------------
    public function test_petugas_crud_lengkap(): void
    {
        $store = $this->withHeaders($this->headersSuperAdmin())->postJson('/api/v1/masjid/admin/petugas', [
            'nama'           => 'Ust. Fulan',
            'jabatan'        => 'khatib',
            'kontak'         => '628123456789',
            'tanggal_jadwal' => '2026-09-18',
        ]);

        $store->assertStatus(201);
        $id = $store->json('data.id');

        $this->assertDatabaseHas('petugas_jumatan', ['id' => $id, 'nama' => 'Ust. Fulan']);

        $this->withHeaders($this->headersSuperAdmin())
            ->getJson('/api/v1/masjid/admin/petugas?tanggal=2026-09-18')
            ->assertStatus(200)
            ->assertJsonPath('data.total', 1);

        $this->withHeaders($this->headersSuperAdmin())
            ->putJson('/api/v1/masjid/admin/petugas/' . $id, ['jabatan' => 'imam'])
            ->assertStatus(200);

        $this->assertDatabaseHas('petugas_jumatan', ['id' => $id, 'jabatan' => 'imam']);

        $this->withHeaders($this->headersSuperAdmin())
            ->deleteJson('/api/v1/masjid/admin/petugas/' . $id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('petugas_jumatan', ['id' => $id]);
    }

    public function test_petugas_jabatan_tidak_valid_ditolak_422(): void
    {
        $this->withHeaders($this->headersSuperAdmin())->postJson('/api/v1/masjid/admin/petugas', [
            'nama'           => 'Uji',
            'jabatan'        => 'tukang_sapu',
            'tanggal_jadwal' => '2026-09-18',
        ])->assertStatus(422);
    }

    // ------------------------------------------------------------------
    // 4) AGENDA
    // ------------------------------------------------------------------

    public function test_agenda_crud_lengkap(): void
    {
        $store = $this->withHeaders($this->headersSuperAdmin())->postJson('/api/v1/masjid/admin/agenda', [
            'nama'            => 'Kajian Rutin Ahad',
            'jenis'           => 'Kajian',
            'tanggal_mulai'   => '2026-09-20 08:00:00',
            'lokasi'          => 'Ruang Utama',
            'tampil_di_publik' => true,
        ]);

        $store->assertStatus(201);
        $id = $store->json('data.id');

        $this->assertDatabaseHas('events', ['id' => $id, 'nama' => 'Kajian Rutin Ahad']);

        $this->withHeaders($this->headersSuperAdmin())
            ->putJson('/api/v1/masjid/admin/agenda/' . $id, ['lokasi' => 'Lantai 2'])
            ->assertStatus(200);

        $this->assertDatabaseHas('events', ['id' => $id, 'lokasi' => 'Lantai 2']);

        $this->withHeaders($this->headersSuperAdmin())
            ->deleteJson('/api/v1/masjid/admin/agenda/' . $id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('events', ['id' => $id]);
    }

    public function test_agenda_kurban_tidak_boleh_dihapus_dari_chat(): void
    {
        $event = Event::create([
            'nama'  => 'Idul Adha & Qurban',
            'jenis' => 'Kurban',
            'status' => 'aktif',
        ]);

        $this->withHeaders($this->headersSuperAdmin())
            ->deleteJson('/api/v1/masjid/admin/agenda/' . $event->id)
            ->assertStatus(422);

        $this->assertDatabaseHas('events', ['id' => $event->id]);
    }

    // ------------------------------------------------------------------
    // 5) MUTASI SLOT SAPI (FR-KRB-12 revisi)
    // ------------------------------------------------------------------

    public function test_super_admin_bisa_alokasi_dan_subsidi_slot_sapi(): void
    {
        $headers = $this->headersSuperAdmin();

        $alokasi = $this->withHeaders($headers)->postJson('/api/v1/masjid/kurban/slot-sapi/alokasi', [
            'kelompok'      => 'SAPI-2026-01',
            'nama_shohibul' => 'H. Uji',
            'jumlah_slot'   => 2,
        ]);

        $alokasi->assertStatus(200)->assertJsonPath('status', 'success');

        $this->assertDatabaseHas('kurban_sapi_slots', [
            'kelompok'      => 'SAPI-2026-01',
            'nama_shohibul' => 'H. Uji',
        ]);

        $subsidi = $this->withHeaders($headers)->postJson('/api/v1/masjid/kurban/slot-sapi/subsidi', [
            'kelompok' => 'SAPI-2026-01',
        ]);

        $subsidi->assertStatus(200)->assertJsonPath('status', 'success');

        $this->assertGreaterThanOrEqual(1, KurbanSapiSlot::where('kelompok', 'SAPI-2026-01')->count());
    }

    public function test_alokasi_slot_melebihi_kuota_ditolak_422(): void
    {
        $this->withHeaders($this->headersSuperAdmin())->postJson('/api/v1/masjid/kurban/slot-sapi/alokasi', [
            'kelompok'      => 'SAPI-2026-01',
            'nama_shohibul' => 'Terlalu Banyak',
            'jumlah_slot'   => 99,
        ])->assertStatus(422);
    }

    // ------------------------------------------------------------------
    // 6) EXPORT EXCEL (bot minta laporan)
    // ------------------------------------------------------------------

    public function test_export_excel_kas_mengembalikan_url(): void
    {
        $response = $this->getJson('/api/v1/masjid/kas/excel?period=monthly');

        $response->assertStatus(200)->assertJsonPath('status', 'success');

        $url = $response->json('excel_url');
        $this->assertNotEmpty($url);
        $this->assertStringContainsString('.xls', $url);

        // Bersihkan berkas hasil uji
        $namaBerkas = basename(parse_url($url, PHP_URL_PATH));
        $path = public_path('exports/' . $namaBerkas);

        if (file_exists($path)) {
            @unlink($path);
        }
    }

    public function test_mustahik_tidak_terbaca_oleh_anonim(): void
    {
        Mustahik::create([
            'nama'   => 'Rahasia',
            'alamat' => 'Jl. Uji',
            'status' => 'terverifikasi',
        ]);

        $this->getJson('/api/v1/masjid/admin/mustahik')->assertStatus(401);
    }
}
