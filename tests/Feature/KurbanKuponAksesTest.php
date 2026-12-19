<?php

namespace Tests\Feature;

use App\Models\KurbanKupon;
use App\Models\Mustahik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * F1 (2026-09-29) — pagar akses jalur kupon kurban.
 *
 * Temuan pengecekan live: `GET /api/v1/masjid/kurban/coupons` dulu dibalas
 * TANPA login dan memuat puluhan kupon lengkap dengan nama, nomor HP, dan
 * alamat mustahik; `distribute-coupons` juga bisa dipanggil siapa saja;
 * halaman scanner penyerahan terbuka, sehingga kupon orang lain bisa
 * ditandai "sudah diambil".
 *
 * Tes ini mengunci perbaikannya supaya tidak kembali terbuka.
 */
class KurbanKuponAksesTest extends TestCase
{
    use RefreshDatabase;

    protected function mustahikUji(): Mustahik
    {
        return Mustahik::create([
            'nama'       => 'Penerima Uji Akses',
            'kategori'   => 'fakir',
            'kontak'     => '6281234500001',
            'tanggungan' => 2,
            'alamat'     => 'Jl. Uji No. 1',
            'status'     => 'terverifikasi',
            'created_by' => 1,
        ]);
    }

    protected function userDenganRole(string $role): User
    {
        Role::findOrCreate($role);

        $user = User::create([
            'nama'          => 'Uji ' . $role,
            'kontak'        => $role === 'marbot' ? '6281234500002' : '6281234500003',
            'role'          => $role,
            'password_hash' => bcrypt('password'),
            'status'        => 'aktif',
        ]);

        $user->assignRole($role);

        return $user;
    }

    // ------------------------------------------------------------------
    // 1) Anonim: semua jalur kupon tertutup
    // ------------------------------------------------------------------

    public function test_anonim_tidak_bisa_membaca_daftar_kupon(): void
    {
        $this->getJson('/api/v1/masjid/kurban/coupons')->assertStatus(401);
    }

    public function test_anonim_tidak_bisa_menerbitkan_kupon(): void
    {
        $this->postJson('/api/v1/masjid/kurban/distribute-coupons', [
            'sumber_penerima' => 'semua',
        ])->assertStatus(401);

        $this->assertSame(0, KurbanKupon::count());
    }

    public function test_anonim_tidak_bisa_membuka_scanner_penyerahan(): void
    {
        $this->get('/posko/scanner')->assertStatus(403);
    }

    public function test_anonim_tidak_bisa_menukar_kupon(): void
    {
        $this->postJson('/posko/scanner/redeem', ['code' => 'APA-SAJA'])->assertStatus(403);
    }

    // ------------------------------------------------------------------
    // 2) Pengurus terdaftar: tetap bisa bekerja
    // ------------------------------------------------------------------

    public function test_super_admin_bisa_membaca_daftar_kupon_dengan_kunci(): void
    {
        $admin = $this->userDenganRole('super_admin');

        $this->withHeaders([
            'X-Admin-Key'     => (string) config('services.kas_admin_key'),
            'X-Caller-Kontak' => $admin->kontak,
        ])->getJson('/api/v1/masjid/kurban/coupons')->assertStatus(200);
    }

    public function test_marbot_bisa_membuka_scanner_dan_menukar_kupon(): void
    {
        $marbot = $this->userDenganRole('marbot');
        $mustahik = $this->mustahikUji();

        $kupon = KurbanKupon::create([
            'mustahik_id'       => $mustahik->id,
            'code'              => 'KPN-UJI-AKSES-1',
            'expired_at'        => now()->addDays(2),
            'status'            => 'aktif',
            'berat_daging_gram' => 5000,
        ]);

        $this->actingAs($marbot)->get('/posko/scanner')->assertOk();

        $this->actingAs($marbot)
            ->postJson('/posko/scanner/redeem', ['code' => 'KPN-UJI-AKSES-1'])
            ->assertStatus(200);

        $this->assertSame('digunakan', $kupon->fresh()->status);
    }

    // ------------------------------------------------------------------
    // 3) Halaman cek kupon publik tetap hidup, tapi hanya memeriksa
    // ------------------------------------------------------------------

    public function test_halaman_cek_kupon_publik_tetap_terbuka(): void
    {
        $this->get('/scanner')->assertOk();

        // Alamat lama scanner publik → 301 ke kanonik (QR/stiker lama tetap jalan).
        $this->get('/kurban/scanner-publik')->assertRedirect('/scanner');
    }

    public function test_alamat_scanner_panitia_lama_diarahkan_ke_kanonik(): void
    {
        $admin = $this->userDenganRole('super_admin');

        $this->actingAs($admin)
            ->get('/admin/kurban/scanner')
            ->assertRedirect('/posko/scanner');
    }

    public function test_validasi_kupon_publik_masih_bisa_dipakai_dengan_kode_benar(): void
    {
        $mustahik = $this->mustahikUji();

        KurbanKupon::create([
            'mustahik_id' => $mustahik->id,
            'code'        => 'KPN-UJI-AKSES-2',
            'expired_at'  => now()->addDays(2),
            'status'      => 'aktif',
        ]);

        $this->postJson('/api/v1/masjid/kurban/validate-coupon', ['code' => 'KPN-UJI-AKSES-2'])
            ->assertStatus(200)
            ->assertJson(['status' => 'success', 'valid' => true]);
    }
}
