<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Services\AgendaSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PublicEventSettingsSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
    }

    protected function createSuperAdmin(): User
    {
        // RoleMiddleware membaca kolom NATIVE users.role (bukan Spatie), jadi
        // peran harus diset eksplisit — UserFactory mengacak peran.
        $user = User::factory()->create(['role' => 'super_admin']);
        $user->assignRole('super_admin');
        return $user;
    }

    public function test_event_tampil_di_publik_setting_affects_public_agenda_page(): void
    {
        // Event 1: tampil_di_publik = true
        $visibleEvent = Event::create([
            'nama' => 'Pengajian Akbar Publik',
            'jenis' => 'Pengajian',
            'tanggal_mulai' => now()->addDays(2),
            'tanggal_selesai' => now()->addDays(2)->addHours(2),
            'status' => 'aktif',
            'tampil_di_publik' => true,
            'deskripsi' => 'Pengajian akbar untuk umum.',
        ]);

        // Event 2: tampil_di_publik = false
        $hiddenEvent = Event::create([
            'nama' => 'Rapat Internal DKM',
            'jenis' => 'Rapat',
            'tanggal_mulai' => now()->addDays(3),
            'tanggal_selesai' => now()->addDays(3)->addHours(2),
            'status' => 'aktif',
            'tampil_di_publik' => false,
            'deskripsi' => 'Rapat internal pengurus.',
        ]);

        $response = $this->get(route('public.events.index'));

        $response->assertOk();
        $response->assertSee('Pengajian Akbar Publik');
        $response->assertDontSee('Rapat Internal DKM');
    }

    public function test_page_visibility_settings_control_public_navbar_and_routes(): void
    {
        $service = app(AgendaSettingsService::class);
        $catalog = $service->catalog();

        // 1. Matikan visibilitas halaman Ramadhan & Idul Fitri
        $service->save($catalog, [
            'zakat' => true,
            'kurban' => true,
            'idul_fitri' => false,
            'ramadhan' => false,
        ]);

        $response = $this->get(route('public.events.index'));
        $response->assertOk();
        // Navbar tidak boleh menampilkan Ramadhan & Idul Fitri ketika dinonaktifkan
        $response->assertDontSee(route('public.ramadhan.index'));
        $response->assertDontSee(route('public.idul-fitri.index'));

        // Akses langsung ke route publik yang dinonaktifkan harus return 404
        $ramadhanResponse = $this->get('/ramadhan');
        $ramadhanResponse->assertStatus(404);

        $idulFitriResponse = $this->get('/idul-fitri');
        $idulFitriResponse->assertStatus(404);

        // 2. Aktifkan kembali visibilitas
        $service->save($catalog, [
            'zakat' => true,
            'kurban' => true,
            'idul_fitri' => true,
            'ramadhan' => true,
        ]);

        $response2 = $this->get(route('public.events.index'));
        $response2->assertOk();
        // CATATAN (2026-09-28): navbar shell landing TIDAK lagi memuat tautan
        // Ramadhan / Idul Fitri (keduanya hanya lewat akses langsung), jadi
        // tidak ada tautan yang bisa di-assert di sini. Yang tetap diuji:
        // rute-nya TERBUKA lagi setelah visibilitas diaktifkan (baris di bawah).
        // Kalau nanti tautannya dikembalikan ke navbar, tambahkan kembali
        // assertSee(route('public.ramadhan.index')) / idul-fitri di sini.

        $ramadhanResponse2 = $this->get('/ramadhan');
        $ramadhanResponse2->assertOk();

        $idulFitriResponse2 = $this->get('/idul-fitri');
        $idulFitriResponse2->assertOk();
    }

    public function test_admin_modul_agenda_form_updates_visibility_and_agenda_status(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin)->post(route('admin.modul.agenda.update'), [
            'page_visibility' => [
                'zakat' => '1',
                'kurban' => '1',
                'idul_fitri' => '0',
                'ramadhan' => '0',
            ],
            'agenda' => [],
        ]);

        $response->assertRedirect(route('admin.modul.agenda'));

        $visibility = app(AgendaSettingsService::class)->pageVisibility();
        $this->assertFalse($visibility['ramadhan']);
        $this->assertFalse($visibility['idul_fitri']);
        $this->assertTrue($visibility['zakat']);
        $this->assertTrue($visibility['kurban']);
    }

    /**
     * PAGAR PENTING (insiden 2026-09-28): menyimpan pengaturan agenda lewat
     * halaman admin MENULIS ULANG berkas `config/agenda.php`. Karena tes
     * berjalan di mesin & berkas yang sama dengan server, satu tes (di bawah)
     * pernah benar-benar mengubah visibilitas halaman publik di server
     * (Ramadhan & Idul Fitri jadi 404). Tes ini memastikan berkas asli TIDAK
     * tersentuh saat tes dijalankan.
     */
    public function test_menyimpan_pengaturan_agenda_tidak_menyentuh_berkas_config_asli(): void
    {
        $berkas = config_path('agenda.php');
        $sebelum = md5_file($berkas);

        $admin = $this->createSuperAdmin();

        $this->actingAs($admin)->post(route('admin.modul.agenda.update'), [
            'page_visibility' => [
                'zakat' => '1',
                'kurban' => '1',
                'idul_fitri' => '0',
                'ramadhan' => '0',
            ],
            'agenda' => [],
        ])->assertRedirect(route('admin.modul.agenda'));

        // Perubahan tetap berlaku di memori (config), tapi berkas asli utuh.
        $this->assertFalse(app(AgendaSettingsService::class)->pageVisibility()['ramadhan']);
        $this->assertSame(
            $sebelum,
            md5_file($berkas),
            'Berkas config/agenda.php TIDAK BOLEH berubah hanya karena menjalankan tes.'
        );
    }
}
