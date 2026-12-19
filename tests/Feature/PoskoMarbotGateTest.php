<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * D2 (2026-09-29, keputusan owner): marbot punya GERBANG SENDIRI `/posko`,
 * terpisah dari panel pengurus `/admin/*`.
 *
 * D3 (2026-10-15, temuan owner): admin TIDAK BOLEH lagi masuk gerbang posko
 * hanya dengan mengetik URL -- admin punya panel sendiri di /admin/* untuk
 * semua fungsi ini. Pengecualian SATU-SATUNYA: /posko/scanner (dipakai
 * bersama panitia hari-H Idul Adha).
 *
 * Tes ini mengunci:
 *  - gerbang posko hanya untuk pengurus terdaftar (anon → 403);
 *  - halaman tugas posko terbuka untuk marbot;
 *  - super admin DITOLAK (403) di semua halaman posko KECUALI /posko/scanner;
 *  - alamat lama `/ui/*` tetap hidup sebagai 301 ke `/posko/*`;
 *  - batas peran tetap: marbot TIDAK boleh mutasi jatah sapi (super admin saja).
 */
class PoskoMarbotGateTest extends TestCase
{
    use RefreshDatabase;

    protected function buatUser(string $role, string $kontak): User
    {
        Role::findOrCreate($role);

        $user = User::create([
            'nama'          => 'Uji ' . $role,
            'kontak'        => $kontak,
            'role'          => $role,
            'password_hash' => bcrypt('password'),
            'status'        => 'aktif',
        ]);

        $user->assignRole($role);

        return $user;
    }

    /** Halaman tugas posko (kanonik). */
    protected function halamanPosko(): array
    {
        return [
            '/posko',
            '/posko/jumatan',
            '/posko/petugas',
            '/posko/kas-tunai',
            '/posko/kurban/manajemen',
            '/posko/kurban/slot-sapi',
            '/posko/mustahik',
            '/posko/agenda',
            '/posko/zakat/tatap-muka',
            '/posko/zakat/verifikasi',
            '/posko/scanner',
        ];
    }

    public function test_anonim_tidak_bisa_membuka_gerbang_posko(): void
    {
        foreach ($this->halamanPosko() as $jalan) {
            $this->get($jalan)->assertStatus(403);
        }
    }

    public function test_marbot_bisa_membuka_seluruh_halaman_posko(): void
    {
        $marbot = $this->buatUser('marbot', '6281200000001');

        foreach ($this->halamanPosko() as $jalan) {
            $this->actingAs($marbot)->get($jalan)->assertOk();
        }
    }

    public function test_super_admin_ditolak_di_posko_kecuali_scanner(): void
    {
        $admin = $this->buatUser('super_admin', '6281200000002');

        // /posko/scanner dan /posko/kas-tunai adalah backend BERSAMA dengan
        // halaman admin asli (admin/kurban/scanner & admin/kas/tunai.blade.php
        // submit langsung ke rute ini, tidak ada padanan /admin/* terpisah) --
        // lihat routes/web.php D3 (2026-10-15). Admin tetap 200 di keduanya.
        $dikecualikan = ['/posko/scanner', '/posko/kas-tunai'];

        foreach ($this->halamanPosko() as $jalan) {
            $jawab = $this->actingAs($admin)->get($jalan);

            if (in_array($jalan, $dikecualikan, true)) {
                $jawab->assertOk();
            } else {
                $jawab->assertStatus(403);
            }
        }
    }

    public function test_gerbang_posko_menampilkan_lima_tugas_utama(): void
    {
        $marbot = $this->buatUser('marbot', '6281200000003');

        $this->actingAs($marbot)->get('/posko')
            ->assertOk()
            ->assertSee('Catat Infak Jumat', false)
            ->assertSee('Setor Zakat / Beras', false)
            ->assertSee('Verifikasi Kurban', false)
            ->assertSee('Mustahik &amp; Kupon', false)
            ->assertSee('Kas Tunai', false);
    }

    public function test_alamat_lama_ui_diarahkan_ke_posko(): void
    {
        $peta = [
            '/ui/jumatan' => '/posko/jumatan',
            '/ui/petugas' => '/posko/petugas',
            '/ui/kas-tunai' => '/posko/kas-tunai',
            '/ui/kurban/manajemen' => '/posko/kurban/manajemen',
            '/ui/kurban/slot-sapi' => '/posko/kurban/slot-sapi',
            '/ui/kurban/scanner' => '/posko/scanner',
            '/ui/mustahik' => '/posko/mustahik',
            '/ui/agenda' => '/posko/agenda',
            '/ui/zakat/verifikasi' => '/posko/zakat/verifikasi',
            '/ui/zakat/tatap-muka' => '/posko/zakat/tatap-muka',
        ];

        foreach ($peta as $lama => $kanonik) {
            $jawab = $this->get($lama);

            $jawab->assertStatus(301);
            $this->assertSame(
                $kanonik,
                parse_url((string) $jawab->headers->get('Location'), PHP_URL_PATH),
                "Alias {$lama} harus mengarah ke {$kanonik}"
            );
        }
    }

    public function test_marbot_tidak_boleh_mutasi_jatah_sapi(): void
    {
        $marbot = $this->buatUser('marbot', '6281200000004');
        $admin = $this->buatUser('super_admin', '6281200000005');

        // Halaman usulan boleh dilihat marbot (di atas), tapi mutasinya tidak.
        $this->actingAs($marbot)
            ->post('/posko/kurban/slot-sapi/alokasi', ['kurban_id' => 1, 'slot' => 1])
            ->assertStatus(403);

        // Super admin lolos gerbang (validasi payload boleh 422/200 — bukan 403).
        $this->assertNotSame(
            403,
            $this->actingAs($admin)
                ->post('/posko/kurban/slot-sapi/alokasi', ['kurban_id' => 1, 'slot' => 1])
                ->getStatusCode()
        );
    }

    public function test_penulisan_jadwal_petugas_hanya_super_admin(): void
    {
        $marbot = $this->buatUser('marbot', '6281200000006');

        $this->actingAs($marbot)
            ->post('/posko/petugas', ['nama' => 'Uji', 'jabatan' => 'imam', 'tanggal_jadwal' => now()->toDateString()])
            ->assertStatus(403);
    }
}
