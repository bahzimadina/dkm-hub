<?php

namespace Tests\Feature;

use App\Models\KasTransaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * FR-WA-01 (Revisi PRD v1.1): Marbot read-only untuk data kas.
 *
 *  - Endpoint BACA (summary, rekap, pdf, detail) tetap terbuka.
 *  - Endpoint TULIS (POST/PUT/DELETE kas, auto-entry, verify-payment)
 *    wajib header X-Admin-Key; caller yang terdaftar sebagai Marbot
 *    selalu ditolak (403) meskipun kunci valid.
 */
class KasWriteAccessTest extends TestCase
{
    use RefreshDatabase;

    protected string $adminKey = 'test-admin-key-123';

    protected function setUp(): void
    {
        parent::setUp();

        // Samakan dengan env KAS_ADMIN_KEY di phpunit.xml
        config(['services.kas_admin_key' => $this->adminKey]);
    }

    protected function buatUser(string $role, string $kontak): User
    {
        Role::findOrCreate($role);

        return User::create([
            'nama'          => 'User ' . $role,
            'kontak'        => $kontak,
            'role'          => $role,
            'password_hash' => bcrypt('secret'),
        ])->assignRole($role);
    }

    protected function payloadKas(): array
    {
        return [
            'tanggal'    => '2026-08-31',
            'tipe'       => 'pemasukan',
            'kategori'   => 'pemasukan',
            'nominal'    => 50000,
            'keterangan' => 'Test FR-WA-01',
        ];
    }

    // ------------------------------------------------------------------
    // 1) BACA — harus terbuka tanpa kunci
    // ------------------------------------------------------------------

    public function test_baca_kas_terbuka_tanpa_kunci(): void
    {
        $this->getJson('/api/v1/masjid/summary')->assertStatus(200);
        $this->getJson('/api/v1/masjid/kas?period=monthly')->assertStatus(200);
        $this->getJson('/api/v1/hermes/kas')->assertStatus(200);
    }

    // ------------------------------------------------------------------
    // 2) TULIS — wajib kunci, tanpa kunci / kunci salah → 401
    // ------------------------------------------------------------------

    public function test_tulis_kas_tanpa_kunci_ditolak_401(): void
    {
        $this->postJson('/api/v1/hermes/kas', $this->payloadKas())->assertStatus(401);
        $this->postJson('/api/v1/masjid/kas', $this->payloadKas())->assertStatus(401);
        $this->postJson('/api/v1/hermes/kas/auto-entry', [
            'tanggal' => '2026-08-31', 'nominal' => 10000,
            'keterangan' => 'auto', 'sumber' => 'auto_infak_jumat',
        ])->assertStatus(401);
        $this->postJson('/api/v1/masjid/verify-payment', [
            'nominal' => 10000, 'status' => 'valid',
        ])->assertStatus(401);
        $this->deleteJson('/api/v1/hermes/kas/999')->assertStatus(401);
        $this->deleteJson('/api/v1/masjid/kas/999')->assertStatus(401);
    }

    public function test_tulis_kas_kunci_salah_ditolak_401(): void
    {
        $this->withHeaders(['X-Admin-Key' => 'salah-kunci'])
            ->postJson('/api/v1/hermes/kas', $this->payloadKas())
            ->assertStatus(401);
    }

    // ------------------------------------------------------------------
    // 3) TULIS — kunci valid → sukses
    // ------------------------------------------------------------------

    public function test_tulis_kas_kunci_valid_berhasil(): void
    {
        $this->buatUser('super_admin', '628111111111');

        $headers = [
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '628111111111',
        ];

        $this->withHeaders($headers)
            ->postJson('/api/v1/hermes/kas', $this->payloadKas())
            ->assertStatus(201);

        $this->assertDatabaseHas('kas_transaksi', [
            'keterangan' => 'Test FR-WA-01',
            'sumber'     => 'hermes_agent',
        ]);

        $this->withHeaders($headers)
            ->postJson('/api/v1/masjid/kas', $this->payloadKas())
            ->assertStatus(201);
    }

    public function test_auto_entry_kunci_valid_berhasil(): void
    {
        $this->buatUser('super_admin', '628111111111');

        $this->withHeaders([
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '628111111111',
        ])->postJson('/api/v1/hermes/kas/auto-entry', [
                'tanggal' => '2026-08-31', 'nominal' => 25000,
                'keterangan' => 'Auto infak Jumat', 'sumber' => 'auto_infak_jumat',
            ])
            ->assertStatus(201);

        $this->assertDatabaseHas('kas_transaksi', ['sumber' => 'auto_infak_jumat']);
    }

