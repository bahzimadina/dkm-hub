<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\MenuPanel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * F2 tahap 2 (2026-09-29): SATU shell panel untuk pengurus & posko.
 *
 * Sebelumnya halaman pengurus dirender oleh DUA layout kembar
 * (`layouts.admin-sidebar` & `layouts.admin`) yang dipilih berdasarkan alamat,
 * dan menunya hanya memuat 16 tautan sehingga banyak halaman tidak bisa
 * dijangkau tanpa hafal alamat.
 *
 * Tes ini mengunci:
 *  - hanya ada satu shell panel;
 *  - semua halaman pengurus membalas 200 untuk super admin;
 *  - setiap item menu menunjuk rute yang benar-benar ada;
 *  - halaman penting benar-benar ada di menu (tidak ada halaman "yatim");
 *  - marbot TIDAK melihat menu pengurus, dan `/admin/*` tetap 403 baginya;
 *  - anonim ditolak.
 */
class PanelShellTest extends TestCase
{
    use RefreshDatabase;

    /** Halaman pengurus yang wajib bisa dibuka super admin. */
    private const HALAMAN_ADMIN = [
        '/admin/dashboard',
        '/admin/kas',
        '/admin/kas_akun',
        '/admin/rekap-keuangan',
        '/admin/zakat',
        '/admin/zakat/data',
        '/admin/zakat/tatap-muka',
        '/admin/zakat/verifikasi',
        '/admin/mustahik',
        '/admin/kategori-mustahik',
        '/admin/kurban',
        '/admin/kurban/kalkulator',
        '/posko/scanner', // scanner penyerahan (alamat kanonik; /admin/kurban/scanner = 301)
        '/admin/kurban/slot-sapi',
        '/admin/jumatan',
        '/admin/petugas',
        '/admin/modul/agenda',
        '/admin/modul/reminder',
        '/admin/pengguna',
        '/admin/pengguna/mukim',
        '/admin/integrasi',
        '/admin/integrasi/whatsapp',
        '/admin/broadcast',
        '/admin/pengaturan/sistem',
        '/admin/pengaturan/profil',
        '/admin/pengaturan/hak-akses',
    ];

    /** Rute halaman yang WAJIB ada di menu (tidak boleh "yatim"). */
    private const WAJIB_DI_MENU = [
        'admin.dashboard',
        'admin.kas.index',
        'admin.kas_akun.index',
        'admin.rekap-keuangan.index',
        'admin.zakat.index',
        'admin.zakat.data',
        'admin.zakat.tatap-muka',
        'admin.zakat.verifikasi',
        'admin.mustahik.index',
        'admin.kategori-mustahik.index',
        'admin.kurban.index',
        'admin.kurban.kalkulator',
        'kurban.scanner',
        'admin.kurban.slot-sapi',
        'admin.jumatan.index',
        'admin.petugas.index',
        'admin.modul.agenda',
        'admin.modul.reminder',
        'admin.pengguna.index',
        'admin.mukim.index',
        'admin.integrasi.index',
        'admin.integrasi.whatsapp',
        'admin.broadcast.index',
        'admin.pengaturan.sistem',
        'admin.pengaturan.profil',
        'admin.pengaturan.hak-akses',
    ];

    protected function buatUser(string $role, string $kontak): User
    {
        Role::findOrCreate($role);

        $user = User::create([
            'nama' => 'Uji ' . $role,
            'kontak' => $kontak,
            'role' => $role,
            'password_hash' => bcrypt('password'),
            'status' => 'aktif',
        ]);

        $user->assignRole($role);

        return $user;
    }

    public function test_semua_halaman_pengurus_terbuka_memakai_shell_panel(): void
    {
        $admin = $this->buatUser('super_admin', '6281200000101');

        foreach (self::HALAMAN_ADMIN as $url) {
            $res = $this->actingAs($admin)->get($url);

            $this->assertSame(200, $res->getStatusCode(), "Halaman {$url} tidak membalas 200.");

            $isi = $res->getContent();
            $this->assertStringContainsString('sidebar-scroll', $isi, "Halaman {$url} tidak memakai shell panel (penanda sidebar tidak ada).");
            $this->assertStringNotContainsString('cdn.jsdelivr.net', $isi, "Halaman {$url} masih memuat Alpine dari CDN (tidak jalan offline).");
        }
    }

