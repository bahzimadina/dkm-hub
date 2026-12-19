<?php

namespace Tests\Feature;

use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Pengaman hapus dompet (2026-09-22).
 *
 * Kasus nyata: dompet rekening RESMI (SEABANK) terhapus dari panel sehingga
 * halaman zakat bisa menunjuk rekening lain. Sekarang penghapusan dijaga:
 *  - dompet yang masih punya transaksi tidak boleh dihapus (riwayat harus utuh)
 *  - dompet rekening resmi (Pengaturan Sistem) tidak boleh dihapus
 *  - dompet kas tunai tidak boleh dihapus (dipakai marbot & rekap infak)
 */
class PengamanDompetTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        Role::findOrCreate('super_admin');

        return User::create([
            'nama'          => 'Admin Dompet',
            'kontak'        => '628999000444',
            'role'          => 'super_admin',
            'password_hash' => bcrypt('secret'),
        ])->assignRole('super_admin');
    }

    public function test_dompet_yang_masih_punya_transaksi_tidak_bisa_dihapus(): void
    {
        $admin = $this->admin();
        $dompet = KasDompet::create(['nama_dompet' => 'Kas Tunai', 'tipe_akun' => 'tunai']);
        KasTransaksi::create([
            'tanggal'    => '2026-09-01',
            'tipe'       => 'pemasukan',
            'kategori'   => 'pemasukan',
            'nominal'    => 50000,
            'keterangan' => 'Uji',
            'dompet_id'  => $dompet->id,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.kas.dompet.destroy', $dompet->id))
            ->assertSessionHasErrors('dompet');

        $this->assertDatabaseHas('kas_dompet', ['id' => $dompet->id]);
    }

    public function test_rekening_resmi_dari_pengaturan_tidak_bisa_dihapus(): void
    {
        $admin = $this->admin();
        $dompet = KasDompet::create([
            'nama_dompet'    => 'SEABANK',
            'tipe_akun'      => 'rekening',
            'nomor_rekening' => '901110038690',
            'is_active'      => true,
        ]);
        Setting::set('masjid.rekening_no', '901110038690', 'profil', 1);
        \Illuminate\Support\Facades\Cache::flush();

        $this->actingAs($admin)
            ->delete(route('admin.kas.dompet.destroy', $dompet->id))
            ->assertSessionHasErrors('dompet');

        $this->assertDatabaseHas('kas_dompet', ['id' => $dompet->id]);
    }

    public function test_dompet_kas_tunai_tidak_bisa_dihapus(): void
    {
        $admin = $this->admin();
        $dompet = KasDompet::create(['nama_dompet' => 'Kas Utama (Tunai)', 'tipe_akun' => 'tunai']);

        $this->actingAs($admin)
            ->delete(route('admin.kas.dompet.destroy', $dompet->id))
            ->assertSessionHasErrors('dompet');

        $this->assertDatabaseHas('kas_dompet', ['id' => $dompet->id]);
    }

    public function test_dompet_kosong_yang_bukan_rekening_resmi_tetap_bisa_dihapus(): void
    {
        $admin = $this->admin();
        $dompet = KasDompet::create(['nama_dompet' => 'Dompet Uji Kosong', 'tipe_akun' => 'rekening']);

        $this->actingAs($admin)
            ->delete(route('admin.kas.dompet.destroy', $dompet->id))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kas_dompet', ['id' => $dompet->id]);
    }
}
