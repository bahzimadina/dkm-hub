<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\TransaksiTransfer;
use App\Models\KasDompet;
use App\Models\Zakat;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PaymentRequestFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Setup isolated database tables
        Schema::dropIfExists('zakat');
        Schema::dropIfExists('transaksi_transfer');
        Schema::dropIfExists('kas_dompet');

        // Create transaksi_transfer table
        Schema::create('transaksi_transfer', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis_pembayaran', ['zakat', 'infak', 'kurban']);
            $table->decimal('nominal', 15, 2);
            $table->char('kode_unik', 3);
            $table->string('rekening_tujuan', 100);
            $table->dateTime('waktu_transaksi')->nullable();
            $table->string('nomor_referensi', 100)->unique()->nullable();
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
            $table->date('tanggal');
            $table->unsignedBigInteger('transaksi_transfer_id')->nullable();
            $table->unsignedBigInteger('created_by');
        });

        // Create kas_dompet table
        Schema::create('kas_dompet', function (Blueprint $table) {
            $table->id();
            $table->string('nama_dompet', 100);
            $table->enum('tipe_akun', ['kas', 'rekening']);
            $table->string('nomor_rekening', 50)->nullable();
            $table->string('atas_nama', 150)->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Seed test rekening DKM
        KasDompet::insert([
            'nama_dompet' => 'Rekening DKM Test',
            'tipe_akun' => 'rekening',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Masjid DKM Hub',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // FR-ZKT-07: gerbang periode Zakat Fitrah membaca tabel `settings`.
        // Tanpa tabel ini seluruh pengajuan publik gagal (500). Buat + set
        // periode AKTIF agar alur two-step benar-benar teruji.
        Schema::dropIfExists('settings');
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value');
            $table->string('category', 50)->default('general');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->index('category');
        });

        $now = now();
        DB::table('settings')->insert([
            [
                'key' => 'zakat_fitrah_periode_mulai',
                'value' => $now->copy()->subYear()->toDateString(),
                'category' => 'zakat',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'zakat_fitrah_periode_selesai',
                'value' => $now->copy()->addYear()->toDateString(),
                'category' => 'zakat',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('zakat');
        Schema::dropIfExists('transaksi_transfer');
        Schema::dropIfExists('kas_dompet');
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

    /** #82 Step 1: User can create payment request */
    public function test_user_can_create_payment_request(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->post(route('zakat.payment-request'), [
            'jenis' => 'zakat_maal',
            'nominal' => 500000,
            'tanggal' => '2026-09-03',
            'alamat' => 'Jl. Test No. 1',
        ]);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('transaksi_transfer', [
            'nominal' => 500000,
            'status_verifikasi' => 'pending',
        ]);
    }

    /** #82: Payment request generates kode unik */
    public function test_payment_request_generates_kode_unik(): void
    {
        $user = $this->createMockUser();

        $this->actingAs($user)->post(route('zakat.payment-request'), [
            'jenis' => 'zakat_maal',
            'nominal' => 500000,
            'tanggal' => '2026-09-03',
            'alamat' => 'Jl. Test',
        ]);

        $transaksi = TransaksiTransfer::latest()->first();
        $this->assertNotNull($transaksi->kode_unik);
        $this->assertEquals(3, strlen($transaksi->kode_unik));
        $this->assertMatchesRegularExpression('/^\d{3}$/', $transaksi->kode_unik);
    }

    /** #82: Payment request saves with null bukti */
    public function test_payment_request_saves_with_null_bukti(): void
    {
        $user = $this->createMockUser();

        $this->actingAs($user)->post(route('zakat.payment-request'), [
            'jenis' => 'infaq',
            'nominal' => 100000,
            'tanggal' => '2026-09-03',
            'alamat' => 'Jl. Test',
        ]);

        $transaksi = TransaksiTransfer::latest()->first();
        $this->assertNull($transaksi->bukti_transfer_url);
        $this->assertNull($transaksi->waktu_transaksi);
        $this->assertNull($transaksi->nomor_referensi);
    }

    /** #82: Payment request uses rekening from kas_dompet */
    public function test_payment_request_uses_rekening_from_kas_dompet(): void
    {
        $user = $this->createMockUser();

        $this->actingAs($user)->post(route('zakat.payment-request'), [
            'jenis' => 'zakat_maal',
            'nominal' => 500000,
            'tanggal' => '2026-09-03',
            'alamat' => 'Jl. Test',
        ]);

        $transaksi = TransaksiTransfer::latest()->first();
        $this->assertStringContainsString('REKENING DKM TEST', strtoupper($transaksi->rekening_tujuan));
    }

    /** #82: Payment request tetap jalan via fallback config saat dompet rekening nonaktif */ 
    public function test_payment_request_fallback_config_saat_rekening_dompet_nonaktif(): void
    {
        // Nonaktifkan semua dompet rekening → sistem memakai config/masjid.php
        KasDompet::where('tipe_akun', 'rekening')->update(['is_active' => false]);

        $user = $this->createMockUser();

        $this->actingAs($user)->post(route('zakat.payment-request'), [
            'jenis' => 'zakat_maal',
            'nominal' => 500000,
            'tanggal' => '2026-09-03',
            'alamat' => 'Jl. Test',
        ])->assertSessionHasNoErrors('error');

        $transaksi = TransaksiTransfer::latest()->first();
        $this->assertStringContainsString('7743543577', $transaksi->rekening_tujuan);

        // Restore
        KasDompet::where('tipe_akun', 'rekening')->update(['is_active' => true]);
    }

    /** #82: Nominal final computed correctly */
    public function test_nominal_final_computed_correctly(): void
    {
        $user = $this->createMockUser();

        $this->actingAs($user)->post(route('zakat.payment-request'), [
            'jenis' => 'zakat_maal',
            'nominal' => 500000,
            'tanggal' => '2026-09-03',
            'alamat' => 'Jl. Test',
        ]);

        $transaksi = TransaksiTransfer::latest()->first();
        // Skema baru: nominal yang ditransfer = PAS nominal pengajuan
        // (kode unik bukan tambahan nominal).
        $this->assertEquals(500000, $transaksi->nominal_final);
    }
}