    public function test_menu_pengurus_dikelompokkan_per_tujuan_dan_tidak_ada_halaman_yatim(): void
    {
        $menu = MenuPanel::untuk('super_admin', ['zakat' => true, 'kurban' => true]);

        $grup = array_column($menu, 'label');
        $this->assertSame(
            ['Ringkasan', 'Kas & Rekap', 'Zakat & Mustahik', 'Kurban', 'Jadwal & Data', 'Sistem'],
            $grup,
            'Pengelompokan menu pengurus berubah.'
        );

        // setiap rute menu harus benar-benar terdaftar
        $ada = [];
        foreach (MenuPanel::semuaRoute() as $nama => $keterangan) {
            if (Route::has($nama)) {
                $ada[] = $nama;
            }
        }
        $this->assertCount(
            count(MenuPanel::semuaRoute()),
            $ada,
            'Ada item menu yang rutenya tidak terdaftar.'
        );

        // halaman penting tidak boleh yatim (tidak ada di menu)
        $diMenu = array_keys(MenuPanel::semuaRoute());
        $yatim = array_values(array_diff(self::WAJIB_DI_MENU, $diMenu));
        $this->assertSame([], $yatim, 'Halaman tanpa jalan masuk dari menu: ' . implode(', ', $yatim));
    }

    public function test_marbot_hanya_melihat_lima_tugas_posko(): void
    {
        $menu = MenuPanel::untuk('marbot', ['zakat' => true, 'kurban' => true]);
        $label = array_column($menu, 'label');
        $this->assertSame(['Tugas Posko', 'Pekerjaan Lain'], $label);

        $tugas = array_column($menu[0]['item'], 'label');
        $this->assertSame(
            ['Catat Infak Jumat', 'Setor Zakat / Beras', 'Verifikasi Kurban', 'Mustahik & Kupon', 'Kas Tunai'],
            $tugas,
            'Lima tugas posko berubah.'
        );

        // tidak ada satu pun menu pengurus yang bocor ke marbot
        foreach (['Kas & Rekap', 'Zakat & Mustahik', 'Kurban', 'Jadwal & Data', 'Sistem'] as $terlarang) {
            $this->assertNotContains($terlarang, $label, "Menu pengurus \"{$terlarang}\" terlihat oleh marbot.");
        }
    }

    public function test_halaman_posko_tetap_untuk_marbot_dan_admin_tertutup(): void
    {
        $marbot = $this->buatUser('marbot', '6281200000102');

        foreach (['/posko', '/posko/jumatan', '/posko/zakat/tatap-muka', '/posko/kas-tunai', '/posko/mustahik'] as $url) {
            $this->assertSame(200, $this->actingAs($marbot)->get($url)->getStatusCode(), "Marbot tidak bisa membuka {$url}.");
        }

        $halaman = $this->actingAs($marbot)->get('/posko');
        $this->assertStringContainsString('Catat Infak Jumat', $halaman->getContent());
        $this->assertStringNotContainsString('Pengaturan Sistem', $halaman->getContent(), 'Menu pengurus bocor ke posko marbot.');

        $this->assertSame(403, $this->actingAs($marbot)->get('/admin/dashboard')->getStatusCode());
    }

    public function test_halaman_edit_kas_akun_bisa_dibuka_oleh_admin(): void
    {
        $admin = $this->buatUser('super_admin', '6281200000109');
        $akun = \App\Models\KasAkun::create([
            'kode' => '9999',
            'nama' => 'Akun Uji',
            'kategori' => 'pemasukan',
        ]);

        $res = $this->actingAs($admin)->get(route('admin.kas_akun.edit', $akun));
        $this->assertSame(200, $res->getStatusCode());
        $this->assertStringContainsString('Edit Master Akun: 9999', $res->getContent());
    }

    public function test_anonim_ditolak_di_panel(): void
    {
        $this->assertSame(403, $this->get('/admin/dashboard')->getStatusCode());
        $this->assertSame(403, $this->get('/posko')->getStatusCode());
    }

    public function test_hanya_ada_satu_shell_panel(): void
    {
        $terlarang = ['layouts.admin-sidebar', "layouts.admin'", 'layouts.admin"'];
        $pelanggar = [];

        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($it as $berkas) {
            if (! $berkas->isFile() || ! str_ends_with($berkas->getFilename(), '.blade.php')) {
                continue;
            }
            $isi = file_get_contents($berkas->getPathname());
            foreach ($terlarang as $t) {
                if (str_contains($isi, $t)) {
                    $pelanggar[] = $berkas->getFilename() . ' → ' . $t;
                }
            }
        }

        $this->assertSame([], $pelanggar, 'Masih ada view yang memakai shell panel lama: ' . implode(', ', $pelanggar));
        $this->assertFileExists(resource_path('views/layouts/panel.blade.php'));
        $this->assertFileExists(resource_path('views/partials/gaya-panel.blade.php'));
    }
}
