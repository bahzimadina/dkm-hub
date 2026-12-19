<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\KasDompet;
use App\Models\KasTransaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Dokumentasi agenda + laporan keuangan per event yang OTOMATIS (2026-09-21).
 *
 *  - Foto dokumentasi: unggah (beberapa sekaligus) & hapus, foto pertama jadi sampul.
 *  - Transaksi kas yang diberi agenda otomatis muncul di laporan agenda tersebut.
 */
class DokumentasiAgendaTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        Role::findOrCreate('super_admin');

        return User::create([
            'nama'          => 'Admin Uji',
            'kontak'        => '628999000111',
            'role'          => 'super_admin',
            'password_hash' => bcrypt('secret'),
        ])->assignRole('super_admin');
    }

    protected function agenda(): Event
    {
        return Event::create([
            'nama'          => 'SANTUNAN RAMADHAN 2026',
            'jenis'         => 'Kegiatan',
            'tanggal_mulai' => Carbon::parse('2026-03-10 08:00:00'),
        ]);
    }

    public function test_unggah_beberapa_foto_dokumentasi_sekaligus_dan_jadi_sampul(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $event = $this->agenda();

        $response = $this->actingAs($admin)->post(
            route('admin.modul.agenda.dokumentasi.unggah', $event),
            [
                'dokumentasi' => [
                    UploadedFile::fake()->image('foto1.jpg', 800, 600),
                    UploadedFile::fake()->image('foto2.png', 640, 480),
                ],
            ]
        );

        $response->assertRedirect(route('admin.modul.agenda.show', $event));
        $event->refresh();

        $this->assertCount(2, $event->galeri ?? []);
        $this->assertNotNull($event->gambar_url, 'Foto pertama harus otomatis jadi sampul');
        $this->assertSame($event->galeri[0], $event->gambar_url);

        foreach ($event->galeri as $berkas) {
            Storage::disk('public')->assertExists($berkas);
        }
    }

    public function test_hapus_foto_dokumentasi_menghapus_berkas_dan_sampul_dipindah(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $event = $this->agenda();

        $this->actingAs($admin)->post(route('admin.modul.agenda.dokumentasi.unggah', $event), [
            'dokumentasi' => [UploadedFile::fake()->image('a.jpg')],
        ]);
        $this->actingAs($admin)->post(route('admin.modul.agenda.dokumentasi.unggah', $event), [
            'dokumentasi' => [UploadedFile::fake()->image('b.jpg')],
        ]);

        $event->refresh();
        $pertama = $event->galeri[0];
        $kedua = $event->galeri[1];
        $this->assertSame($pertama, $event->gambar_url);

        // hapus sampul → sampul berpindah ke foto berikutnya
        $this->actingAs($admin)
            ->delete(route('admin.modul.agenda.dokumentasi.hapus', $event), ['berkas' => $pertama])
            ->assertRedirect(route('admin.modul.agenda.show', $event));

        $event->refresh();
        $this->assertSame([$kedua], $event->galeri);
        $this->assertSame($kedua, $event->gambar_url);
        Storage::disk('public')->assertMissing($pertama);
        Storage::disk('public')->assertExists($kedua);
    }

    public function test_form_agenda_bisa_unggah_dokumentasi_dan_pilih_sampul(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $event = $this->agenda();

        $this->actingAs($admin)->put(route('events.update', $event), [
            'nama'          => $event->nama,
            'jenis'         => 'Kegiatan',
            'tanggal_mulai' => '2026-03-10',
            'dokumentasi'   => [UploadedFile::fake()->image('laporan.jpg')],
        ])->assertRedirect(route('events.index'));

        $event->refresh();
        $this->assertCount(1, $event->galeri ?? []);
        Storage::disk('public')->assertExists($event->galeri[0]);
    }

    public function test_transaksi_kas_dengan_agenda_otomatis_masuk_laporan_agenda(): void
    {
        $admin = $this->admin();
        $event = $this->agenda();
        $dompet = KasDompet::create(['nama_dompet' => 'Kas Tunai', 'tipe_akun' => 'tunai']);

        // Catat transaksi lewat form admin, dengan pilihan agenda
        $this->actingAs($admin)->post(route('admin.kas.store'), [
            'dompet_id'     => $dompet->id,
            'tanggal'       => '2026-03-11',
            'kategori'      => 'pemasukan',
            'nominal'       => 750000,
            'keterangan'    => 'Donasi santunan',
            'event_id'      => $event->id,
            'lampiran_nota' => UploadedFile::fake()->image('nota.jpg'),
        ])->assertRedirect();

        $kas = KasTransaksi::where('keterangan', 'Donasi santunan')->first();
        $this->assertNotNull($kas);
        $this->assertSame($event->id, (int) $kas->event_id);

        // Laporan keuangan agenda otomatis memuat transaksi tsb (tanpa input ulang)
        $this->actingAs($admin)
            ->get(route('admin.modul.agenda.show', $event))
            ->assertStatus(200)
            ->assertSee('Rp 750.000')
            ->assertSee('Donasi santunan');
    }

    public function test_transaksi_tanpa_agenda_tidak_masuk_laporan_agenda(): void
    {
        $admin = $this->admin();
        $event = $this->agenda();
        $dompet = KasDompet::create(['nama_dompet' => 'Kas Tunai', 'tipe_akun' => 'tunai']);

        $this->actingAs($admin)->post(route('admin.kas.store'), [
            'dompet_id'     => $dompet->id,
            'tanggal'       => '2026-03-12',
            'kategori'      => 'pengeluaran',
            'nominal'       => 123000,
            'keterangan'    => 'Belanja alat kebersihan',
            'lampiran_nota' => UploadedFile::fake()->image('nota2.jpg'),
        ])->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.modul.agenda.show', $event))
            ->assertStatus(200)
            ->assertDontSee('Rp 123.000');
    }
}
