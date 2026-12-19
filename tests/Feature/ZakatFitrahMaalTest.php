<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Zakat;
use App\Models\TransaksiTransfer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ZakatFitrahMaalTest extends TestCase
{
    use WithFaker;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        // Setup isolated database tables
        Schema::dropIfExists('zakat');
        Schema::dropIfExists('transaksi_transfer');
        Schema::dropIfExists('settings');

        // Create settings table for FR-ZKT-07 period validation
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value');
            $table->string('category', 50)->default('general');
            $table->unsignedBigInteger('created_by');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent();
        });

        // FR-ZKT-03 (two-step): jalur pengajuan transfer butuh tabel kas_dompet
        // (rekening tujuan). Kelas ini membangun skema sendiri, jadi tabelnya
        // dibuat di sini supaya `rekeningUntukPengajuan()` tidak error
        // "no such table: kas_dompet".
        Schema::dropIfExists('kas_dompet');
        Schema::create('kas_dompet', function (Blueprint $table) {
            $table->id();
            $table->string('nama_dompet');
            $table->string('tipe_akun')->default('tunai');
            $table->string('nomor_rekening')->nullable();
            $table->string('atas_nama')->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('kas_dompet')->insert([
            'nama_dompet'    => 'REKENING DKM TEST',
            'tipe_akun'      => 'rekening',
            'nomor_rekening' => '1234567890',
            'atas_nama'      => 'DKM TEST',
            'is_active'      => true,
            'created_at'     => now(),
            'updated_at'     => now(),
        ]);

        // FR-ZKT-07: Set ACTIVE Fitrah period by default untuk backward compatibility existing tests
        $today = now();
        // Keep the legacy fixed payment dates used by these tests inside the period.
        $mulai = $today->copy()->subDays(30)->format('Y-m-d');
        $selesai = $today->copy()->addDays(7)->format('Y-m-d');

        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_mulai',
            'value' => $mulai,
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_selesai',
            'value' => $selesai,
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);

        // Create transaksi_transfer table
        Schema::create('transaksi_transfer', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis_pembayaran', ['zakat', 'infak', 'kurban']);
            $table->decimal('nominal', 15, 2);
            $table->char('kode_unik', 3);
            $table->string('rekening_tujuan', 100);
            // Alur DUA-LANGKAH (FR-ZKT-03 #82): saat pengajuan, kolom ini masih kosong.
            // Produksi sudah nullable (migrasi 2026_09_04_000001) — skema tes disamakan.
            $table->dateTime('waktu_transaksi')->nullable();
            $table->string('nomor_referensi', 100)->nullable()->unique();
            $table->string('bukti_transfer_url', 255)->nullable();
            $table->enum('status_verifikasi', ['pending', 'terverifikasi', 'ditolak'])->default('pending');
            $table->text('catatan_verifikasi')->nullable();
            $table->unsignedBigInteger('overridden_by')->nullable();
            $table->timestamp('overridden_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Create zakat table
        Schema::create('zakat', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['fitrah', 'maal']);
            $table->string('nama_jiwa_keluarga', 150);
            $table->text('alamat')->nullable();
            $table->decimal('nominal', 15, 2)->nullable();
            $table->decimal('berat_beras_kg', 10, 2)->nullable();
            // Valuasi beras per transaksi (migrasi 2026_09_23_100000)
            $table->decimal('harga_beras_per_kg', 12, 2)->nullable();
            $table->decimal('nilai_beras', 15, 2)->nullable();
            $table->date('tanggal');
            $table->unsignedBigInteger('transaksi_transfer_id')->nullable();
            $table->unsignedBigInteger('created_by');
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('zakat');
        Schema::dropIfExists('transaksi_transfer');
        Schema::dropIfExists('settings');

        parent::tearDown();
    }

    protected function createMockUser(): User
    {
        $user = new User([
            'nama' => 'Test User',
            'role' => 'jamaah',
            'status' => 'aktif',
        ]);

        $user->id = 1;
        $user->exists = true;

        return $user;
    }

    /** #80: Zakat Fitrah dapat disimpan dengan berat beras */
    public function test_zakat_fitrah_can_be_submitted_with_berat_beras(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 2.5,
            'tanggal' => '2026-09-01',
            'nama_muzakki' => 'Test Fitrah',
            'alamat' => 'Jl. Test Fitrah No. 1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('zakat', [
            'jenis' => 'fitrah',
            'berat_beras_kg' => 2.5,
            'tanggal' => '2026-09-01',
        ]);
    }

    /** #80: Zakat Fitrah tidak membutuhkan nominal (nullable) */
    public function test_zakat_fitrah_nominal_is_optional(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 3.0,
            'tanggal' => '2026-09-01',
            'nama_muzakki' => 'Test Fitrah',
            'alamat' => 'Jl. Test',
        ]);

        $response->assertRedirect();

        $zakat = Zakat::where('jenis', 'fitrah')->first();
        $this->assertNotNull($zakat);
        $this->assertNull($zakat->nominal);
        $this->assertEquals(3.0, $zakat->berat_beras_kg);
    }

    /** #80: Zakat Fitrah menyimpan jenis='fitrah' */
    public function test_zakat_fitrah_saves_jenis_fitrah(): void
    {
        $user = $this->createMockUser();

        $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 2.5,
            'tanggal' => '2026-09-01',
            'alamat' => 'Jl. Test',
        ]);

        $this->assertDatabaseHas('zakat', [
            'jenis' => 'fitrah',
        ]);
    }

    /** #80: transaksi_transfer_id NULL untuk Fitrah beras */
    public function test_zakat_fitrah_transaksi_transfer_id_is_null(): void
    {
        $user = $this->createMockUser();

        $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 2.5,
            'tanggal' => '2026-09-01',
            'alamat' => 'Jl. Test',
        ]);

        $zakat = Zakat::where('jenis', 'fitrah')->first();
        $this->assertNotNull($zakat);
        $this->assertNull($zakat->transaksi_transfer_id);
    }

    /** #80: Zakat Fitrah requires berat_beras_kg */
    public function test_zakat_fitrah_requires_berat_beras(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            // Missing berat_beras_kg
            'tanggal' => '2026-09-01',
            'alamat' => 'Jl. Test',
        ]);

        $response->assertSessionHasErrors('berat_beras_kg');
    }

    /** #80: Zakat Maal tetap menghasilkan transaksi transfer */
    public function test_zakat_maal_creates_transaksi_transfer(): void
    {
        $user = $this->createMockUser();

        // Create real temporary image file
        $imageContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.jpg';
        file_put_contents($tempFile, $imageContent);

        $uploadedFile = new UploadedFile($tempFile, 'bukti.jpg', 'image/jpeg', null, true);

        $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_maal',
            'nominal' => 500000,
            'tanggal' => '2026-09-01',
            'nama_muzakki' => 'Test Maal',
            'alamat' => 'Jl. Test Maal',
            'bukti_transfer' => $uploadedFile,
        ]);

        $this->assertDatabaseHas('transaksi_transfer', [
            'jenis_pembayaran' => 'zakat',
            'nominal' => 500000,
        ]);

        @unlink($tempFile);
    }

    /** #80: Zakat Maal menyimpan jenis='maal' */
    public function test_zakat_maal_saves_jenis_maal(): void
    {
        $user = $this->createMockUser();

        $imageContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.jpg';
        file_put_contents($tempFile, $imageContent);
        $uploadedFile = new UploadedFile($tempFile, 'bukti.jpg', 'image/jpeg', null, true);

        $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_maal',
            'nominal' => 500000,
            'tanggal' => '2026-09-01',
            'alamat' => 'Jl. Test',
            'bukti_transfer' => $uploadedFile,
        ]);

        $this->assertDatabaseHas('zakat', [
            'jenis' => 'maal',
            'nominal' => 500000,
        ]);

        @unlink($tempFile);
    }

    /** #80: Zakat Maal requires nominal */
    public function test_zakat_maal_requires_nominal(): void
    {
        $user = $this->createMockUser();

        $imageContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.jpg';
        file_put_contents($tempFile, $imageContent);
        $uploadedFile = new UploadedFile($tempFile, 'bukti.jpg', 'image/jpeg', null, true);

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_maal',
            // Missing nominal
            'tanggal' => '2026-09-01',
            'alamat' => 'Jl. Test',
            'bukti_transfer' => $uploadedFile,
        ]);

        $response->assertSessionHasErrors('nominal');

        @unlink($tempFile);
    }

    /**
     * Alur DUA-LANGKAH (#82): pengajuan transfer TIDAK lagi mewajibkan bukti.
     * Bukti diunggah pada langkah 2 (`/zakat/upload-bukti/{id}`) setelah jemaah
     * benar-benar transfer — jadi pengajuan tanpa bukti harus tetap berhasil dan
     * langsung membuat baris `transaksi_transfer` berstatus pending.
     */
    public function test_zakat_maal_pengajuan_tanpa_bukti_tetap_membuat_transaksi(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_maal',
            'nominal' => 500000,
            'tanggal' => '2026-09-01',
            'alamat' => 'Jl. Test',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('transaksi_transfer', [
            'jenis_pembayaran'  => 'zakat',
            'nominal'           => 500000,
            'status_verifikasi' => 'pending',
        ]);
    }

    /** #80: Infaq tetap bekerja seperti sebelumnya */
    public function test_infaq_still_works_as_before(): void
    {
        $user = $this->createMockUser();

        $imageContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.jpg';
        file_put_contents($tempFile, $imageContent);
        $uploadedFile = new UploadedFile($tempFile, 'bukti.jpg', 'image/jpeg', null, true);

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'infaq',
            'nominal' => 100000,
            'tanggal' => '2026-09-01',
            'alamat' => 'Jl. Test Infaq',
            'bukti_transfer' => $uploadedFile,
        ]);

        // Alur DUA-LANGKAH (#82): pengajuan diarahkan ke halaman instruksi
        // transfer (tanpa flash 'success' seperti alur satu-langkah dulu).
        $response->assertRedirect();

        // Infaq creates TransaksiTransfer
        $this->assertDatabaseHas('transaksi_transfer', [
            'jenis_pembayaran' => 'infak',
            'nominal' => 100000,
        ]);

        // Infaq does NOT create Zakat entry
        $this->assertDatabaseCount('zakat', 0);

        @unlink($tempFile);
    }

    /** #80: Infaq does NOT create zakat entry */
    public function test_infaq_does_not_create_zakat_entry(): void
    {
        $user = $this->createMockUser();

        $imageContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.jpg';
        file_put_contents($tempFile, $imageContent);
        $uploadedFile = new UploadedFile($tempFile, 'bukti.jpg', 'image/jpeg', null, true);

        $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'infaq',
            'nominal' => 50000,
            'tanggal' => '2026-09-01',
            'alamat' => 'Jl. Test',
            'bukti_transfer' => $uploadedFile,
        ]);

        $this->assertDatabaseCount('zakat', 0);

        @unlink($tempFile);
    }

    /** #80: tanggal tersimpan sesuai input */
    public function test_tanggal_is_saved_correctly(): void
    {
        $user = $this->createMockUser();

        $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 2.5,
            'tanggal' => '2026-08-15',
            'alamat' => 'Jl. Test',
        ]);

        $this->assertDatabaseHas('zakat', [
            'tanggal' => '2026-08-15',
        ]);
    }

    /** #80: future date ditolak */
    public function test_future_date_is_rejected(): void
    {
        $user = $this->createMockUser();
        $futureDate = now()->addDays(5)->format('Y-m-d');

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 2.5,
            'tanggal' => $futureDate,
            'alamat' => 'Jl. Test',
        ]);

        $response->assertSessionHasErrors('tanggal');
    }

    /** #80: berat_beras_kg tersimpan dengan benar */
    public function test_berat_beras_kg_is_stored_correctly(): void
    {
        $user = $this->createMockUser();

        $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 5.75,
            'tanggal' => '2026-09-01',
            'alamat' => 'Jl. Test',
        ]);

        $zakat = Zakat::where('jenis', 'fitrah')->first();
        $this->assertEquals(5.75, $zakat->berat_beras_kg);
    }

    /** #80: Zakat Maal berat_beras_kg is NULL */
    public function test_zakat_maal_berat_beras_is_null(): void
    {
        $user = $this->createMockUser();

        $imageContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.jpg';
        file_put_contents($tempFile, $imageContent);
        $uploadedFile = new UploadedFile($tempFile, 'bukti.jpg', 'image/jpeg', null, true);

        $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_maal',
            'nominal' => 1000000,
            'tanggal' => '2026-09-01',
            'alamat' => 'Jl. Test',
            'bukti_transfer' => $uploadedFile,
        ]);

        $zakat = Zakat::where('jenis', 'maal')->first();
        $this->assertNull($zakat->berat_beras_kg);

        @unlink($tempFile);
    }

    /** #80: Zakat Maal has transaksi_transfer_id */
    public function test_zakat_maal_has_transaksi_transfer_id(): void
    {
        $user = $this->createMockUser();

        $imageContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.jpg';
        file_put_contents($tempFile, $imageContent);
        $uploadedFile = new UploadedFile($tempFile, 'bukti.jpg', 'image/jpeg', null, true);

        $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_maal',
            'nominal' => 750000,
            'tanggal' => '2026-09-01',
            'alamat' => 'Jl. Test',
            'bukti_transfer' => $uploadedFile,
        ]);

        $zakat = Zakat::where('jenis', 'maal')->first();
        $this->assertNotNull($zakat->transaksi_transfer_id);

        // Verify the relation exists
        $transaksi = TransaksiTransfer::find($zakat->transaksi_transfer_id);
        $this->assertNotNull($transaksi);
        $this->assertEquals('zakat', $transaksi->jenis_pembayaran);

        @unlink($tempFile);
    }

    /** #80: Infaq requires nominal */
    public function test_infaq_requires_nominal(): void
    {
        $user = $this->createMockUser();

        $imageContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.jpg';
        file_put_contents($tempFile, $imageContent);
        $uploadedFile = new UploadedFile($tempFile, 'bukti.jpg', 'image/jpeg', null, true);

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'infaq',
            // Missing nominal
            'tanggal' => '2026-09-01',
            'alamat' => 'Jl. Test',
            'bukti_transfer' => $uploadedFile,
        ]);

        $response->assertSessionHasErrors('nominal');

        @unlink($tempFile);
    }

    /** #80: Tanggal is required for all jenis */
    public function test_tanggal_is_required(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 2.5,
            // Missing tanggal
            'alamat' => 'Jl. Test',
        ]);

        $response->assertSessionHasErrors('tanggal');
    }

    /** #86 FR-ZKT-07: Zakat Fitrah blocked outside period */
    public function test_zakat_fitrah_blocked_outside_period(): void
    {
        $user = $this->createMockUser();

        // Clear existing settings dan set periode to PAST (already ended)
        DB::table('settings')->where('key', 'LIKE', 'zakat_fitrah_periode_%')->delete();
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_mulai',
            'value' => '2026-01-01',
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_selesai',
            'value' => '2026-01-10',
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 2.5,
            'tanggal' => now()->format('Y-m-d'),
            'alamat' => 'Jl. Test',
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseCount('zakat', 0);
    }

    /** #86 FR-ZKT-07: Zakat Fitrah allowed during active period */
    public function test_zakat_fitrah_allowed_during_active_period(): void
    {
        $user = $this->createMockUser();

        // Period sudah active by default dari setUp(), tidak perlu set ulang

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 2.5,
            'tanggal' => now()->format('Y-m-d'),
            'alamat' => 'Jl. Test',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('zakat', [
            'jenis' => 'fitrah',
            'berat_beras_kg' => 2.5,
        ]);
    }

    /** #86: Current date controls access, not the submitted payment date */
    public function test_zakat_fitrah_blocked_when_today_is_after_period_even_for_old_payment_date(): void
    {
        $user = $this->createMockUser();
        $today = now();

        DB::table('settings')->where('key', 'LIKE', 'zakat_fitrah_periode_%')->delete();
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_mulai',
            'value' => $today->copy()->subDays(10)->format('Y-m-d'),
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_selesai',
            'value' => $today->copy()->subDay()->format('Y-m-d'),
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 2.5,
            'tanggal' => $today->copy()->subDays(5)->format('Y-m-d'),
            'alamat' => 'Jl. Test',
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseCount('zakat', 0);
    }

    /** #86 FR-ZKT-07: Zakat Fitrah blocked before period starts */
    public function test_zakat_fitrah_blocked_before_period_starts(): void
    {
        $user = $this->createMockUser();

        // Clear existing dan set periode to FUTURE (not started yet)
        DB::table('settings')->where('key', 'LIKE', 'zakat_fitrah_periode_%')->delete();
        $today = now();
        $mulai = $today->copy()->addDays(10)->format('Y-m-d');
        $selesai = $today->copy()->addDays(20)->format('Y-m-d');

        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_mulai',
            'value' => $mulai,
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_selesai',
            'value' => $selesai,
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 2.5,
            'tanggal' => $today->format('Y-m-d'),
            'alamat' => 'Jl. Test',
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseCount('zakat', 0);
    }

    /** #86 FR-ZKT-07: Zakat Fitrah blocked when settings empty */
    public function test_zakat_fitrah_blocked_when_settings_empty(): void
    {
        $user = $this->createMockUser();

        // Clear all settings = period INACTIVE
        DB::table('settings')->where('key', 'LIKE', 'zakat_fitrah_periode_%')->delete();

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 2.5,
            'tanggal' => now()->format('Y-m-d'),
            'alamat' => 'Jl. Test',
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseCount('zakat', 0);
    }

    /** #86 revisi 2026-09-16: periode Fitrah NONAKTIF tidak boleh memblokir Zakat Maal */
    public function test_zakat_maal_tetap_jalan_saat_periode_fitrah_nonaktif(): void
    {
        $user = $this->createMockUser();

        // Clear existing dan set periode to INACTIVE (past)
        DB::table('settings')->where('key', 'LIKE', 'zakat_fitrah_periode_%')->delete();
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_mulai',
            'value' => '2026-01-01',
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_selesai',
            'value' => '2026-01-10',
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);

        $imageContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.jpg';
        file_put_contents($tempFile, $imageContent);
        $uploadedFile = new UploadedFile($tempFile, 'bukti.jpg', 'image/jpeg', null, true);

        // Periode fitrah HANYA menggerbangi Zakat Fitrah. Maal tetap bisa diajukan
        // (dulu salah: gerbang global mematikan Maal & Infaq — lihat revisi C3).
        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_maal',
            'nominal' => 500000,
            'tanggal' => now()->format('Y-m-d'),
            'alamat' => 'Jl. Test',
            'bukti_transfer' => $uploadedFile,
        ]);

        $response->assertSessionDoesntHaveErrors('error');
        $this->assertDatabaseCount('zakat', 1);
        $this->assertDatabaseCount('transaksi_transfer', 1);

        @unlink($tempFile);
    }

    /** #86 revisi 2026-09-16: periode Fitrah NONAKTIF tidak boleh memblokir Infaq */
    public function test_infaq_tetap_jalan_saat_periode_fitrah_nonaktif(): void
    {
        $user = $this->createMockUser();

        // Clear existing dan set periode to INACTIVE
        DB::table('settings')->where('key', 'LIKE', 'zakat_fitrah_periode_%')->delete();
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_mulai',
            'value' => '2026-01-01',
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_selesai',
            'value' => '2026-01-10',
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);

        $imageContent = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.jpg';
        file_put_contents($tempFile, $imageContent);
        $uploadedFile = new UploadedFile($tempFile, 'bukti.jpg', 'image/jpeg', null, true);

        // Infaq tidak mengenal periode fitrah sama sekali.
        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'infaq',
            'nominal' => 100000,
            'tanggal' => now()->format('Y-m-d'),
            'alamat' => 'Jl. Test',
            'bukti_transfer' => $uploadedFile,
        ]);

        $response->assertSessionDoesntHaveErrors('error');
        $this->assertDatabaseCount('zakat', 0);
        $this->assertDatabaseCount('transaksi_transfer', 1);

        @unlink($tempFile);
    }

    /** #86 FR-ZKT-07: Zakat Fitrah ACTIVE on periode_mulai (start date inclusive) */
    public function test_zakat_fitrah_active_on_periode_mulai(): void
    {
        $user = $this->createMockUser();

        // Set test time to EXACTLY periode_mulai
        $testDate = now()->addDays(5);
        \Illuminate\Support\Facades\Date::setTestNow($testDate);

        // Clear existing dan set periode where today == periode_mulai
        DB::table('settings')->where('key', 'LIKE', 'zakat_fitrah_periode_%')->delete();
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_mulai',
            'value' => $testDate->format('Y-m-d'),
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_selesai',
            'value' => $testDate->copy()->addDays(10)->format('Y-m-d'),
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 2.5,
            'tanggal' => $testDate->format('Y-m-d'),
            'alamat' => 'Jl. Test',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('zakat', [
            'jenis' => 'fitrah',
            'berat_beras_kg' => 2.5,
        ]);

        \Illuminate\Support\Facades\Date::setTestNow(); // Reset
    }

    /** #86 FR-ZKT-07: Zakat Fitrah ACTIVE on periode_selesai (end date inclusive, full day) */
    public function test_zakat_fitrah_active_on_periode_selesai(): void
    {
        $user = $this->createMockUser();

        // Set test time to EXACTLY periode_selesai at 23:59:59
        $testDate = now()->addDays(15)->endOfDay();
        \Illuminate\Support\Facades\Date::setTestNow($testDate);

        // Clear existing dan set periode where today == periode_selesai
        DB::table('settings')->where('key', 'LIKE', 'zakat_fitrah_periode_%')->delete();
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_mulai',
            'value' => $testDate->copy()->subDays(10)->format('Y-m-d'),
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);
        DB::table('settings')->insert([
            'key' => 'zakat_fitrah_periode_selesai',
            'value' => $testDate->format('Y-m-d'),
            'category' => 'zakat_fitrah',
            'created_by' => 1,
        ]);

        $response = $this->actingAs($user)->post(route('zakat.store'), [
            'jenis' => 'zakat_fitrah',
            'berat_beras_kg' => 3.0,
            'tanggal' => $testDate->format('Y-m-d'),
            'alamat' => 'Jl. Test',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('zakat', [
            'jenis' => 'fitrah',
            'berat_beras_kg' => 3.0,
        ]);

        \Illuminate\Support\Facades\Date::setTestNow(); // Reset
    }
}
