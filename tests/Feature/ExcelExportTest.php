<?php

namespace Tests\Feature;

use App\Models\KasTransaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Revisi 2026-09-17: "Export Excel" harus berkas .xlsx ASLI (paket OOXML),
 * bukan tabel HTML berekstensi .xls yang memunculkan peringatan format Excel.
 */
class ExcelExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_bot_menghasilkan_xlsx_asli(): void
    {
        KasTransaksi::create([
            // Tanggal memakai hari ini: laporan yang diuji berperiode BULAN INI,
            // sehingga tanggal tetap akan gugur begitu bulan berganti.
            'tanggal' => now()->toDateString(), 'tipe' => 'pemasukan', 'kategori' => 'pemasukan',
            'nominal' => 125000, 'keterangan' => 'Infak Jumatan', 'dompet_id' => 1, 'created_by' => 1,
        ]);

        $response = $this->getJson('/api/v1/masjid/kas/excel?period=monthly');

        $response->assertStatus(200)->assertJsonPath('status', 'success');

        $url = $response->json('excel_url');
        $this->assertStringEndsWith('.xlsx', $url);
        $this->assertSame('xlsx', $response->json('format'));

        $nama = basename(parse_url($url, PHP_URL_PATH));
        $path = public_path('exports/' . $nama);

        $this->assertFileExists($path);

        // Validasi paket OOXML: ZIP + bagian wajib
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path) === true, 'Berkas .xlsx harus berupa arsip ZIP.');
        $this->assertNotFalse($zip->locateName('[Content_Types].xml'));
        $this->assertNotFalse($zip->locateName('xl/workbook.xml'));
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        // Isi laporan benar-benar masuk, nominal tersimpan sebagai angka
        $this->assertStringContainsString('LAPORAN KAS', $sheet);
        $this->assertStringContainsString('Infak Jumatan', $sheet);
        $this->assertStringContainsString('<v>125000</v>', $sheet);

        @unlink($path);
    }

    public function test_panel_admin_mengunduh_xlsx(): void
    {
        $admin = \App\Models\User::create([
            'nama' => 'Admin Excel', 'kontak' => '628110002222', 'role' => 'super_admin',
            'password_hash' => bcrypt('x'), 'status' => 'aktif',
        ]);
        \Spatie\Permission\Models\Role::findOrCreate('super_admin');
        $admin->assignRole('super_admin');

        $response = $this->actingAs($admin)->get('/admin/kas/export/excel');

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));
    }

    public function test_format_xls_lama_masih_bisa_dipaksa(): void
    {
        $response = $this->getJson('/api/v1/masjid/kas/excel?format=xls');

        $response->assertStatus(200);
        $this->assertSame('xls', $response->json('format'));
        $this->assertStringEndsWith('.xls', (string) $response->json('excel_url'));

        $nama = basename(parse_url((string) $response->json('excel_url'), PHP_URL_PATH));
        @unlink(public_path('exports/' . $nama));
    }
}