    public function test_delete_kas_kunci_valid_berhasil(): void
    {
        $this->buatUser('super_admin', '628111111111');

        $transaksi = KasTransaksi::create([
            'tanggal' => '2026-08-31', 'tipe' => 'pemasukan',
            'kategori' => 'pemasukan', 'nominal' => 50000,
            'keterangan' => 'Untuk dihapus', 'sumber' => 'manual',
            'created_by' => 1,
        ]);

        $this->withHeaders([
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '628111111111',
        ])->deleteJson('/api/v1/hermes/kas/' . $transaksi->id)
            ->assertStatus(200);

        $this->assertDatabaseMissing('kas_transaksi', ['id' => $transaksi->id]);
    }

    // ------------------------------------------------------------------
    // 4) Role caller — inti FR-WA-01
    // ------------------------------------------------------------------

    public function test_marbot_caller_ditolak_403_walaupun_kunci_valid(): void
    {
        $this->buatUser('marbot', '628220000001');

        $this->withHeaders([
            'X-Admin-Key'       => $this->adminKey,
            'X-Caller-Kontak'   => '628220000001',
        ])->postJson('/api/v1/hermes/kas', $this->payloadKas())
            ->assertStatus(403);

        // Kas tidak boleh bertambah
        $this->assertDatabaseCount('kas_transaksi', 0);
    }

    public function test_marbot_caller_ditolak_dengan_format_kontak_0822(): void
    {
        $this->buatUser('marbot', '628220000002');

        $this->withHeaders([
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '08220000002',
        ])->postJson('/api/v1/masjid/kas', $this->payloadKas())
            ->assertStatus(403);
    }

    public function test_super_admin_caller_diterima(): void
    {
        $this->buatUser('super_admin', '628111111111');

        $this->withHeaders([
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '628111111111',
        ])->postJson('/api/v1/hermes/kas', $this->payloadKas())
            ->assertStatus(201);
    }

    public function test_guest_caller_dengan_kunci_ditolak_403(): void
    {
        // Kontak tidak terdaftar di sistem → ditolak (admin mode fail-closed)
        $this->withHeaders([
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '628999999999',
        ])->postJson('/api/v1/hermes/kas', $this->payloadKas())
            ->assertStatus(403);
    }

    public function test_kunci_valid_tanpa_header_caller_ditolak_403(): void
    {
        // Bot lupa kirim X-Caller-Kontak → tetap ditolak (fail-closed)
        $this->withHeaders(['X-Admin-Key' => $this->adminKey])
            ->postJson('/api/v1/hermes/kas', $this->payloadKas())
            ->assertStatus(403);

        $this->assertDatabaseCount('kas_transaksi', 0);
    }

    public function test_auto_entry_wajib_caller_admin(): void
    {
        // auto-entry = operasi tulis kas → wajib caller super_admin (bukan key saja)
        $this->withHeaders(['X-Admin-Key' => $this->adminKey])
            ->postJson('/api/v1/hermes/kas/auto-entry', [
                'tanggal' => '2026-08-31', 'nominal' => 10000,
                'keterangan' => 'Auto sistem', 'sumber' => 'auto_infak_jumat',
            ])->assertStatus(403);

        // verify-payment = alur verifikasi struk jemaah (FR-ZKT-04) → cukup kunci.
        // Kontrak terpadu: wajib ada pengajuan pending (kode unik) & field jenis.
        \App\Models\TransaksiTransfer::create([
            'jenis_pembayaran' => 'zakat',
            'nominal' => 10000,
            'kode_unik' => '001',
            'rekening_tujuan' => 'SEABANK - 901110038690 (a.n. Masjid)',
            'status_verifikasi' => 'pending',
            'bukti_transfer_url' => null,
            'waktu_transaksi' => null,
            'nomor_referensi' => null,
        ]);

        $this->withHeaders(['X-Admin-Key' => $this->adminKey])
            ->postJson('/api/v1/masjid/verify-payment', [
                'jenis' => 'zakat', 'nominal' => 10001,
                'kode_unik' => '001', 'nomor_referensi' => 'REF-1',
                'status' => 'valid',
            ])->assertStatus(200);
    }

