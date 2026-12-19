<?php

namespace Tests\Feature;

use App\Services\AgendaSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithoutMiddleware;
use Tests\TestCase;

class AgendaManagementTest extends TestCase
{
    use RefreshDatabase, WithoutMiddleware;

    public function test_agenda_catalog_can_filter_public_items(): void
    {
        $service = app(AgendaSettingsService::class);

        $catalog = $service->catalog();

        $this->assertNotEmpty($catalog);

        // Revisi 2026-09-17: hanya item 'tampil' DAN belum lewat yang tampil.
        // Data bawaan sudah lewat semua → daftar publik boleh kosong;
        // yang penting tidak ada item lewat / non-'tampil' yang lolos.
        $publicItems = $service->activeCatalog();
        $hariIni = now()->toDateString();

        // Daftar boleh kosong (semua item bawaan sudah lewat) — yang penting
        // tidak ada item lewat / non-'tampil' yang lolos.
        if ($publicItems !== []) {
            $this->assertSame(['tampil'], array_values(array_unique(array_column($publicItems, 'status'))));
        }

        foreach ($publicItems as $item) {
            if (! empty($item['date'])) {
                $this->assertGreaterThanOrEqual($hariIni, \Carbon\Carbon::parse($item['date'])->toDateString());
            }
        }
    }

    public function test_agenda_lewat_tidak_tampil_di_publik(): void
    {
        config(['agenda.items' => [
            [
                'slug' => 'uji-lewat', 'title' => 'Kegiatan Lewat', 'category' => 'Uji',
                'label' => 'Uji', 'date' => now()->subDays(10)->toDateString(),
                'status' => 'tampil', 'lokasi' => 'Masjid',
            ],
            [
                'slug' => 'uji-depan', 'title' => 'Kegiatan Akan Datang', 'category' => 'Uji',
                'label' => 'Uji', 'date' => now()->addDays(10)->toDateString(),
                'status' => 'tampil', 'lokasi' => 'Masjid',
            ],
        ]]);

        $slug = array_column(app(AgendaSettingsService::class)->activeCatalog(), 'slug');

        $this->assertNotContains('uji-lewat', $slug);
        $this->assertContains('uji-depan', $slug);
    }

    public function test_public_and_marbot_agenda_routes_are_available(): void
    {
        // 2026-09-28: halaman /agenda kini memakai shell tampilan beranda (landing)
        // dengan kepala halaman "Agenda & Kegiatan" — bukan lagi judul lama.
        $this->get('/agenda')
            ->assertOk()
            ->assertSee('Agenda & Kegiatan');

        $this->get('/posko/agenda')
            ->assertOk()
            ->assertSee('Manajemen Agenda');
    }

    public function test_page_visibility_can_be_controlled_in_agenda_config(): void
    {
        $service = app(AgendaSettingsService::class);
        $catalog = $service->catalog();

        $this->assertTrue($service->pageVisibility()['zakat']);
        $this->assertTrue($service->pageVisibility()['kurban']);
        $this->assertTrue($service->pageVisibility()['idul_fitri']);
        $this->assertTrue($service->pageVisibility()['ramadhan']);

        try {
            $service->save($catalog, ['zakat' => false, 'kurban' => true, 'idul_fitri' => false, 'ramadhan' => true]);

            $this->assertFalse($service->pageVisibility()['zakat']);
            $this->assertTrue($service->pageVisibility()['kurban']);
            $this->assertFalse($service->pageVisibility()['idul_fitri']);
            $this->assertTrue($service->pageVisibility()['ramadhan']);
        } finally {
            $service->save($catalog, ['zakat' => true, 'kurban' => true, 'idul_fitri' => true, 'ramadhan' => true]);
        }
    }
}
