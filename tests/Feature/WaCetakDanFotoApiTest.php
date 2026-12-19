<?php

namespace Tests\Feature;

use App\Models\KategoriMustahik;
use App\Models\Mustahik;
use App\Models\PetugasJumatan;
use App\Models\User;
use App\Services\FaqService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * FR-WA-04b / FR-JUM-04b (2026-09-18): dua keterbatasan bot yang ditutup.
 *
 *   1. UNGGAH FOTO PETUGAS dari chat (bot hanya meneruskan berkas).
 *   2. CETAK: kupon penerima (PDF) + info flyer Jumat siap cetak.
 *
 * Yang dikunci di sini:
 *   - tetap fail-closed: tanpa X-Admin-Key 401, caller marbot 403;
 *   - foto lama dibuang saat foto baru diunggah;
 *   - berkas kupon benar-benar PDF dan URL-nya tidak mudah ditebak;
 *   - info flyer publik & tanggal default = Jumat terdekat;
 *   - FAQ publik mengenali permintaan "flyer".
 */
class WaCetakDanFotoApiTest extends TestCase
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

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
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
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '628814507348',
        ];
    }

    protected function headersMarbot(): array
    {
        $this->marbotUser ??= $this->buatUser('marbot', '6281321312167');

        return [
            'X-Admin-Key'     => $this->adminKey,
            'X-Caller-Kontak' => '6281321312167',
        ];
    }

    protected function petugas(): PetugasJumatan
    {
        return PetugasJumatan::create([
            'nama'           => 'Uji Imam',
            'jabatan'        => 'imam',
            'kontak'         => '628000000000',
            'tanggal_jadwal' => '2026-09-18',
        ]);
    }

    protected function mustahik(?string $kode = 'MST-UJI01'): Mustahik
    {
        KategoriMustahik::firstOrCreate(['nama' => 'Fakir'], ['status' => 'aktif']);

        return Mustahik::create([
            'kode_kupon'           => $kode,
            'nama'                 => 'Uji Penerima',
            'kategori'             => 'Fakir',
            'kontak'               => '628000000000',
            'tanggungan'           => 2,
            'alamat'               => 'Jl. Uji',
            'status'               => 'terverifikasi',
            'status_penerimaan_kupon' => 'belum_terima',
            'created_by'           => 1,
        ]);
    }

    // ------------------------------------------------------------------
    // 1) GERBANG KEAMANAN (fail-closed)
    // ------------------------------------------------------------------

    public function test_tanpa_kunci_401_untuk_foto_dan_kupon(): void
    {
        $petugas = $this->petugas();
        $mustahik = $this->mustahik();

        $this->post("/api/v1/masjid/admin/petugas/{$petugas->id}/foto", [
            'foto' => UploadedFile::fake()->image('foto.jpg', 50, 50),
        ])->assertStatus(401);

        $this->getJson("/api/v1/masjid/admin/mustahik/{$mustahik->id}/kupon")
            ->assertStatus(401);
    }

    public function test_marbot_ditolak_403_untuk_foto_dan_kupon(): void
    {
        $petugas = $this->petugas();
        $mustahik = $this->mustahik();

        $this->withHeaders($this->headersMarbot())
            ->post("/api/v1/masjid/admin/petugas/{$petugas->id}/foto", [
                'foto' => UploadedFile::fake()->image('foto.jpg', 50, 50),
            ])
            ->assertStatus(403);

        $this->withHeaders($this->headersMarbot())
            ->getJson("/api/v1/masjid/admin/mustahik/{$mustahik->id}/kupon")
            ->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 2) FOTO PETUGAS
    // ------------------------------------------------------------------

    public function test_super_admin_bisa_unggah_foto_petugas(): void
    {
        Storage::fake('public');

        $petugas = $this->petugas();

        $response = $this->withHeaders($this->headersSuperAdmin())
            ->post("/api/v1/masjid/admin/petugas/{$petugas->id}/foto", [
                'foto' => UploadedFile::fake()->image('imam.jpg', 120, 120),
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.id', $petugas->id)
            ->assertJsonStructure(['foto_url', 'wa_reply']);

        $path = $petugas->fresh()->foto_url;

        $this->assertNotNull($path, 'foto_url harus terisi setelah unggah.');
        $this->assertStringStartsWith('petugas_jumatan/', $path);
        Storage::disk('public')->assertExists($path);
        $this->assertStringContainsString('storage/' . $path, $response->json('foto_url'));
    }

    public function test_unggah_foto_baru_menghapus_foto_lama(): void
    {
        Storage::fake('public');

        $petugas = $this->petugas();

        $this->withHeaders($this->headersSuperAdmin())
            ->post("/api/v1/masjid/admin/petugas/{$petugas->id}/foto", [
                'foto' => UploadedFile::fake()->image('lama.jpg', 80, 80),
            ])
            ->assertStatus(200);

        $lama = $petugas->fresh()->foto_url;

        $this->withHeaders($this->headersSuperAdmin())
            ->post("/api/v1/masjid/admin/petugas/{$petugas->id}/foto", [
                'foto' => UploadedFile::fake()->image('baru.jpg', 80, 80),
            ])
            ->assertStatus(200);

        $baru = $petugas->fresh()->foto_url;

        $this->assertNotSame($lama, $baru);
        Storage::disk('public')->assertMissing($lama);
        Storage::disk('public')->assertExists($baru);
    }

    public function test_foto_petugas_tidak_ditemukan_404(): void
    {
        $this->withHeaders($this->headersSuperAdmin())
            ->post('/api/v1/masjid/admin/petugas/999999/foto', [
                'foto' => UploadedFile::fake()->image('x.jpg', 40, 40),
            ])
            ->assertStatus(404);
    }

    public function test_foto_bukan_gambar_ditolak_422(): void
    {
        Storage::fake('public');

        $petugas = $this->petugas();

        $this->withHeaders($this->headersSuperAdmin())
            ->post("/api/v1/masjid/admin/petugas/{$petugas->id}/foto", [
                'foto' => UploadedFile::fake()->create('dokumen.pdf', 20, 'application/pdf'),
            ])
            ->assertStatus(422);

        $this->assertNull($petugas->fresh()->foto_url);
    }

    // ------------------------------------------------------------------
    // 3) CETAK KUPON
    // ------------------------------------------------------------------

    public function test_super_admin_bisa_cetak_kupon_pdf(): void
    {
        $mustahik = $this->mustahik('MST-CETAK01');

        $response = $this->withHeaders($this->headersSuperAdmin())
            ->getJson("/api/v1/masjid/admin/mustahik/{$mustahik->id}/kupon");

        // FIX 2026-10-15 (arsitektur final, lihat komentar di
        // HermesAdminApiController::mustahikKupon): kode kupon yang dicetak
        // SELALU dari KurbanKupon::code (format KPN-KRB-xxxx), bukan
        // Mustahik::kode_kupon (MST-xxx, cuma ID internal pendaftaran) --
        // kupon dibuat otomatis (getOrCreateKupon) kalau belum ada.
        $kupon = $mustahik->fresh()->getOrCreateKupon();

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.kode_kupon', $kupon->code)
            ->assertJsonStructure(['kupon_url', 'nama_berkas', 'wa_reply']);

        $this->assertStringStartsWith('KPN-KRB-', $kupon->code);

        $berkas = public_path('exports/kupon/' . $response->json('nama_berkas'));

        $this->assertFileExists($berkas);
        $this->assertSame('%PDF', substr((string) file_get_contents($berkas), 0, 4));
        $this->assertStringContainsString('/exports/kupon/', (string) $response->json('kupon_url'));
        // URL memuat token acak → tidak bisa ditebak dari kode kupon saja.
        $this->assertMatchesRegularExpression('/Kupon-' . preg_quote($kupon->code, '/') . '-[0-9a-f]{8}\.pdf$/', (string) $response->json('nama_berkas'));

        @unlink($berkas);
        @rmdir(public_path('exports/kupon'));
    }

    public function test_kupon_kedaluwarsa_ditolak_422(): void
    {
        // FIX 2026-10-15: kode_kupon mustahik kosong TIDAK LAGI relevan --
        // kupon riil (KurbanKupon) selalu auto-provision saat diminta.
        // Satu-satunya jalur 422 yang masih berlaku: kupon sudah kedaluwarsa.
        $mustahik = $this->mustahik('MST-UJI02');
        $kupon    = $mustahik->getOrCreateKupon();
        $kupon->update(['expired_at' => now()->subDay(), 'status' => 'aktif']);

        $this->withHeaders($this->headersSuperAdmin())
            ->getJson("/api/v1/masjid/admin/mustahik/{$mustahik->id}/kupon")
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');
    }

    public function test_kupon_mustahik_tidak_ditemukan_404(): void
    {
        $this->withHeaders($this->headersSuperAdmin())
            ->getJson('/api/v1/masjid/admin/mustahik/999999/kupon')
            ->assertStatus(404);
    }

    // ------------------------------------------------------------------
    // 4) FLYER JUMAT (publik)
    // ------------------------------------------------------------------

    public function test_info_flyer_publik_default_jumat_terdekat(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-16 09:00:00')); // Rabu

        PetugasJumatan::create([
            'nama' => 'Khatib Uji', 'jabatan' => 'khatib', 'tanggal_jadwal' => '2026-09-18',
        ]);

        $response = $this->getJson('/api/v1/masjid/jumatan/flyer'); // tanpa kunci = publik

        $response->assertStatus(200)
            ->assertJsonPath('tanggal', '2026-09-18')
            ->assertJsonPath('jumlah_petugas', 1)
            ->assertJsonStructure(['flyer_url', 'wa_reply']);

        $this->assertStringContainsString('/ui/jumatan/2026-09-18/flyer', (string) $response->json('flyer_url'));
        $this->assertStringContainsString('Khatib Uji', (string) $response->json('wa_reply'));
    }

    public function test_info_flyer_hari_jumat_memakai_hari_ini(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-18 09:00:00')); // Jumat

        $this->getJson('/api/v1/masjid/jumatan/flyer')
            ->assertStatus(200)
            ->assertJsonPath('tanggal', '2026-09-18');
    }

    public function test_info_flyer_tanggal_salah_format_422(): void
    {
        $this->getJson('/api/v1/masjid/jumatan/flyer?tanggal=18-09-2026')
            ->assertStatus(422);
    }

    // ------------------------------------------------------------------
    // 5) FAQ PUBLIK: permintaan flyer
    // ------------------------------------------------------------------

    public function test_faq_mengenali_permintaan_flyer(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-09-16 09:00:00'));

        PetugasJumatan::create([
            'nama' => 'Khatib Uji', 'jabatan' => 'khatib', 'tanggal_jadwal' => '2026-09-18',
        ]);

        $faq = app(FaqService::class);

        $this->assertSame('flyer_jumat', $faq->intent('minta flyer jumat dong'));

        $hasil = $faq->answer('minta flyer jumat dong');

        $this->assertSame('flyer_jumat', $hasil['intent']);
        $this->assertStringContainsString('/ui/jumatan/2026-09-18/flyer', $hasil['reply']);
    }
}
