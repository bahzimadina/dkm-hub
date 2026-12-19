<?php

namespace Tests\Feature;

use App\Models\PetugasJumatan;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PublicJadwalJumatanTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_jadwal_jumatan_dapat_diakses_publik_tanpa_login(): void
    {
        $response = $this->get('/jadwal-jumatan');

        $response->assertOk()
            ->assertSee('Jadwal Petugas Shalat Jumat');
    }

    public function test_menampilkan_petugas_untuk_minggu_berjalan(): void
    {
        // Tetapkan waktu ke hari Kamis minggu ini
        $now = Carbon::now()->startOfWeek(Carbon::MONDAY)->addDays(3);
        Carbon::setTestNow($now);

        $thisFriday = $now->copy()->startOfWeek(Carbon::MONDAY)->addDays(4)->toDateString();

        // Buat petugas untuk minggu berjalan
        PetugasJumatan::create([
            'nama'           => 'Ust. Fauzi Al-Khatib',
            'jabatan'        => 'khatib',
            'tanggal_jadwal' => $thisFriday,
            'kontak'         => '08123456789',
        ]);

        PetugasJumatan::create([
            'nama'           => 'Ust. Ahmad Al-Imam',
            'jabatan'        => 'imam',
            'tanggal_jadwal' => $thisFriday,
            'kontak'         => '08123456780',
        ]);

        // Buat petugas untuk 2 minggu yang lalu (tidak boleh tampil di minggu berjalan)
        PetugasJumatan::create([
            'nama'           => 'Ust. Petugas Masa Lalu',
            'jabatan'        => 'khatib',
            'tanggal_jadwal' => $now->copy()->subWeeks(2)->toDateString(),
            'kontak'         => '08123456781',
        ]);

        $response = $this->get('/jadwal-jumatan');

        $response->assertOk()
            ->assertSee('Ust. Fauzi Al-Khatib')
            ->assertSee('Ust. Ahmad Al-Imam')
            ->assertDontSee('Ust. Petugas Masa Lalu');
    }

    public function test_menampilkan_pesan_fallback_jika_belum_ada_petugas_minggu_ini(): void
    {
        // Pastikan tidak ada data untuk minggu ini
        PetugasJumatan::query()->delete();

        $response = $this->get('/jadwal-jumatan');

        $response->assertOk()
            ->assertSee('Belum Ada Jadwal untuk Minggu Ini');
    }

    public function test_cache_jadwal_jumatan_ter_invalidate_saat_data_petugas_diubah(): void
    {
        $now = Carbon::now()->startOfWeek(Carbon::MONDAY)->addDays(4);
        Carbon::setTestNow($now);
        $thisFriday = $now->toDateString();

        $year = $now->year;
        $week = $now->weekOfYear;
        $cacheKey = "jadwal-jumatan-{$year}-{$week}";

        // 1. Akses halaman awal saat kosong → Cache terisi kosong
        $this->get('/jadwal-jumatan')->assertSee('Belum Ada Jadwal untuk Minggu Ini');
        $this->assertTrue(Cache::has($cacheKey));

        // 2. Tambah petugas baru → Observer harus menghapus cache
        $petugas = PetugasJumatan::create([
            'nama'           => 'Ust. Baru Ditambahkan',
            'jabatan'        => 'khatib',
            'tanggal_jadwal' => $thisFriday,
            'kontak'         => '08123456789',
        ]);

        $this->assertFalse(Cache::has($cacheKey), 'Cache harus ter-invalidate saat data PetugasJumatan baru disimpan');

        // 3. Akses halaman lagi → Cache terisi dengan nama baru
        $this->get('/jadwal-jumatan')->assertSee('Ust. Baru Ditambahkan');
        $this->assertTrue(Cache::has($cacheKey));

        // 4. Update data petugas → Observer harus menghapus cache lagi
        $petugas->update(['nama' => 'Ust. Nama Terupdate']);
        $this->assertFalse(Cache::has($cacheKey), 'Cache harus ter-invalidate saat data PetugasJumatan diperbarui');

        // 5. Akses halaman lagi → Terlihat nama baru
        $this->get('/jadwal-jumatan')->assertSee('Ust. Nama Terupdate');

        // 6. Hapus data petugas → Observer harus menghapus cache lagi
        $petugas->delete();
        $this->assertFalse(Cache::has($cacheKey), 'Cache harus ter-invalidate saat data PetugasJumatan dihapus');

        $this->get('/jadwal-jumatan')->assertSee('Belum Ada Jadwal untuk Minggu Ini');
    }

    public function test_tambah_dan_update_petugas_dengan_foto(): void
    {
        // Ranah pengelola petugas = SUPER ADMIN saja (FR-JUM-01; marbot lihat saja).
        $role = \Spatie\Permission\Models\Role::create(['name' => 'super_admin']);
        // Peran NATIVE wajib eksplisit: RoleMiddleware membacanya, sedangkan
        // UserFactory mengacak antara super_admin/marbot (penyebab 403 acak).
        $admin = \App\Models\User::factory()->create(['role' => 'super_admin']);
        $admin->assignRole($role);

        \Illuminate\Support\Facades\Storage::fake('public');

        $now = Carbon::now()->startOfWeek(Carbon::MONDAY)->addDays(4);
        $thisFriday = $now->toDateString();

        $file = \Illuminate\Http\UploadedFile::fake()->image('khatib.jpg');

        $response = $this->actingAs($admin)->post('/posko/petugas', [
            'nama' => 'Ust. Budi Santoso',
            'jabatan' => 'khatib',
            'tanggal_jadwal' => $thisFriday,
            'kontak' => '08123456789',
            'foto' => $file,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('petugas_jumatan', [
            'nama' => 'Ust. Budi Santoso',
            'jabatan' => 'khatib',
        ]);

        $petugas = PetugasJumatan::where('nama', 'Ust. Budi Santoso')->first();
        $this->assertNotNull($petugas->foto_url);
        \Illuminate\Support\Facades\Storage::disk('public')->assertExists($petugas->foto_url);

        // Negatif: tanpa login, tamu TIDAK boleh menambah petugas.
        auth()->logout();
        $this->post('/posko/petugas', [
            'nama' => 'Penyusup', 'jabatan' => 'khatib',
            'tanggal_jadwal' => $thisFriday, 'kontak' => '08123456788',
        ])->assertStatus(403);
    }

    /**
     * FR-JUM-04: Endpoint server-side PDF flyer harus return 200 dengan content-type PDF.
     */
    public function test_endpoint_download_flyer_pdf_mengembalikan_file_pdf(): void
    {
        $tanggal = '2025-01-03';

        PetugasJumatan::create([
            'nama'           => 'Ust. Khatib Test',
            'jabatan'        => 'khatib',
            'tanggal_jadwal' => $tanggal,
            'kontak'         => null,
            'foto_url'       => null,
        ]);

        $response = $this->get("/ui/jumatan/{$tanggal}/flyer");

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }
}
