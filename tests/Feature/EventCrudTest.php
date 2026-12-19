<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * FR-EVT-01 — CRUD Event (Super Admin).
 *
 * B16 (2026-09-15): endpoint `/api/v1/events` & `/events` dulu TERBUKA tanpa
 * auth (anon bisa create/update/delete). Kini dikunci `role:super_admin` →
 * tes memakai actingAs super_admin, plus kasus NEGATIF guest 403.
 * B15: tanggal event boleh kosong (validasi `nullable`, kolom dibuat nullable).
 */
class EventCrudTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('super_admin');

        $this->superAdmin = User::factory()->create([
            'nama'   => 'Super Admin Event Test',
            'kontak' => '628110000701',
            'role'   => 'super_admin',
        ]);
        $this->superAdmin->assignRole('super_admin');
    }

    public function test_can_create_and_list_events_via_api(): void
    {
        $payload = [
            'nama' => 'Kajian Ramadhan',
            'jenis' => 'kajian',
            'tanggal_mulai' => '2026-09-01 08:00:00',
            'tanggal_selesai' => '2026-09-01 10:00:00',
            'deskripsi' => 'Kajian mingguan',
            'status' => 'aktif',
        ];

        $createResponse = $this->actingAs($this->superAdmin)
            ->postJson('/api/v1/events', $payload);

        $createResponse->assertStatus(201)
            ->assertJsonPath('data.nama', 'Kajian Ramadhan')
            ->assertJsonPath('data.status', 'aktif');

        $this->actingAs($this->superAdmin)
            ->getJson('/api/v1/events')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_can_update_and_delete_event(): void
    {
        $event = Event::create([
            'nama' => 'Pelatihan Sosial',
            'jenis' => 'pelatihan',
            'tanggal_mulai' => '2026-09-02 09:00:00',
            'tanggal_selesai' => '2026-09-02 12:00:00',
            'deskripsi' => 'Awal',
            'status' => 'aktif',
        ]);

        $this->actingAs($this->superAdmin)
            ->putJson('/api/v1/events/' . $event->id, [
                'nama' => 'Pelatihan Sosial Update',
                'jenis' => 'pelatihan',
                'tanggal_mulai' => '2026-09-03 09:00:00',
                'tanggal_selesai' => '2026-09-03 12:00:00',
                'status' => 'hide',
            ])->assertStatus(200)
            ->assertJsonPath('data.nama', 'Pelatihan Sosial Update')
            ->assertJsonPath('data.status', 'hide');

        $this->actingAs($this->superAdmin)
            ->deleteJson('/api/v1/events/' . $event->id)
            ->assertStatus(200)
            ->assertJsonPath('message', 'Event berhasil dihapus.');
    }

    /**
     * B15: agenda tanpa tanggal tidak boleh 500 (validasi & kolom sama-sama nullable).
     */
    public function test_event_tanpa_tanggal_tidak_error(): void
    {
        $response = $this->actingAs($this->superAdmin)->postJson('/api/v1/events', [
            'nama' => 'Agenda Tanpa Tanggal',
            'jenis' => 'umum',
            'deskripsi' => 'Jadwal menyusul',
        ]);

        $response->assertStatus(201)->assertJsonPath('data.nama', 'Agenda Tanpa Tanggal');

        $this->assertDatabaseHas('events', [
            'nama' => 'Agenda Tanpa Tanggal',
            'tanggal_mulai' => null,
            'tanggal_selesai' => null,
        ]);
    }

    /**
     * B16 NEGATIF: guest tidak boleh baca/tulis event lewat API.
     */
    public function test_guest_tidak_boleh_akses_crud_event(): void
    {
        $event = Event::create([
            'nama' => 'Event Terkunci',
            'jenis' => 'umum',
            'tanggal_mulai' => '2026-09-05 09:00:00',
            'tanggal_selesai' => '2026-09-05 12:00:00',
            'status' => 'aktif',
        ]);

        $this->getJson('/api/v1/events')->assertForbidden();

        $this->postJson('/api/v1/events', [
            'nama' => 'Event Ilegal',
            'jenis' => 'umum',
        ])->assertForbidden();

        $this->putJson('/api/v1/events/' . $event->id, ['nama' => 'Hack'])->assertForbidden();

        $this->deleteJson('/api/v1/events/' . $event->id)->assertForbidden();

        // Halaman web /events juga terkunci.
        $this->get('/events')->assertForbidden();
        $this->get('/events/create')->assertForbidden();

        $this->assertDatabaseHas('events', ['nama' => 'Event Terkunci']);
        $this->assertDatabaseMissing('events', ['nama' => 'Event Ilegal']);
    }
}
