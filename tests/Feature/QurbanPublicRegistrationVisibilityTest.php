<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QurbanPublicRegistrationVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('super_admin');
        Role::findOrCreate('marbot');
    }

    public function test_kurban_redirect_route_works(): void
    {
        $response = $this->get('/kurban');
        $response->assertStatus(301);
        $response->assertRedirect('/ui/kurban');
    }

    public function test_named_route_kurban_create_exists(): void
    {
        $this->assertNotEmpty(route('kurban.create'));
    }

    public function test_when_kurban_active_daftar_kurban_button_is_visible_on_homepage(): void
    {
        Event::create([
            'nama' => 'Idul Adha & Qurban 1447H',
            'jenis' => 'Kurban',
            'status' => 'aktif',
            'tanggal_mulai' => now()->subDay(),
            'tanggal_selesai' => now()->addDays(10),
        ]);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Daftar Kurban');
        $response->assertSee('Cek Status Kurban');
        $response->assertSee(route('kurban.public.create'));
        $response->assertSee(route('kurban.tracking'));
    }

    public function test_when_kurban_inactive_daftar_kurban_button_is_hidden_on_homepage(): void
    {
        // No active kurban event exists, or status is completed
        Event::create([
            'nama' => 'Idul Adha & Qurban 1447H',
            'jenis' => 'Kurban',
            'status' => 'selesai',
            'tanggal_mulai' => now()->subDays(30),
            'tanggal_selesai' => now()->subDays(20),
        ]);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertDontSee('Daftar Kurban');
        $response->assertSee('Cek Status Kurban');
        $response->assertSee(route('kurban.tracking'));

        // Accessing registration directly returns 404
        $this->get('/ui/kurban')->assertNotFound();
    }
}
