<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Jemaah;
use App\Models\KasAkun;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Fitur baru 2026-09-21:
 *  1. Manajemen Pengguna → halaman khusus JAMAHAH MUKIM (FR-PGN-xx)
 *  2. Menu Dompet → input Nomor Identitas Bank (nomor rekening)
 *  3. Pengaturan Sistem → dropdown bank + integrasi rekening
 *  4. Agenda → laporan keuangan & dokumentasi per event
 */
class AdminFiturBaruTest extends TestCase
{
    use RefreshDatabase;

    protected function buatUser(string $role, string $kontak = '628111111111'): User
    {
        Role::findOrCreate($role);

        return User::create([
            'nama'          => 'User ' . $role,
            'kontak'        => $kontak,
            'role'          => $role,
            'password_hash' => bcrypt('secret'),
        ])->assignRole($role);
    }

    /* ==================== JAMAHAH MUKIM ==================== */

    public function test_super_admin_bisa_melihat_halaman_jamaah_mukim(): void
    {
        $admin = $this->buatUser('super_admin');
        Jemaah::create(['nama' => 'Ahmad Mukim', 'status_mukim' => 'mukim', 'kontak' => '6281200000001']);
        Jemaah::create(['nama' => 'Budi Non', 'status_mukim' => 'non_mukim']);

        $response = $this->actingAs($admin)->get(route('admin.mukim.index'));

        $response->assertStatus(200);
        $response->assertSee('Ahmad Mukim');
        $response->assertSee('Jamaah Mukim');
    }

    public function test_marbot_tidak_boleh_akses_jamaah_mukim(): void
    {
        $marbot = $this->buatUser('marbot', '6281200000002');

        $this->actingAs($marbot)->get(route('admin.mukim.index'))->assertForbidden();
    }

    public function test_super_admin_bisa_menambah_jemaah_dan_kontak_dinormalkan(): void
    {
        $admin = $this->buatUser('super_admin');

        $response = $this->actingAs($admin)->post(route('admin.mukim.store'), [
            'nama'          => 'Siti Aminah',
            'status_mukim'  => 'mukim',
            'jenis_kelamin' => 'P',
            'tanggungan'    => 3,
            'kontak'        => '0812-3456-7890',
            'alamat'        => 'Blok C No. 5',
        ]);

        $response->assertRedirect(route('admin.mukim.index'));
        $this->assertDatabaseHas('jemaah', [
            'nama'         => 'Siti Aminah',
            'kontak'       => '6281234567890',   // 0 → 62, tanda hubung dibuang
            'status_mukim' => 'mukim',
            'tanggungan'   => 3,
        ]);
    }

    public function test_kontak_jemaah_duplikat_ditolak(): void
    {
        $admin = $this->buatUser('super_admin');
        Jemaah::create(['nama' => 'Orang Lama', 'kontak' => '628111222333']);

        $response = $this->actingAs($admin)->post(route('admin.mukim.store'), [
            'nama'         => 'Orang Baru',
            'status_mukim' => 'mukim',
            'kontak'       => '628111222333',
        ]);

        $response->assertSessionHasErrors('kontak');
    }

    public function test_super_admin_bisa_mengubah_dan_menghapus_jemaah(): void
    {
        $admin = $this->buatUser('super_admin');
        $jemaah = Jemaah::create(['nama' => 'Nama Awal', 'status_mukim' => 'mukim']);

        $this->actingAs($admin)->put(route('admin.mukim.update', $jemaah), [
            'nama'         => 'Nama Baru',
            'status_mukim' => 'non_mukim',
        ])->assertRedirect(route('admin.mukim.index'));

        $this->assertDatabaseHas('jemaah', ['id' => $jemaah->id, 'nama' => 'Nama Baru', 'status_mukim' => 'non_mukim']);

        $this->actingAs($admin)->delete(route('admin.mukim.destroy', $jemaah))->assertRedirect();
        $this->assertDatabaseMissing('jemaah', ['id' => $jemaah->id]);
    }

    /* ==================== DOMPET: NOMOR REKENING ==================== */

    public function test_dompet_baru_menyimpan_nomor_rekening_hanya_angka(): void
    {
        $admin = $this->buatUser('super_admin');

        $this->actingAs($admin)->post(route('admin.kas.dompet.store'), [
            'nama_dompet'    => 'Rekening BSI Operasional',
            'tipe_akun'      => 'rekening',
            'nomor_rekening' => '1990-0099-17',
            'atas_nama'      => 'DKM Al-Hikmah',
        ])->assertRedirect();

        $this->assertDatabaseHas('kas_dompet', [
            'nama_dompet'    => 'Rekening BSI Operasional',
            'nomor_rekening' => '1990009917',
            'atas_nama'      => 'DKM Al-Hikmah',
        ]);
    }

