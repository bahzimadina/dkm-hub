<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\KasAkun;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AgendaDetailFinancialLinkageTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected KasDompet $dompet;
    protected KasAkun $akunMasuk;
    protected KasAkun $akunKeluar;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('super_admin');
        $this->admin = User::create([
            'nama'          => 'Admin DKM',
            'kontak'        => '628999111222',
            'role'          => 'super_admin',
            'password_hash' => bcrypt('password'),
        ])->assignRole('super_admin');

        $this->dompet = KasDompet::create([
            'nama_dompet' => 'BSI Operasional',
            'tipe_akun'   => 'rekening',
            'nomor_rekening' => '1234567890',
        ]);

        $this->akunMasuk = KasAkun::create([
            'kode'     => '4201',
            'nama'     => 'Donasi Kegiatan',
            'kategori' => 'pemasukan',
        ]);

        $this->akunKeluar = KasAkun::create([
            'kode'     => '5201',
            'nama'     => 'Konsumsi Kegiatan',
            'kategori' => 'pengeluaran',
        ]);
    }

    public function test_detail_agenda_links_transactions_via_event_id_and_string_matching(): void
    {
        $event = Event::create([
            'nama'          => 'Tabligh Akbar Ramadhan 1447H',
            'jenis'         => 'Tabligh Akbar',
            'tanggal_mulai' => Carbon::parse('2026-03-20 09:00:00'),
            'lokasi'        => 'Masjid Raya',
            'tampil_di_publik' => true,
        ]);

        // 1. Transaksi dengan explicit event_id (Pemasukan: Rp 2.000.000)
        KasTransaksi::create([
            'tanggal'      => '2026-03-20',
            'kategori'     => 'pemasukan',
            'tipe'         => 'pemasukan',
            'nominal'      => 2000000,
            'keterangan'   => 'Infaq sponsor utama',
            'dompet_id'    => $this->dompet->id,
            'akun_id'      => $this->akunMasuk->id,
            'event_id'     => $event->id,
            'status_audit' => 'normal',
            'created_by'   => $this->admin->id,
        ]);

        // 2. Transaksi tanpa event_id, tapi sumber sama dengan nama event (Pengeluaran: Rp 500.000)
        KasTransaksi::create([
            'tanggal'      => '2026-03-21',
            'kategori'     => 'pengeluaran',
            'tipe'         => 'pengeluaran',
            'nominal'      => 500000,
            'keterangan'   => 'Snack dan Konsumsi Ustadz',
            'dompet_id'    => $this->dompet->id,
            'akun_id'      => $this->akunKeluar->id,
            'event_id'     => null,
            'sumber'       => 'tabligh akbar ramadhan 1447h', // case-insensitive match
            'status_audit' => 'normal',
            'created_by'   => $this->admin->id,
        ]);

        // 3. Transaksi tanpa event_id, tapi sumber format event_{id} (Pemasukan: Rp 300.000)
        KasTransaksi::create([
            'tanggal'      => '2026-03-22',
            'kategori'     => 'pemasukan',
            'tipe'         => 'pemasukan',
            'nominal'      => 300000,
            'keterangan'   => 'Kotak amal kajian',
            'dompet_id'    => $this->dompet->id,
            'akun_id'      => $this->akunMasuk->id,
            'event_id'     => null,
            'sumber'       => 'event_' . $event->id,
            'status_audit' => 'normal',
            'created_by'   => $this->admin->id,
        ]);

        // 4. Transaksi kas umum yang TIDAK terkait sama sekali (Pengeluaran: Rp 150.000)
        KasTransaksi::create([
            'tanggal'      => '2026-03-23',
            'kategori'     => 'pengeluaran',
            'tipe'         => 'pengeluaran',
            'nominal'      => 150000,
            'keterangan'   => 'Beli sabun pembersih lantai',
            'dompet_id'    => $this->dompet->id,
            'akun_id'      => $this->akunKeluar->id,
            'event_id'     => null,
            'sumber'       => 'kas_umum',
            'status_audit' => 'normal',
            'created_by'   => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('admin.modul.agenda.show', $event));

        $response->assertStatus(200);

        // Assert 3 transaksi terkait tercakup, total masuk: 2.300.000, total keluar: 500.000, saldo: 1.800.000
        $response->assertSee('Laporan Keuangan');
        $response->assertSee('Rp 2.300.000'); // Pemasukan total
        $response->assertSee('Rp 500.000');   // Pengeluaran total
        $response->assertSee('Rp 1.800.000'); // Saldo agenda

        // Assert keterangan transaksi terpampang di tabel
        $response->assertSee('Infaq sponsor utama');
        $response->assertSee('Snack dan Konsumsi Ustadz');
        $response->assertSee('Kotak amal kajian');

        // Assert transaksi umum tidak tercampur
        $response->assertDontSee('Beli sabun pembersih lantai');
        $response->assertDontSee('Rp 150.000');
    }
}
