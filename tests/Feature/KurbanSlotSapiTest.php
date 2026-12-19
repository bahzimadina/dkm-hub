<?php

namespace Tests\Feature;

use App\Models\Kurban;
use App\Models\KurbanSapiSlot;
use App\Models\User;
use App\Services\KurbanSlotService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * FR-KRB-12 (multi-slot sapi + usulan penempatan) + skenario darurat
 * sapi gantung — integrasi selektif dari branch rekan, diadaptasi ke
 * model/route/RBAC kita.
 *
 * Tes POSITIF: kuota dari Settings, alokasi multi-slot, best-fit, subsidi,
 * konversi ke kambing, reshuffle split, API baca publik.
 * Tes NEGATIF: slot melebihi sisa/kuota, sapi penuh, subsidi saat penuh,
 * konversi melebihi kepemilikan, RBAC (guest & marbot) pada mutasi.
 */
class KurbanSlotSapiTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $marbot;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('super_admin');
        Role::findOrCreate('marbot');

        $this->superAdmin = User::create([
            'nama' => 'Super Admin Slot Test',
            'kontak' => '628110000001',
            'role' => 'super_admin',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
        ]);
        $this->superAdmin->assignRole('super_admin');

        $this->marbot = User::create([
            'nama' => 'Marbot Slot Test',
            'kontak' => '628110000002',
            'role' => 'marbot',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
        ]);
        $this->marbot->assignRole('marbot');
    }

    protected function service(): KurbanSlotService
    {
        return app(KurbanSlotService::class);
    }

    // ------------------------------------------------------------------
    // POSITIF
    // ------------------------------------------------------------------

    public function test_kuota_slot_dibaca_dari_settings_bukan_hardcode(): void
    {
        $this->assertSame(7, KurbanSapiSlot::kuota(), 'default kuota = 7');

        app(SettingsService::class)->set('kurban.alokasi.sapi', 5, 'kurban');

        $this->assertSame(5, KurbanSapiSlot::kuota(), 'kuota mengikuti setting admin (FR-KRB-08)');
    }

    public function test_alokasi_slot_penuh_dan_multi_slot_shohibul(): void
    {
        $service = $this->service();

        $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Ahmad', 'jumlah_slot' => 3]);
        $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Ahmad', 'jumlah_slot' => 2]);
        $kedua = $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Budi', 'jumlah_slot' => 2]);

        $this->assertSame(7, KurbanSapiSlot::terisi('SAPI-2026-01'));
        $this->assertSame(0, KurbanSapiSlot::sisa('SAPI-2026-01'));
        $this->assertTrue(KurbanSapiSlot::penuh('SAPI-2026-01'));
        $this->assertSame(6, $kedua->nomor_slot, 'nomor_slot lanjut dari slot terpakai (5 slot sudah terisi)');

        // 1 shohibul punya 2 baris slot (3 + 2) tanpa duplikasi pendaftaran
        $this->assertSame(2, KurbanSapiSlot::where('nama_shohibul', 'Ahmad')->count());
    }

    public function test_usulan_penempatan_best_fit_dan_sapi_baru(): void
    {
        $service = $this->service();

        $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'A', 'jumlah_slot' => 5]); // sisa 2
        $service->alokasikan(['kelompok' => 'SAPI-2026-02', 'nama_shohibul' => 'B', 'jumlah_slot' => 3]); // sisa 4

        // best-fit: sisa paling kecil yang masih cukup
        $usulan = $service->usulanPenempatan(2);
        $this->assertSame('sapi_ada', $usulan['jenis']);
        $this->assertSame('SAPI-2026-01', $usulan['kelompok']);
        $this->assertSame(0, $usulan['sisa_sesudah']);

        // 3 slot: hanya SAPI-2026-02 yang cukup
        $usulan = $service->usulanPenempatan(3);
        $this->assertSame('SAPI-2026-02', $usulan['kelompok']);

        // 5 slot: tidak ada yang cukup → usul ekor baru
        $usulan = $service->usulanPenempatan(5);
        $this->assertSame('sapi_baru', $usulan['jenis']);
        $this->assertStringStartsWith('SAPI-', $usulan['kelompok']);
    }

    public function test_subsidi_menutup_sisa_slot_sampai_penuh(): void
    {
        $service = $this->service();
        $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Ahmad', 'jumlah_slot' => 3]);

        $subsidi = $service->subsidi('SAPI-2026-01', 'Donatur DKM');

        $this->assertSame(KurbanSapiSlot::STATUS_SUBSIDI, $subsidi->status);
        $this->assertSame(4, $subsidi->jumlah_slot);
        $this->assertSame('diserahkan', $subsidi->opsi_daging);
        $this->assertTrue(KurbanSapiSlot::penuh('SAPI-2026-01'));
    }

    public function test_konversi_slot_sapi_menjadi_kambing(): void
    {
        $service = $this->service();
        $slot = $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Hasan', 'jumlah_slot' => 4]);

        $hasil = $service->konversiKeKambing('SAPI-2026-01', 2, $slot->id, 'premium', 'lunas');

        $this->assertCount(2, $hasil['kambing']);
        $this->assertSame(2, Kurban::where('jenis_hewan', 'kambing')->where('atas_nama', 'Hasan')->count());
        $this->assertSame('lunas', $hasil['kambing'][0]->status_pembayaran);
        $this->assertSame(2, $hasil['slot']->jumlah_slot, 'slot sapi berkurang setelah konversi');
        $this->assertSame(2, KurbanSapiSlot::terisi('SAPI-2026-01'));
    }

    public function test_reshuffle_memindahkan_sebagian_slot_ke_sapi_lain(): void
    {
        $service = $this->service();
        $slot = $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Umar', 'jumlah_slot' => 3]);

        $hasil = $service->reshuffle('SAPI-2026-01', 'SAPI-2026-02', 1, $slot->id);

        $this->assertSame(2, $hasil['asal']['terisi']);
        $this->assertSame(1, $hasil['tujuan']['terisi']);
        $this->assertSame('SAPI-2026-02', $hasil['slot']->kelompok);
        $this->assertSame(1, KurbanSapiSlot::where('nama_shohibul', 'Umar')->where('kelompok', 'SAPI-2026-02')->sum('jumlah_slot'));
    }

    public function test_api_slot_sapi_baca_publik_dan_usulan(): void
    {
        $this->service()->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Ahmad', 'jumlah_slot' => 5]);

        $this->getJson('/api/v1/masjid/kurban/slot-sapi')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.kuota_per_sapi', 7)
            ->assertJsonPath('data.daftar.0.kelompok', 'SAPI-2026-01');

        $this->getJson('/api/v1/masjid/kurban/slot-sapi/gantung')
            ->assertOk()
            ->assertJsonPath('data.total', 1);

        $this->getJson('/api/v1/masjid/kurban/slot-sapi/usulan?jumlah_slot=2')
            ->assertOk()
            ->assertJsonPath('data.kelompok', 'SAPI-2026-01');
    }

    public function test_marbot_boleh_melihat_halaman_slot_sapi(): void
    {
        $this->actingAs($this->marbot)
            ->get('/posko/kurban/slot-sapi')
            ->assertOk()
            ->assertSee('Slot Sapi Kurban');
    }

    // ------------------------------------------------------------------
    // NEGATIF
    // ------------------------------------------------------------------

    public function test_alokasi_melebihi_sisa_slot_ditolak(): void
    {
        $service = $this->service();
        $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Ahmad', 'jumlah_slot' => 6]);

        $this->actingAs($this->superAdmin)
            ->post('/posko/kurban/slot-sapi/alokasi', [
                'kelompok' => 'SAPI-2026-01',
                'nama_shohibul' => 'Budi',
                'jumlah_slot' => 2,
            ])
            ->assertSessionHasErrors('jumlah_slot');

        $this->assertSame(6, KurbanSapiSlot::terisi('SAPI-2026-01'), 'tidak ada slot tambahan tersimpan');
    }

    public function test_alokasi_melebihi_kuota_dan_sapi_penuh_ditolak(): void
    {
        $service = $this->service();

        try {
            $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Ahmad', 'jumlah_slot' => 8]);
            $this->fail('Seharusnya ValidationException untuk jumlah slot > kuota.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('jumlah_slot', $e->errors());
        }

        $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Ahmad', 'jumlah_slot' => 7]);

        try {
            $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Budi', 'jumlah_slot' => 1]);
            $this->fail('Seharusnya ValidationException saat sapi sudah penuh.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('jumlah_slot', $e->errors());
        }
    }

    public function test_subsidi_dan_konversi_saat_sapi_penuh_ditolak(): void
    {
        $service = $this->service();
        $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Ahmad', 'jumlah_slot' => 7]);

        try {
            $service->subsidi('SAPI-2026-01');
            $this->fail('Subsidi pada sapi penuh harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kelompok', $e->errors());
        }

        try {
            $service->reshuffle('SAPI-2026-01', 'SAPI-2026-01', 1);
            $this->fail('Reshuffle ke sapi yang sama harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kelompok_tujuan', $e->errors());
        }
    }

    public function test_konversi_melebihi_slot_milik_shohibul_ditolak(): void
    {
        $service = $this->service();
        $slot = $service->alokasikan(['kelompok' => 'SAPI-2026-01', 'nama_shohibul' => 'Hasan', 'jumlah_slot' => 1]);

        try {
            $service->konversiKeKambing('SAPI-2026-01', 2, $slot->id);
            $this->fail('Konversi melebihi kepemilikan slot harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('jumlah_slot', $e->errors());
        }

        $this->assertSame(0, Kurban::where('jenis_hewan', 'kambing')->count());
    }

    public function test_guest_dan_marbot_dilarang_mutasi_slot_sapi(): void
    {
        // Guest: halaman terkunci (role middleware).
        $this->get('/posko/kurban/slot-sapi')->assertForbidden();

        // Marbot: boleh lihat, TIDAK boleh menulis.
        $this->actingAs($this->marbot)
            ->post('/posko/kurban/slot-sapi/alokasi', [
                'kelompok' => 'SAPI-2026-01',
                'nama_shohibul' => 'Marbot Coba',
                'jumlah_slot' => 1,
            ])
            ->assertForbidden();

        $this->assertSame(0, KurbanSapiSlot::count());
    }

    public function test_api_usulan_menolak_jumlah_slot_di_luar_batas(): void
    {
        $this->getJson('/api/v1/masjid/kurban/slot-sapi/usulan?jumlah_slot=99')
            ->assertStatus(422)
            ->assertJsonPath('status', 'error');

        $this->getJson('/api/v1/masjid/kurban/slot-sapi/usulan')
            ->assertStatus(422);
    }
}
