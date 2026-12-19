<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EventRekapAggregationTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('super_admin');
        $this->superAdmin = User::factory()->create([
            'nama' => 'Super Admin Test',
            'kontak' => '628110000999',
            'role' => 'super_admin',
        ]);
        $this->superAdmin->assignRole('super_admin');
    }

    /** @test */
    public function event_financial_aggregation_matches_both_event_id_and_string_sumber(): void
    {
        $dompet = KasDompet::create(['nama_dompet' => 'Kas Operasional', 'tipe_akun' => 'tunai']);

        $eventA = Event::create([
            'nama' => 'Kajian Akbar Ramadhan',
            'jenis' => 'Kajian',
            'tanggal_mulai' => '2027-03-10',
            'tanggal_selesai' => '2027-03-11',
            'status' => 'aktif',
        ]);

        $eventB = Event::create([
            'nama' => 'Santunan Anak Yatim',
            'jenis' => 'Sosial',
            'tanggal_mulai' => '2027-04-01',
            'tanggal_selesai' => '2027-04-02',
            'status' => 'aktif',
        ]);

        // Event A: Matched via direct event_id
        KasTransaksi::create([
            'dompet_id' => $dompet->id,
            'event_id' => $eventA->id,
            'tipe' => 'pemasukan',
            'kategori' => 'pemasukan',
            'nominal' => 1500000,
            'tanggal' => '2027-03-10',
            'keterangan' => 'Infaq Kajian',
            'created_by' => $this->superAdmin->id,
        ]);
        KasTransaksi::create([
            'dompet_id' => $dompet->id,
            'event_id' => $eventA->id,
            'tipe' => 'pengeluaran',
            'kategori' => 'pengeluaran',
            'nominal' => 500000,
            'tanggal' => '2027-03-11',
            'keterangan' => 'Honor Pemateri',
            'created_by' => $this->superAdmin->id,
        ]);

        // Event B: Matched via string sumber (event_id is null)
        KasTransaksi::create([
            'dompet_id' => $dompet->id,
            'event_id' => null,
            'sumber' => 'Santunan Anak Yatim',
            'tipe' => 'pemasukan',
            'kategori' => 'pemasukan',
            'nominal' => 2000000,
            'tanggal' => '2027-04-01',
            'keterangan' => 'Donasi Yatim Warga',
            'created_by' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->get(route('admin.rekap-keuangan.index'));

        $response->assertStatus(200);

        // Verify Event A has 2 transactions and correct amounts
        $response->assertSee('Kajian Akbar Ramadhan');
        $response->assertSee('1.500.000');
        $response->assertSee('500.000');
        $response->assertSee('1.000.000'); // saldo 1.500.000 - 500.000

        // Verify Event B has 1 transaction matched via sumber
        $response->assertSee('Santunan Anak Yatim');
        $response->assertSee('2.000.000');

        // Verify active count indicator ("2 dari 2 event punya transaksi")
        // Teks live di resources/views/rekap-keuangan/index.blade.php (bukan
        // admin/kas/rekap-event.blade.php -- itu file redesign M3 terpisah
        // yang belum di-wire ke route ini, lihat RekapKeuanganEventController::index).
        $response->assertSee('2');
        $response->assertSee('event punya transaksi');
    }
}
