<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminModulAgendaSlugTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('super_admin');

        $this->superAdmin = User::create([
            'nama' => 'Admin Agenda Test',
            'kontak' => '628110000301',
            'role' => 'super_admin',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
        ]);
        $this->superAdmin->assignRole('super_admin');
    }

    public function test_admin_modul_agenda_renders_without_url_generation_exception_when_event_name_yields_empty_slug(): void
    {
        // Event with special characters only that produces an empty slug via Str::slug
        $eventSpecial = Event::create([
            'nama' => '---',
            'jenis' => 'Kegiatan',
            'status' => 'aktif',
            'tampil_di_publik' => true,
            'tanggal_mulai' => now()->addDays(2),
        ]);

        // Event with empty name
        $eventEmpty = Event::create([
            'nama' => '',
            'jenis' => 'Kegiatan',
            'status' => 'aktif',
            'tampil_di_publik' => true,
            'tanggal_mulai' => now()->addDays(3),
        ]);

        // Access admin modul agenda view
        $response = $this->actingAs($this->superAdmin)->get(route('admin.modul.agenda'));
        $response->assertOk();
        $response->assertSee(route('public.events.show', ['slug' => 'event-' . $eventSpecial->id]));
        $response->assertSee(route('public.events.show', ['slug' => 'event-' . $eventEmpty->id]));

        // Access admin detail view
        $detailResponse = $this->actingAs($this->superAdmin)->get(route('admin.modul.agenda.show', $eventSpecial));
        $detailResponse->assertOk();
        $detailResponse->assertSee(route('public.events.show', ['slug' => 'event-' . $eventSpecial->id]));
    }
}
