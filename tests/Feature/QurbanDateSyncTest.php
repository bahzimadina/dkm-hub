<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Services\AgendaSettingsService;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class QurbanDateSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Jangan matikan SELURUH middleware (web group dibutuhkan agar $errors
        // tersedia di view). Cukup login sebagai super_admin sungguhan agar
        // middleware role:super_admin lolos — sekaligus menguji jalur otorisasi.
        Role::findOrCreate('super_admin');

        $admin = User::create([
            'nama' => 'Admin Pengaturan Test',
            'kontak' => '628111999888',
            'role' => 'super_admin',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
        ]);
        $admin->assignRole('super_admin');

        $this->actingAs($admin);
    }

    public function test_updating_qurban_dates_from_admin_settings_syncs_to_agenda_and_events(): void
    {
        $settingsService = app(SettingsService::class);
        $agendaService = app(AgendaSettingsService::class);

        $payload = [
            'kurban_mulai' => '2026-06-15',
            'kurban_selesai' => '2026-06-22',
            'alokasi_sapi' => 7,
            'alokasi_kambing' => 1,
            'estimasi_kambing_biasa' => 10.0,
            'estimasi_kambing_premium' => 14.0,
            'estimasi_sapi_patungan' => 17.5,
            'estimasi_sapi_perorangan' => 122.5,
            'sepertiga_persen' => 33.33,
            'paha_cap_kg' => 3.0,
        ];

        $response = $this->post('/admin/pengaturan/sistem', $payload);
        $response->assertRedirect();

        // 1. Check Settings
        $this->assertEquals('2026-06-15', $settingsService->get('kurban.periode_mulai'));
        $this->assertEquals('2026-06-22', $settingsService->get('kurban.periode_selesai'));

        // 2. Check Agenda Catalog (Single Source of Truth)
        $catalog = $agendaService->catalog();
        $qurbanItem = collect($catalog)->firstWhere('slug', 'idul-adha');
        $this->assertNotNull($qurbanItem);
        $this->assertEquals('2026-06-15', $qurbanItem['date']);

        // 3. Check Event Database Record
        $event = Event::whereRaw('LOWER(jenis) = ?', ['kurban'])
            ->orWhereRaw('LOWER(nama) LIKE ?', ['%kurban%'])
            ->first();
        $this->assertNotNull($event);
        $this->assertEquals('2026-06-15', $event->tanggal_mulai->format('Y-m-d'));
        $this->assertEquals('2026-06-22', $event->tanggal_selesai->format('Y-m-d'));

        // 4. Check UI Views Read the Synced Dates
        $this->get('/admin/pengaturan/sistem')
            ->assertOk()
            ->assertSee('value="2026-06-15"', false)
            ->assertSee('value="2026-06-22"', false);

        $this->get('/admin/modul/agenda')
            ->assertOk()
            ->assertSee('value="2026-06-15"', false);
    }

    public function test_updating_qurban_date_from_agenda_syncs_to_admin_settings_and_events(): void
    {
        $settingsService = app(SettingsService::class);
        $agendaService = app(AgendaSettingsService::class);

        $payload = [
            'agenda' => [
                'idul-adha' => [
                    'title' => 'Idul Adha 1447 H',
                    'category' => 'Hari Raya Islam',
                    'label' => 'Qurban',
                    'date' => '2026-06-28',
                    'time' => '07:00 WIB',
                    'lokasi' => 'Halaman Masjid',
                    'status' => 'tampil',
                    'highlight' => 'Kurban dan berbagi untuk sesama',
                    'summary' => 'Hari raya Qurban dengan pelaksanaan penyembelihan.',
                    'description' => 'Idul Adha menjadi momentum ibadah kurban.',
                    'cta' => 'Lihat Program',
                ],
            ],
            'page_visibility' => [
                'kurban' => 1,
            ],
        ];

        $response = $this->post('/admin/modul/agenda', $payload);
        $response->assertRedirect();

        // 1. Check Settings is updated
        $this->assertEquals('2026-06-28', $settingsService->get('kurban.periode_mulai'));

        // 2. Check Event DB is updated
        $event = Event::whereRaw('LOWER(jenis) = ?', ['kurban'])
            ->orWhereRaw('LOWER(nama) LIKE ?', ['%kurban%'])
            ->first();
        $this->assertNotNull($event);
        $this->assertEquals('2026-06-28', $event->tanggal_mulai->format('Y-m-d'));

        // 3. Check Admin Settings View reflects the updated date from Agenda
        $this->get('/admin/pengaturan/sistem')
            ->assertOk()
            ->assertSee('value="2026-06-28"', false);
    }

    public function test_updating_qurban_date_from_event_crud_syncs_to_settings_and_agenda(): void
    {
        $settingsService = app(SettingsService::class);
        $agendaService = app(AgendaSettingsService::class);

        $event = Event::create([
            'nama' => 'Pelaksanaan Ibadah Kurban',
            'jenis' => 'Kurban',
            'tanggal_mulai' => '2026-07-01 00:00:00',
            'tanggal_selesai' => '2026-07-05 23:59:59',
            'status' => 'aktif',
        ]);

        $this->put('/events/' . $event->id, [
            'nama' => 'Pelaksanaan Ibadah Kurban 2026',
            'jenis' => 'Kurban',
            'tanggal_mulai' => '2026-07-10 00:00:00',
            'tanggal_selesai' => '2026-07-15 23:59:59',
            'status' => 'aktif',
        ])->assertRedirect();

        // 1. Check Settings
        $this->assertEquals('2026-07-10', $settingsService->get('kurban.periode_mulai'));
        $this->assertEquals('2026-07-15', $settingsService->get('kurban.periode_selesai'));

        // 2. Check Agenda Catalog
        $catalog = $agendaService->catalog();
        $qurbanItem = collect($catalog)->firstWhere('slug', 'idul-adha');
        $this->assertNotNull($qurbanItem);
        $this->assertEquals('2026-07-10', $qurbanItem['date']);

        // 3. Check Admin Settings UI
        $this->get('/admin/pengaturan/sistem')
            ->assertOk()
            ->assertSee('value="2026-07-10"', false)
            ->assertSee('value="2026-07-15"', false);
    }
}
