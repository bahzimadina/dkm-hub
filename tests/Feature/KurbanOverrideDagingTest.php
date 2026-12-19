<?php

namespace Tests\Feature;

use App\Models\Jemaah;
use App\Models\Kurban;
use App\Models\KurbanKupon;
use App\Models\Mustahik;
use App\Models\Setting;
use App\Models\User;
use App\Services\KurbanDistribusiService;
use App\Services\KurbanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Override pembagian daging & jatah per jiwa PER EKOR KURBAN (2026-09-23).
 *
 * Sebelumnya: parameter pembagian daging hanya global (Pengaturan Sistem) dan
 * `berat_bersih` tidak punya input di UI → 16/17 kurban beratnya kosong.
 */
class KurbanOverrideDagingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Route /admin/* dijaga `role:super_admin` (Spatie) — user harus punya role-nya.
        Role::findOrCreate('super_admin');

        $this->user = User::create([
            'nama'          => 'Admin Kurban Override',
            'kontak'        => '6281122334400',
            'role'          => 'super_admin',
            'password_hash' => bcrypt('password'),
            'status'        => 'aktif',
            'api_key'       => 'dkm_override_test_key',
        ]);
        $this->user->assignRole('super_admin');
    }

    protected function buatKurban(array $atribut = []): Kurban
    {
        return Kurban::create(array_merge([
            'tracking_code' => 'KRB-' . date('Y') . '-' . strtoupper(Str::random(6)),
            'jenis_hewan'   => 'sapi',
            'tipe_paket'    => 'patungan',
            'nominal'       => 3500000,
            'atas_nama'     => 'Pekurban Override',
            'opsi_daging'   => 'sepertiga',
            'status'        => 'pendaftaran',
            'berat_bersih'  => 100,
            'created_by'    => $this->user->id,
        ], $atribut));
    }

    public function test_update_status_menyimpan_berat_bersih_dan_override(): void
    {
        $kurban = $this->buatKurban(['berat_bersih' => null, 'opsi_daging' => 'paha']);

        $response = $this->actingAs($this->user)->put(route('admin.kurban.updateStatus', $kurban->id), [
            'status'              => 'penyembelihan',
            'opsi_daging'         => 'paha',
            'organ_detail'        => 'Tanpa jerohan',
            'berat_bersih'        => 112.5,
            'hak_persen'          => 40,
            'hak_paha_cap_kg'     => 2.5,
            'jatah_per_jiwa_gram' => 700,
        ]);

        $response->assertRedirect();

        $kurban->refresh();
        $this->assertEquals(112.5, (float) $kurban->berat_bersih);
        $this->assertEquals(40, (float) $kurban->hak_persen);
        $this->assertEquals(2.5, (float) $kurban->hak_paha_cap_kg);
        $this->assertSame(700, (int) $kurban->jatah_per_jiwa_gram);
    }

    public function test_override_bisa_dikosongkan_untuk_kembali_ke_setting_global(): void
    {
        $kurban = $this->buatKurban(['hak_persen' => 40, 'jatah_per_jiwa_gram' => 700]);

        $this->actingAs($this->user)->put(route('admin.kurban.updateStatus', $kurban->id), [
            'status'              => 'pendaftaran',
            'hak_persen'          => '',
            'jatah_per_jiwa_gram' => '',
        ])->assertRedirect();

        $kurban->refresh();
        $this->assertNull($kurban->hak_persen);
        $this->assertNull($kurban->jatah_per_jiwa_gram);
    }

    public function test_hak_persen_per_kurban_menimpa_setting_global(): void
    {
        Setting::set('kurban.estimasi.sapi_patungan', 20, 'kurban');
        Setting::set('kurban.hak.sepertiga_persen', 10, 'kurban'); // global 10% = 2 kg

        // Kurban A pakai setelan global: 20 × 10% = 2 kg
        $this->buatKurban(['opsi_daging' => 'sepertiga']);

        // Kurban B override 50%: 20 × 50% = 10 kg
        $this->buatKurban(['opsi_daging' => 'sepertiga', 'hak_persen' => 50]);

        $hasil = app(KurbanService::class)->hitungKalkulasiDaging();

        $this->assertEquals(12, (float) $hasil['total_hak_pekurban_kg']);
    }

    public function test_cap_paha_per_kurban_menimpa_setting_global(): void
    {
        Setting::set('kurban.estimasi.sapi_patungan', 20, 'kurban');
        Setting::set('kurban.hak.paha_cap_kg', 3, 'kurban');

        $this->buatKurban(['opsi_daging' => 'paha']);                              // min(3, 20) = 3
        $this->buatKurban(['opsi_daging' => 'paha', 'hak_paha_cap_kg' => 7.5]);   // min(7.5, 20) = 7.5

        $hasil = app(KurbanService::class)->hitungKalkulasiDaging();

        $this->assertEquals(10.5, (float) $hasil['total_hak_pekurban_kg']);
    }

    public function test_jemaah_mukim_masuk_perhitungan_jiwa_kalkulator(): void
    {
        Setting::set('kurban.estimasi.sapi_patungan', 20, 'kurban');
        $this->buatKurban(['opsi_daging' => 'diserahkan']); // seluruh daging untuk penerima

        Mustahik::create([
            'nama' => 'Mustahik Jiwa', 'kategori' => 'fakir', 'kontak' => '628111222333',
            'tanggungan' => 4, 'alamat' => 'Jl Uji', 'status' => 'terverifikasi',
            'created_by' => $this->user->id,
        ]);

        Jemaah::create(['nama' => 'Mukim A', 'status_mukim' => 'mukim', 'tanggungan' => 3, 'sumber' => 'uji']);
        Jemaah::create(['nama' => 'Mukim B', 'status_mukim' => 'mukim', 'tanggungan' => null, 'sumber' => 'uji']); // null → 1 jiwa
        Jemaah::create(['nama' => 'Bukan Mukim', 'status_mukim' => 'non_mukim', 'tanggungan' => 9, 'sumber' => 'uji']);

        $hasil = app(KurbanService::class)->hitungKalkulasiDaging();

        $this->assertSame(4, $hasil['total_mustahik_jiwa']);
        $this->assertSame(4, $hasil['total_jemaah_jiwa']);   // 3 + 1 (null dihitung 1)
        $this->assertSame(8, $hasil['total_penerima_jiwa']);
        $this->assertSame(2, $hasil['total_jemaah_kk']);

        // 20 kg karkas / 8 jiwa penerima = 2.500 gram per jiwa
        $this->assertSame(2500.0, (float) $hasil['jatah_per_poin_gram']);
    }

    public function test_jatah_per_jiwa_override_dipakai_saat_distribusi_kupon(): void
    {
        // berat_bersih 50 kg, tapi admin set jatah 5.000 gram/jiwa → kupon = 5.000 × tanggungan
        $kurban = $this->buatKurban(['berat_bersih' => 50, 'jatah_per_jiwa_gram' => 5000]);

        $mukim = Jemaah::create([
            'nama' => 'Mukim Tanggungan 3', 'status_mukim' => 'mukim',
            'tanggungan' => 3, 'sumber' => 'uji',
        ]);

        $hasil = app(KurbanDistribusiService::class)->distributeCoupons([
            'kurban_id'       => $kurban->id,
            'sumber_penerima' => 'jemaah',
            'jemaah_ids'      => [$mukim->id],
        ]);

        $this->assertSame('success', $hasil['status'], $hasil['message'] ?? '');
        $this->assertSame('per_jiwa', $hasil['mode_jatah']);
        $this->assertSame(5000, $hasil['jatah_per_jiwa_gram']);

        $kupon = KurbanKupon::first();
        $this->assertEquals(15000, (float) $kupon->berat_daging_gram); // 5.000 × 3 jiwa
    }

    public function test_tanpa_override_jatah_tetap_dibagi_rata(): void
    {
        $kurban = $this->buatKurban(['berat_bersih' => 50, 'jatah_per_jiwa_gram' => null]);

        $m1 = Jemaah::create(['nama' => 'Mukim Rata 1', 'status_mukim' => 'mukim', 'tanggungan' => 3, 'sumber' => 'uji']);
        $m2 = Jemaah::create(['nama' => 'Mukim Rata 2', 'status_mukim' => 'mukim', 'tanggungan' => 1, 'sumber' => 'uji']);

        $hasil = app(KurbanDistribusiService::class)->distributeCoupons([
            'kurban_id'       => $kurban->id,
            'sumber_penerima' => 'jemaah',
            'jemaah_ids'      => [$m1->id, $m2->id],
        ]);

        $this->assertSame('rata', $hasil['mode_jatah']);
        $this->assertSame(25000, $hasil['jatah_per_penerima_gram']); // 50 kg ÷ 2 penerima
        $this->assertEquals(25000, (float) KurbanKupon::first()->berat_daging_gram);
    }

    public function test_halaman_admin_kurban_menampilkan_input_pembagian_daging(): void
    {
        $this->buatKurban();

        $response = $this->actingAs($this->user)->get(route('admin.kurban.index'));

        $response->assertOk();
        // Input override baru harus tersedia di modal edit (sebelumnya berat_bersih tidak ada input di UI)
        $response->assertSee('name="berat_bersih"', false);
        $response->assertSee('name="hak_persen"', false);
        $response->assertSee('name="hak_paha_cap_kg"', false);
        $response->assertSee('name="jatah_per_jiwa_gram"', false);
    }

    public function test_kalkulator_menampilkan_jemaah_mukim_sebagai_penerima(): void
    {
        $this->buatKurban(['opsi_daging' => 'diserahkan']);
        Jemaah::create(['nama' => 'Mukim Kalkulator Uji', 'status_mukim' => 'mukim', 'tanggungan' => 2, 'sumber' => 'uji']);

        $response = $this->actingAs($this->user)->get(route('admin.kurban.kalkulator'));

        $response->assertOk();
        $response->assertSee('Mukim Kalkulator Uji');
        $response->assertSee('Jemaah Mukim');
    }
}
