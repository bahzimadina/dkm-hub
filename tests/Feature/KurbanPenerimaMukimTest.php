<?php

namespace Tests\Feature;

use App\Models\DistribusiDaging;
use App\Models\Jemaah;
use App\Models\Kurban;
use App\Models\KurbanKupon;
use App\Models\Mustahik;
use App\Models\User;
use App\Services\KurbanDistribusiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Penerima kurban dari JAMA'AH MUKIM (2026-09-22).
 *
 * Memastikan warga mukim (tabel `jemaah`) bisa menerima kupon & jatah daging
 * kurban — sebelumnya hanya mustahik — serta penukaran kuponnya tidak lagi
 * gagal karena `distribusi_daging.berat_daging_gram` NOT NULL.
 */
class KurbanPenerimaMukimTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected KurbanDistribusiService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'nama'          => 'Admin Kurban',
            'kontak'        => '6281122334455',
            'role'          => 'super_admin',
            'password_hash' => bcrypt('password'),
            'status'        => 'aktif',
            'api_key'       => 'dkm_mukim_test_key_123',
        ]);

        // F1 (2026-09-29): jalur kupon kurban kini ber-gerbang `kas.write.admin`
        // yang memeriksa role Spatie super_admin pada nomor pengirim.
        Role::findOrCreate('super_admin');
        $this->user->assignRole('super_admin');

        $this->service = app(KurbanDistribusiService::class);
    }

    /** F1 (2026-09-29): jalur kupon kurban ber-gerbang `kas.write.admin`. */
    protected function headersAdmin(): array
    {
        return [
            'X-Admin-Key'     => (string) config('services.kas_admin_key'),
            'X-Caller-Kontak' => $this->user->kontak,
        ];
    }

    protected function buatKurban(float $beratKg = 50): Kurban
    {
        return Kurban::create([
            'tracking_code' => 'KRB-' . date('Y') . '-' . strtoupper(Str::random(6)),
            'jenis_hewan'   => 'sapi',
            'tipe_paket'    => 'patungan',
            'nominal'       => 3500000,
            'atas_nama'     => 'Keluarga Mukim',
            'opsi_daging'   => 'sepertiga',
            'status'        => 'tiba',
            'berat_bersih'  => $beratKg,
            'created_by'    => $this->user->id,
        ]);
    }

    protected function buatMukim(string $nama, int $tanggungan = 2, string $statusMukim = 'mukim'): Jemaah
    {
        return Jemaah::create([
            'nama'         => $nama,
            'status_mukim' => $statusMukim,
            'tanggungan'   => $tanggungan,
            'kontak'       => '6281200000' . rand(10, 99),
            'alamat'       => 'Jl. Mukim No. 1',
            'sumber'       => 'uji',
        ]);
    }

    protected function buatMustahik(string $nama, int $tanggungan = 3): Mustahik
    {
        return Mustahik::create([
            'nama'       => $nama,
            'kategori'   => 'fakir',
            'kontak'     => '6281300000' . rand(10, 99),
            'tanggungan' => $tanggungan,
            'alamat'     => 'Jl. Mustahik No. 2',
            'status'     => 'terverifikasi',
            'created_by' => $this->user->id,
        ]);
    }

    public function test_kupon_bisa_diterbitkan_untuk_jemaah_mukim(): void
    {
        $kurban = $this->buatKurban(50);
        $mukim = $this->buatMukim('H. Mukim Satu', 4);

        $hasil = $this->service->distributeCoupons([
            'kurban_id'       => $kurban->id,
            'sumber_penerima' => 'jemaah',
            'jemaah_ids'      => [$mukim->id],
        ]);

        $this->assertSame('success', $hasil['status']);
        $this->assertSame(1, $hasil['total_penerima']);
        $this->assertSame(1, $hasil['total_jemaah']);
        $this->assertSame(0, $hasil['total_mustahik']);
        $this->assertSame(50000, $hasil['jatah_per_penerima_gram']);

        $kupon = KurbanKupon::first();
        $this->assertNotNull($kupon);
        $this->assertSame($mukim->id, $kupon->jemaah_id);
        $this->assertNull($kupon->mustahik_id);
        $this->assertStringStartsWith('KPN-JMH-', $kupon->code);
        $this->assertSame('aktif', $kupon->status);
    }

    public function test_penerima_semua_mencakup_mustahik_dan_mukim(): void
    {
        $kurban = $this->buatKurban(70);
        $this->buatMustahik('Bapak Mustahik', 3);
        $this->buatMukim('Bapak Mukim', 2);
        $this->buatMukim('Ibu Non Mukim', 2, 'non_mukim'); // TIDAK ikut (bukan mukim)

        $hasil = $this->service->distributeCoupons([
            'kurban_id'       => $kurban->id,
            'sumber_penerima' => 'semua',
        ]);

        $this->assertSame('success', $hasil['status']);
        $this->assertSame(2, $hasil['total_penerima']);
        $this->assertSame(1, $hasil['total_mustahik']);
        $this->assertSame(1, $hasil['total_jemaah']);
        // 70 kg -> 70000 gram / 2 penerima
        $this->assertSame(35000, $hasil['jatah_per_penerima_gram']);
        $this->assertSame(2, KurbanKupon::count());
    }

    public function test_penukaran_kupon_jemaah_mencatat_distribusi_dan_status(): void
    {
        $kurban = $this->buatKurban(20);
        $mukim = $this->buatMukim('Ibu Mukim Penerima', 3);

        $this->service->distributeCoupons([
            'kurban_id'       => $kurban->id,
            'sumber_penerima' => 'jemaah',
            'jemaah_ids'      => [$mukim->id],
        ]);

        $kupon = KurbanKupon::first();

        $validasi = $this->service->validateCoupon($kupon->code);
        $this->assertTrue($validasi['valid']);
        $this->assertSame('jemaah', $validasi['penerima']['tipe']);
        $this->assertSame('Ibu Mukim Penerima', $validasi['penerima']['nama']);

        $hasil = $this->service->redeemCoupon($kupon->code);
        $this->assertTrue($hasil['valid']);
        $this->assertSame('digunakan', $kupon->fresh()->status);

        $distribusi = DistribusiDaging::first();
        $this->assertNotNull($distribusi);
        $this->assertSame($mukim->id, $distribusi->jemaah_id);
        $this->assertNull($distribusi->mustahik_id);
        $this->assertEquals(20000, (float) $distribusi->berat_daging_gram);

        $this->assertSame('sudah_terima', $mukim->fresh()->status_penerimaan_kupon);
    }

    public function test_penukaran_kupon_tanpa_berat_tidak_gagal(): void
    {
        // Regresi: dulu kolom berat_daging_gram NOT NULL tanpa default sehingga
        // penukaran kupon berujung "SQLSTATE[23000] Column 'berat_daging_gram' cannot be null".
        $kurban = $this->buatKurban(15);
        $mukim = $this->buatMukim('Mukim Tanpa Berat', 1);

        $kupon = KurbanKupon::create([
            'kurban_id'   => $kurban->id,
            'jemaah_id'   => $mukim->id,
            'code'        => 'KPN-JMH-' . date('Y') . '-9999-TESAAA',
            'status'      => 'aktif',
            'expired_at'  => now()->addDays(3),
        ]);

        $this->assertNull($kupon->fresh()->berat_daging_gram);

        $hasil = $this->service->redeemCoupon($kupon->code);

        $this->assertTrue($hasil['valid'], $hasil['message'] ?? 'penukaran gagal');
        $distribusi = DistribusiDaging::first();
        $this->assertNotNull($distribusi);
        $this->assertEquals(0, (float) $distribusi->berat_daging_gram);
    }

    public function test_distribusi_ditolak_bila_berat_bersih_kosong(): void
    {
        $kurban = $this->buatKurban(0);
        $mukim = $this->buatMukim('Mukim Berat Kosong', 2);

        $hasil = $this->service->distributeCoupons([
            'kurban_id'       => $kurban->id,
            'sumber_penerima' => 'jemaah',
            'jemaah_ids'      => [$mukim->id],
        ]);

        $this->assertSame('warning', $hasil['status']);
        $this->assertStringContainsString('Berat bersih', $hasil['message']);
        $this->assertSame(0, KurbanKupon::count());
    }

    public function test_api_distribute_coupons_menerima_jemaah_ids(): void
    {
        $kurban = $this->buatKurban(30);
        $mukim = $this->buatMukim('Mukim Via API', 2);

        $response = $this->withHeaders($this->headersAdmin())->postJson('/api/v1/masjid/kurban/distribute-coupons', [
            'kurban_id'       => $kurban->id,
            'sumber_penerima' => 'jemaah',
            'jemaah_ids'      => [$mukim->id],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.total_jemaah', 1);

        $this->assertDatabaseHas('kurban_kupon', [
            'jemaah_id'  => $mukim->id,
            'mustahik_id' => null,
        ]);
    }

    public function test_rekap_kurban_menghitung_mukim_sebagai_penerima(): void
    {
        $this->buatKurban(40);
        $this->buatMustahik('Mustahik Rekap', 2);
        $this->buatMukim('Mukim Rekap A', 3);
        $this->buatMukim('Mukim Rekap B', 4);

        $ringkasan = $this->service->getKurbanSummary();

        $this->assertSame(1, $ringkasan['mustahik']['total_kk']);
        $this->assertSame(2, $ringkasan['jemaah_mukim']['total_kk']);
        $this->assertSame(3, $ringkasan['penerima']['total_kk']);
        $this->assertStringContainsString('Jamaah Mukim', $ringkasan['wa_reply']);
    }
}
