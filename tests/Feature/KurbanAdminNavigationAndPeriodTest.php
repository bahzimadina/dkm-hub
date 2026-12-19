<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Services\SettingsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KurbanAdminNavigationAndPeriodTest extends TestCase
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
            'nama' => 'Admin Test Kurban',
            'kontak' => '628119999000',
            'role' => 'super_admin',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
        ]);
        $this->superAdmin->assignRole('super_admin');

        $this->marbot = User::create([
            'nama' => 'Marbot Test Kurban',
            'kontak' => '628119999001',
            'role' => 'marbot',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
        ]);
        $this->marbot->assignRole('marbot');
    }

    public function test_admin_kurban_routes_render_with_admin_sidebar_layout(): void
    {
        $this->actingAs($this->superAdmin);

        // 1. Admin Index
        $responseIndex = $this->get('/admin/kurban');
        $responseIndex->assertOk();
        $responseIndex->assertSee('Manajemen Kurban', false);

        // 2. Admin Kalkulator
        $responseKalkulator = $this->get('/admin/kurban/kalkulator');
        $responseKalkulator->assertOk();

        // 3. Admin Scanner — F1 (2026-09-29): alamat lama 301 ke kanonik
        //    `/posko/scanner` (satu alamat per halaman).
        $this->get('/admin/kurban/scanner')->assertRedirect('/posko/scanner');
        $this->get('/posko/scanner')->assertOk();

        // 4. Admin Slot Sapi
        $responseSlotSapi = $this->get('/admin/kurban/slot-sapi');
        $responseSlotSapi->assertOk();
    }

    public function test_admin_sidebar_links_point_to_admin_kurban_routes(): void
    {
        $this->actingAs($this->superAdmin);

        $response = $this->get('/admin/dashboard');
        $response->assertOk();
        $response->assertSee(route('admin.kurban.index'), false);
        $response->assertSee(route('admin.kurban.kalkulator'), false);
        // F2 tahap 2 (2026-09-29): scanner penyerahan punya SATU alamat kanonik
        // (/posko/scanner). Alamat /admin/kurban/scanner tetap hidup sebagai 301,
        // tapi menu tidak boleh lagi menunjuk ke alamat yang dialihkan.
        $response->assertSee(route('kurban.scanner'), false);
        $response->assertSee(route('admin.kurban.slot-sapi'), false);
    }

    public function test_public_kurban_page_accessible_on_start_and_end_dates(): void
    {
        $settingsService = app(SettingsService::class);
        $startDate = now()->startOfDay()->format('Y-m-d');
        $endDate = now()->addDays(5)->format('Y-m-d');

        $settingsService->syncQurbanDates($startDate, $endDate);

        // Access on start date
        $response = $this->get('/ui/kurban');
        $response->assertOk();
        $response->assertSee('Pendaftaran Kurban', false);

        // Access when period is expired
        Carbon::setTestNow(now()->addDays(10));
        $responseExpired = $this->get('/ui/kurban');
        $responseExpired->assertStatus(404);

        Carbon::setTestNow(); // Reset mock time
    }
}
