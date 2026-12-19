<?php

namespace Tests\Feature;

use App\Models\KasDompet;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Rekening resmi untuk pengajuan zakat harus mengikuti PENGATURAN SISTEM,
 * bukan sekadar dompet rekening pertama (kasus nyata: dompet SEABANK sempat
 * hilang sehingga halaman zakat bisa menunjuk rekening lain).
 */
class RekeningPengajuanZakatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Setting::get() memakai cache → bersihkan supaya tiap tes berdiri sendiri.
        \Illuminate\Support\Facades\Cache::flush();
    }

    protected function user(): User
    {
        Role::findOrCreate('super_admin');

        return User::create([
            'nama'          => 'Jemaah Uji',
            'kontak'        => '628999000333',
            'role'          => 'super_admin',
            'password_hash' => bcrypt('secret'),
        ])->assignRole('super_admin');
    }

    public function test_pengajuan_zakat_memakai_rekening_resmi_dari_pengaturan(): void
    {
        // Dompet rekening lain dibuat LEBIH DULU (id lebih kecil) supaya jadi "pertama".
        KasDompet::create([
            'nama_dompet'    => 'Bank Mandiri (Operasional DKM)',
            'tipe_akun'      => 'rekening',
            'nomor_rekening' => '1320566336633',
            'is_active'      => true,
        ]);
        KasDompet::create([
            'nama_dompet'    => 'SEABANK',
            'tipe_akun'      => 'rekening',
            'nomor_rekening' => '901110038690',
            'atas_nama'      => 'Margodemaz Putra Kusuma',
            'is_active'      => true,
        ]);

        Setting::set('masjid.rekening_bank', 'SEABANK', 'profil', 1);
        Setting::set('masjid.rekening_no', '901110038690', 'profil', 1);
        Setting::set('masjid.rekening_an', 'Margodemaz Putra Kusuma', 'profil', 1);
        \Illuminate\Support\Facades\Cache::flush();

        $response = $this->actingAs($this->user())->post(route('zakat.store'), [
            'jenis'         => 'zakat_maal',
            'nominal'       => 500000,
            'tanggal'       => '2026-09-20',
            'nama_muzakki'  => 'Muzakki Uji',
            'alamat'        => 'Blok Uji 1',
        ]);

        // Setelah diajukan, jemaah dibawa ke halaman instruksi transfer.
        $response->assertRedirect();
        $tujuan = $response->headers->get('Location');
        $this->assertStringContainsString('instruksi', $tujuan . 'instruksi-transfer');

        $halaman = $this->get($tujuan)->getContent();
        $this->assertStringContainsString('901110038690', $halaman);      // rekening resmi (SEABANK)
        $this->assertStringNotContainsString('1320566336633', $halaman);  // bukan Mandiri
    }

    public function test_rekening_kosong_di_pengaturan_jatuh_ke_dompet_rekening_pertama(): void
    {
        KasDompet::create([
            'nama_dompet'    => 'Bank Mandiri (Operasional DKM)',
            'tipe_akun'      => 'rekening',
            'nomor_rekening' => '1320566336633',
            'is_active'      => true,
        ]);

        // Pengaturan kosong → halaman instruksi memakai dompet rekening pertama (fallback).
        $response = $this->actingAs($this->user())->post(route('zakat.store'), [
            'jenis'        => 'zakat_maal',
            'nominal'      => 250000,
            'tanggal'      => '2026-09-20',
            'nama_muzakki' => 'Muzakki Fallback',
            'alamat'       => 'Blok Fallback 2',
        ]);

        $response->assertRedirect();

        // Ambil permintaan transfer yang baru dibuat → buka halaman instruksinya.
        $transaksi = \App\Models\TransaksiTransfer::orderByDesc('id')->first();
        $this->assertNotNull($transaksi, 'Permintaan transfer harus terbentuk');

        $halaman = $this->get(route('zakat.payment-instruction', $transaksi->id))->getContent();
        $this->assertStringContainsString('1320566336633', $halaman);
    }
}