    public function test_dompet_dapat_diubah_beserta_nomor_rekeningnya(): void
    {
        $admin = $this->buatUser('super_admin');
        $dompet = KasDompet::create(['nama_dompet' => 'Dompet A', 'tipe_akun' => 'rekening']);

        $this->actingAs($admin)->put(route('admin.kas.dompet.update', $dompet->id), [
            'nama_dompet'    => 'Dompet A',
            'tipe_akun'      => 'rekening',
            'nomor_rekening' => '9011 1003 8690',
            'atas_nama'      => 'Margodemaz',
        ])->assertRedirect();

        $this->assertDatabaseHas('kas_dompet', ['id' => $dompet->id, 'nomor_rekening' => '901110038690']);
    }

    /* ==================== AGENDA: KEUANGAN & DOKUMENTASI PER EVENT ==================== */

    public function test_halaman_detail_agenda_menampilkan_keuangan_dan_dokumentasi(): void
    {
        $admin = $this->buatUser('super_admin');
        $dompet = KasDompet::create(['nama_dompet' => 'Kas Tunai', 'tipe_akun' => 'tunai']);
        $akun = KasAkun::create(['kode' => '4110', 'nama' => 'Infaq Jumat', 'kategori' => 'pemasukan']);

        $event = Event::create([
            'nama'           => 'RENOVASI PHASE #1',
            'jenis'          => 'Kegiatan',
            'tanggal_mulai'  => Carbon::parse('2026-03-01 09:00:00'),
            'tampil_di_publik' => true,
            'galeri'         => ['bukti-sahabat/aa/foto1.jpg', 'bukti-sahabat/bb/foto2.jpg'],
            'gambar_url'     => 'bukti-sahabat/cc/sampul.jpg',
        ]);

        KasTransaksi::create([
            'tanggal' => '2026-03-02', 'kategori' => 'pemasukan', 'tipe' => 'pemasukan', 'nominal' => 500000,
            'keterangan' => 'Donasi renovasi', 'dompet_id' => $dompet->id, 'akun_id' => $akun->id,
            'event_id' => $event->id, 'status_audit' => 'normal', 'created_by' => $admin->id,
        ]);
        KasTransaksi::create([
            'tanggal' => '2026-03-03', 'kategori' => 'pengeluaran', 'tipe' => 'pengeluaran', 'nominal' => 200000,
            'keterangan' => 'Beli semen', 'dompet_id' => $dompet->id, 'akun_id' => $akun->id,
            'event_id' => $event->id, 'status_audit' => 'normal', 'created_by' => $admin->id,
        ]);

        // Transaksi lain TIDAK boleh ikut terhitung
        KasTransaksi::create([
            'tanggal' => '2026-03-04', 'kategori' => 'pemasukan', 'tipe' => 'pemasukan', 'nominal' => 999000,
            'keterangan' => 'Bukan event ini', 'dompet_id' => $dompet->id,
            'status_audit' => 'normal', 'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.modul.agenda.show', $event));

        $response->assertStatus(200);
        $response->assertSee('Laporan Keuangan');
        $response->assertSee('Dokumentasi');
        $response->assertSee('Rp 500.000');       // pemasukan event
        $response->assertSee('Rp 200.000');       // pengeluaran event
        $response->assertSee('Rp 300.000');       // saldo event
        $response->assertDontSee('Rp 999.000');   // transaksi non-event tidak ikut
    }

    public function test_rekap_keuangan_menampilkan_laporan_per_event(): void
    {
        $admin = $this->buatUser('super_admin');
        $event = Event::create([
            'nama'          => 'SANTUNAN RAMADHAN',
            'jenis'         => 'Kegiatan',
            'tanggal_mulai' => Carbon::parse('2026-03-10 08:00:00'),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.rekap-keuangan.index'));

        $response->assertStatus(200);
        $response->assertSee('Laporan Keuangan per Event');
        $response->assertSee($event->nama);
    }

    public function test_marbot_tidak_boleh_membuat_dompet(): void
    {
        $marbot = $this->buatUser('marbot', '6281200000003');

        $this->actingAs($marbot)->post(route('admin.kas.dompet.store'), [
            'nama_dompet' => 'Dompet Baru',
            'tipe_akun'   => 'tunai',
        ])->assertStatus(403);
    }
}