    public function test_marbot_tetap_bisa_baca_info_kas(): void
    {
        $this->buatUser('marbot', '628220000003');

        $this->withHeaders([
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '628220000003',
        ])->getJson('/api/v1/masjid/summary')->assertStatus(200);

        $this->withHeaders([
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '628220000003',
        ])->getJson('/api/v1/masjid/kas')->assertStatus(200);
    }

    // ------------------------------------------------------------------
    // 5) Helper cek peran user (FR-WA-01: bot verifikasi identitas)
    // ------------------------------------------------------------------
    //
    // SECURITY FIX (2026-10-17): endpoint ini dulu publik tanpa syarat apa
    // pun -- sekarang wajib X-Admin-Key ATAU X-Bridge-Secret (lihat
    // VerifyInternalOrBridgeAccess). Test lama ditambah header admin key
    // (jalur yang dipakai AI/MCP), ditambah test baru utk tolak tanpa
    // kredensial & terima lewat bridge secret.

    public function test_user_role_by_kontak(): void
    {
        $this->buatUser('marbot', '628220000004');

        $this->withHeaders(['X-Admin-Key' => $this->adminKey])
            ->getJson('/api/v1/masjid/user-role?kontak=628220000004')
            ->assertStatus(200)
            ->assertJsonPath('data.role', 'marbot')
            ->assertJsonPath('data.is_super_admin', false)
            ->assertJsonPath('data.terdaftar', true);
    }

    public function test_user_role_super_admin(): void
    {
        $this->buatUser('super_admin', '628111111112');

        $this->withHeaders(['X-Admin-Key' => $this->adminKey])
            ->getJson('/api/v1/masjid/user-role?kontak=628111111112')
            ->assertStatus(200)
            ->assertJsonPath('data.role', 'super_admin')
            ->assertJsonPath('data.is_super_admin', true);
    }

    public function test_user_role_tidak_terdaftar(): void
    {
        $this->withHeaders(['X-Admin-Key' => $this->adminKey])
            ->getJson('/api/v1/masjid/user-role?kontak=628777777777')
            ->assertStatus(200)
            ->assertJsonPath('data.terdaftar', false)
            ->assertJsonPath('data.is_super_admin', false);
    }

    public function test_user_role_tanpa_kredensial_ditolak(): void
    {
        $this->buatUser('super_admin', '628111111113');

        $this->getJson('/api/v1/masjid/user-role?kontak=628111111113')
            ->assertStatus(401);
    }

    public function test_user_role_kredensial_salah_ditolak(): void
    {
        $this->buatUser('super_admin', '628111111114');

        $this->withHeaders(['X-Admin-Key' => 'kunci-ngarang'])
            ->getJson('/api/v1/masjid/user-role?kontak=628111111114')
            ->assertStatus(401);

        $this->withHeaders(['X-Bridge-Secret' => 'rahasia-ngarang'])
            ->getJson('/api/v1/masjid/user-role?kontak=628111111114')
            ->assertStatus(401);
    }

    public function test_user_role_via_bridge_secret(): void
    {
        config(['services.wa_bridge_secret' => 'test-bridge-secret-456']);
        $this->buatUser('marbot', '628111111115');

        $this->withHeaders(['X-Bridge-Secret' => 'test-bridge-secret-456'])
            ->getJson('/api/v1/masjid/user-role?kontak=628111111115')
            ->assertStatus(200)
            ->assertJsonPath('data.role', 'marbot');
    }

    /**
     * Jalur pencarian via `nama` SENGAJA DIHAPUS (audit keamanan, lihat
     * komentar di MasjidApiController::userRole) -- dulu siapa pun bisa
     * query `?nama=a` tanpa kunci/header apa pun dan dapat data lengkap
     * (termasuk nomor HP) siapa saja yang namanya cocok, termasuk super
     * admin. Sekarang HANYA `kontak` yang diterima; `nama` tanpa `kontak`
     * harus ditolak 422.
     */
    public function test_user_role_lewat_nama_saja_ditolak(): void
    {
        $this->buatUser('marbot', '628220000005');

        $this->withHeaders(['X-Admin-Key' => $this->adminKey])
            ->getJson('/api/v1/masjid/user-role?nama=Firman')
            ->assertStatus(422);

        $this->withHeaders(['X-Admin-Key' => $this->adminKey])
            ->getJson('/api/v1/masjid/user-role?nama=User%20marbot')
            ->assertStatus(422);
    }
}
