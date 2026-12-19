<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KurbanTrackingRolePreservationTest extends TestCase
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
            'nama' => 'Super Admin Kurban',
            'kontak' => '628110000101',
            'role' => 'super_admin',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
        ]);
        $this->superAdmin->assignRole('super_admin');

        $this->marbot = User::create([
            'nama' => 'Marbot Posko',
            'kontak' => '628110000102',
            'role' => 'marbot',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
        ]);
        $this->marbot->assignRole('marbot');

        Event::create([
            'nama' => 'Idul Adha & Qurban (Test)',
            'jenis' => 'Kurban',
            'status' => 'aktif',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(30),
        ]);
    }

    public function test_admin_pada_scanner_melihat_link_pelacakan_admin(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/posko/scanner');
        $response->assertOk();
        $response->assertSee(route('admin.kurban.tracking'));
        $response->assertSee(route('admin.kurban.kalkulator'));
    }

    public function test_marbot_pada_scanner_melihat_link_pelacakan_posko(): void
    {
        $response = $this->actingAs($this->marbot)->get('/posko/scanner');
        $response->assertOk();
        $response->assertSee(route('posko.kurban.tracking'));
        $response->assertSee(route('posko.kurban.kalkulator'));
        $response->assertDontSee(route('admin.kurban.tracking'));
    }

    public function test_admin_pada_halaman_pelacakan_tetap_di_layout_panel_admin(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/admin/kurban/pelacakan');
        $response->assertOk();
        $response->assertSee('Panel Pengurus');
        $response->assertSee('Pelacakan Status Kurban');
        $response->assertSee(route('kurban.scanner'));
    }

    public function test_marbot_pada_halaman_pelacakan_tetap_di_layout_panel_marbot(): void
    {
        $response = $this->actingAs($this->marbot)->get('/posko/kurban/pelacakan');
        $response->assertOk();
        $response->assertSee('Posko Marbot');
        $response->assertSee('Pelacakan Status Kurban');
        $response->assertSee(route('kurban.scanner'));
    }

    public function test_marbot_tidak_bisa_mengakses_pelacakan_admin(): void
    {
        $this->actingAs($this->marbot)->get('/admin/kurban/pelacakan')->assertStatus(403);
    }

    public function test_publik_pada_tracking_tetap_di_halaman_publik_portal(): void
    {
        $response = $this->get(route('kurban.tracking'));
        $response->assertOk();
        $response->assertDontSee('Panel Pengurus');
        $response->assertDontSee('Posko Marbot');
        $response->assertSee(route('public.scanner'));
    }
}
