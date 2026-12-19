<?php

namespace Tests\Feature;

use App\Models\Kurban;
use App\Models\KurbanKupon;
use App\Models\Mustahik;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KurbanCouponTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Mustahik $mustahik1;
    protected Mustahik $mustahik2;
    protected Mustahik $mustahik3;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'nama'          => 'Admin Kurban',
            'kontak'        => '6281122334455',
            'role'          => 'super_admin',
            'password_hash' => bcrypt('password'),
            'status'        => 'aktif',
            'api_key'       => 'dkm_kurban_test_key_123',
        ]);

        // F1 (2026-09-29): jalur kupon kurban kini ber-gerbang `kas.write.admin`
        // yang memeriksa role Spatie super_admin pada nomor pengirim.
        Role::findOrCreate('super_admin');
        $this->user->assignRole('super_admin');

        $this->mustahik1 = Mustahik::create([
            'nama'       => 'Pak Budi',
            'kategori'   => 'fakir',
            'kontak'     => '6281234567890',
            'tanggungan' => 4,
            'alamat'     => 'Jl. Mawar No. 1',
            'status'     => 'terverifikasi',
            'created_by' => $this->user->id,
        ]);

        $this->mustahik2 = Mustahik::create([
            'nama'       => 'Ibu Siti',
            'kategori'   => 'miskin',
            'kontak'     => '6289876543210',
            'tanggungan' => 2,
            'alamat'     => 'Jl. Melati No. 2',
            'status'     => 'terverifikasi',
            'created_by' => $this->user->id,
        ]);

        $this->mustahik3 = Mustahik::create([
            'nama'       => 'Pak Joko (Menunggu)',
            'kategori'   => 'dhuafa',
            'kontak'     => '628555666777',
            'tanggungan' => 1,
            'alamat'     => 'Jl. Anggrek No. 3',
            'status'     => 'menunggu', // bukan terverifikasi
            'created_by' => $this->user->id,
        ]);
    }

    /**
     * F1 (2026-09-29): endpoint kupon kurban kini ber-gerbang `kas.write.admin`
     * (X-Admin-Key + X-Caller-Kontak super_admin terdaftar). Helper ini meniru
     * pemanggil resmi (panel admin / bot MCP).
     */
    protected function headersAdmin(): array
    {
        return [
            'X-Admin-Key'     => (string) config('services.kas_admin_key'),
            'X-Caller-Kontak' => $this->user->kontak,
        ];
    }

    protected function buatKurbanDenganBerat(float $beratKg = 50): Kurban
    {
        return Kurban::create([
            'tracking_code'     => 'KRB-' . date('Y') . '-' . strtoupper(Str::random(6)),
            'jenis_hewan'       => 'sapi',
            'tipe_paket'        => 'patungan',
            'nominal'           => 3500000,
            'atas_nama'         => 'Keluarga Budi',
            'opsi_daging'       => 'sepertiga',
            'status'            => 'tiba',
            'berat_bersih'      => $beratKg,
            'created_by'        => $this->user->id,
        ]);
    }

    /**
     * Test distribusi kupon: membuat 1 kupon per mustahik terverifikasi.
     */
    public function test_distribute_coupons_creates_one_per_verified_mustahik(): void
    {
        $response = $this->withHeaders($this->headersAdmin())->postJson('/api/v1/masjid/kurban/distribute-coupons', [
            'kurban_data' => [
                'jenis_hewan' => 'sapi',
                'tipe_paket'  => 'patungan',
                'nominal'     => 3500000,
                'atas_nama'   => 'Keluarga Budi',
                'opsi_daging' => 'sepertiga',
                'berat_bersih' => 50, // kg — syarat distribusi (jatah per mustahik)
            ],
            'masa_berlaku_hari' => 5,
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'kurban',
                    'total_mustahik',
                    'total_kupon',
                    'expired_at',
                    'kupon_list',
                    'whatsapp_broadcast',
                ]
            ])
            ->assertJson([
                'status' => 'success',
                'data'   => [
                    'total_mustahik' => 2, // hanya yang terverifikasi
                    'total_kupon'    => 2,
                ]
            ]);

        // Verifikasi di database
        $this->assertDatabaseCount('kurban', 1);
        $this->assertDatabaseCount('kurban_kupon', 2);

        // Verifikasi penerima kupon di DB
        $this->assertDatabaseHas('kurban_kupon', [
            'mustahik_id' => $this->mustahik1->id,
            'status'      => 'aktif',
        ]);
        $this->assertDatabaseHas('kurban_kupon', [
            'mustahik_id' => $this->mustahik2->id,
            'status'      => 'aktif',
        ]);
    }

    /**
     * Test uniqueness: setiap kupon yang dibuat memiliki kode unik dan tidak duplikat.
     */
    public function test_coupon_codes_are_unique(): void
    {
        $kurban = $this->buatKurbanDenganBerat();
        $response = $this->withHeaders($this->headersAdmin())->postJson('/api/v1/masjid/kurban/distribute-coupons', [
            'kurban_id' => $kurban->id,
            'masa_berlaku_hari' => 3,
        ]);

        $response->assertStatus(200);

        $kupons = KurbanKupon::all();
        $this->assertCount(2, $kupons);

        $code1 = $kupons[0]->code;
        $code2 = $kupons[1]->code;

        $this->assertNotEmpty($code1);
        $this->assertNotEmpty($code2);
        $this->assertNotEquals($code1, $code2);
        $this->assertStringStartsWith('KPN-KRB-', $code1);
    }

    /**
     * Test expiry date: kupon memiliki masa berlaku sesuai konfigurasi input.
     */
    public function test_coupon_has_expiry_date(): void
    {
        $now = Carbon::now();
        Carbon::setTestNow($now);

        $kurban = $this->buatKurbanDenganBerat();
        $response = $this->withHeaders($this->headersAdmin())->postJson('/api/v1/masjid/kurban/distribute-coupons', [
            'kurban_id' => $kurban->id,
            'masa_berlaku_hari' => 7,
        ]);

        $response->assertStatus(200);

        $kupon = KurbanKupon::first();
        $this->assertNotNull($kupon->expired_at);
        $this->assertEquals($now->copy()->addDays(7)->toDateTimeString(), $kupon->expired_at->toDateTimeString());
        $this->assertFalse($kupon->isExpired());

        Carbon::setTestNow(); // reset
    }

    /**
     * Test hangus otomatis: kupon yang expired_at < now() otomatis dianggap dan diubah menjadi hangus.
     */
    public function test_expired_coupon_is_marked_hangus_automatically(): void
    {
        $pastDate = Carbon::now()->subDays(2);

        $kupon = KurbanKupon::create([
            'mustahik_id' => $this->mustahik1->id,
            'code'        => 'KPN-KRB-TEST-EXPIRED',
            'expired_at'  => $pastDate,
            'status'      => 'aktif',
        ]);

        // Request validasi kupon
        $response = $this->postJson('/api/v1/masjid/kurban/validate-coupon', [
            'code' => 'KPN-KRB-TEST-EXPIRED',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'status'        => 'error',
                'valid'         => false,
                'coupon_status' => 'hangus',
            ]);

        // Verifikasi status kupon di DB telah terupdate ke 'hangus'
        $kupon->refresh();
        $this->assertEquals('hangus', $kupon->status);
    }

    /**
     * Test validasi kupon aktif berhasil.
     */
    public function test_validate_active_coupon_succeeds(): void
    {
        $futureDate = Carbon::now()->addDays(3);

        $kupon = KurbanKupon::create([
            'mustahik_id' => $this->mustahik1->id,
            'code'        => 'KPN-KRB-TEST-ACTIVE',
            'expired_at'  => $futureDate,
            'status'      => 'aktif',
        ]);

        $response = $this->postJson('/api/v1/masjid/kurban/validate-coupon', [
            'code' => 'KPN-KRB-TEST-ACTIVE',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status'        => 'success',
                'valid'         => true,
                'coupon_status' => 'aktif',
                'data'          => [
                    'code'     => 'KPN-KRB-TEST-ACTIVE',
                    'mustahik' => [
                        'nama'   => 'Pak Budi',
                        'kontak' => '6281234567890',
                    ]
                ]
            ]);
    }

    /**
     * Test validasi kupon yang tidak ada di sistem menghasilkan 404.
     */
    public function test_validate_nonexistent_coupon_returns_404(): void
    {
        $response = $this->postJson('/api/v1/masjid/kurban/validate-coupon', [
            'code' => 'KPN-NONEXISTENT-999',
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'status' => 'error',
                'valid'  => false,
            ]);
    }

    /**
     * Test penukaran kupon (redeem): kupon berhasil ditandai digunakan dan tidak bisa ditukar 2x.
     */
    public function test_redeem_coupon_marks_status_as_digunakan(): void
    {
        $kupon = KurbanKupon::create([
            'mustahik_id' => $this->mustahik1->id,
            'code'        => 'KPN-KRB-TEST-REDEEM',
            'expired_at'  => Carbon::now()->addDays(2),
            'status'      => 'aktif',
            'berat_daging_gram' => 5000,
        ]);

        // Penukaran pertama
        $response1 = $this->actingAs($this->user)->postJson('/posko/scanner/redeem', [
            'code' => 'KPN-KRB-TEST-REDEEM',
        ]);

        $response1->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        $kupon->refresh();
        $this->assertEquals('digunakan', $kupon->status);

        // Penukaran kedua (harus gagal)
        $response2 = $this->actingAs($this->user)->postJson('/posko/scanner/redeem', [
            'code' => 'KPN-KRB-TEST-REDEEM',
        ]);

        $response2->assertStatus(422)
            ->assertJson([
                'status' => 'error',
            ]);
    }

    /**
     * Test integrasi WhatsApp broadcast: format pesan mencakup nomor mustahik dari DB.
     */
    public function test_whatsapp_broadcast_uses_database_contacts_without_hardcoding(): void
    {
        $kurban = $this->buatKurbanDenganBerat();
        $response = $this->withHeaders($this->headersAdmin())->postJson('/api/v1/masjid/kurban/distribute-coupons', [
            'kurban_id' => $kurban->id,
            'masa_berlaku_hari' => 4,
        ]);

        $response->assertStatus(200);

        $broadcast = $response->json('data.whatsapp_broadcast');
        $this->assertCount(2, $broadcast);

        // Penerima 1: Pak Budi
        $this->assertEquals($this->mustahik1->kontak, $broadcast[0]['kontak']);
        $this->assertEquals('Pak Budi', $broadcast[0]['nama']);
        $this->assertStringContainsString($broadcast[0]['kupon_code'], $broadcast[0]['wa_reply']);
        $this->assertStringContainsString('Pak Budi', $broadcast[0]['wa_reply']);

        // Penerima 2: Ibu Siti
        $this->assertEquals($this->mustahik2->kontak, $broadcast[1]['kontak']);
        $this->assertEquals('Ibu Siti', $broadcast[1]['nama']);
        $this->assertStringContainsString($broadcast[1]['kupon_code'], $broadcast[1]['wa_reply']);
        $this->assertStringContainsString('Ibu Siti', $broadcast[1]['wa_reply']);
    }

    /**
     * Test anti-duplicate: request berulang tidak membuat kupon ganda per mustahik.
     */
    public function test_duplicate_requests_do_not_create_duplicate_active_coupons(): void
    {
        // Request pertama
        $kurban = $this->buatKurbanDenganBerat();
        $res1 = $this->withHeaders($this->headersAdmin())->postJson('/api/v1/masjid/kurban/distribute-coupons', [
            'kurban_id' => $kurban->id,
            'masa_berlaku_hari' => 7,
        ]);
        $res1->assertStatus(200);

        $totalKuponAwal = KurbanKupon::count();
        $this->assertEquals(2, $totalKuponAwal);

        // Request kedua tanpa force_regenerate → idempoten (kupon sama dipakai)
        $res2 = $this->withHeaders($this->headersAdmin())->postJson('/api/v1/masjid/kurban/distribute-coupons', [
            'kurban_id' => $kurban->id,
            'masa_berlaku_hari' => 7,
        ]);
        $res2->assertStatus(200);

        // Jumlah kupon tetap sama (idempoten)
        $this->assertEquals(2, KurbanKupon::count());
    }

    /**
     * Test filter status pada get coupons endpoint.
     */
    public function test_get_coupons_endpoint_lists_all_coupons(): void
    {
        KurbanKupon::create([
            'mustahik_id' => $this->mustahik1->id,
            'code'        => 'KPN-LIST-1',
            'expired_at'  => Carbon::now()->addDays(2),
            'status'      => 'aktif',
        ]);

        KurbanKupon::create([
            'mustahik_id' => $this->mustahik2->id,
            'code'        => 'KPN-LIST-2',
            'expired_at'  => Carbon::now()->subDays(1),
            'status'      => 'aktif', // akan auto-hangus saat di-query
        ]);

        $response = $this->withHeaders($this->headersAdmin())->getJson('/api/v1/masjid/kurban/coupons');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'total'  => 2,
            ]);
    }

    /**
     * Test endpoint rekap/summary kurban mengembalikan data statistik dan wa_reply.
     */
    public function test_get_kurban_summary_endpoint_returns_comprehensive_stats(): void
    {
        Kurban::create([
            'tracking_code'     => 'KRB-2026-TEST',
            'jenis_hewan'       => 'kambing',
            'tipe_paket'        => 'premium',
            'nominal'           => 3500000,
            'atas_nama'         => 'Hamba Allah',
            'opsi_daging'       => 'sepertiga',
            'status'            => 'pendaftaran',
            'waktu_pendaftaran' => Carbon::now(),
            'created_by'        => $this->user->id,
        ]);

        KurbanKupon::create([
            'mustahik_id' => $this->mustahik1->id,
            'code'        => 'KPN-SUMMARY-1',
            'expired_at'  => Carbon::now()->addDays(2),
            'status'      => 'aktif',
        ]);

        KurbanKupon::create([
            'mustahik_id' => $this->mustahik2->id,
            'code'        => 'KPN-SUMMARY-2',
            'expired_at'  => Carbon::now()->addDays(2),
            'status'      => 'digunakan',
        ]);

        $response = $this->getJson('/api/v1/masjid/kurban/summary');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'hewan' => [
                        'total_hewan',
                        'sapi',
                        'kambing',
                        'total_dana',
                        'total_dana_rp',
                    ],
                    'daging' => [
                        'total_hewan',
                        'total_daging_karkas_kg',
                        'total_hak_pekurban_kg',
                        'total_daging_mustahik_kg',
                        'total_mustahik_jiwa',
                        'jatah_per_poin_gram',
                    ],
                    'mustahik' => [
                        'total_kk',
                        'total_tanggungan',
                    ],
                    'kupon' => [
                        'total_kupon',
                        'aktif',
                        'digunakan',
                        'hangus',
                        'persentase_pengambilan',
                    ],
                ],
                'wa_reply',
            ])
            ->assertJson([
                'status' => 'success',
                'data'   => [
                    'hewan' => [
                        'total_hewan' => 1,
                        'kambing'     => 1,
                    ],
                    'kupon' => [
                        'total_kupon' => 2,
                        'aktif'       => 1,
                        'digunakan'   => 1,
                    ]
                ]
            ]);

        $this->assertNotEmpty($response->json('wa_reply'));
        $this->assertStringContainsString('REKAPITULASI PROGRAM KURBAN', $response->json('wa_reply'));
    }
}
