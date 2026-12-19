<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\KategoriMustahik;
use App\Models\Mustahik;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MustahikFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('super_admin');

        // Setup isolated database tables
        Schema::dropIfExists('mustahik');
        Schema::dropIfExists('kategori_mustahik');

        // Create kategori_mustahik table
        Schema::create('kategori_mustahik', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->text('deskripsi')->nullable();
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });

        // Create mustahik table with new structure
        Schema::create('mustahik', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kupon', 20)->unique()->nullable();
            $table->string('nama', 150);
            $table->string('kategori', 50)->default('fakir'); // legacy field
            $table->unsignedBigInteger('kategori_mustahik_id');
            $table->string('kontak', 30)->nullable();
            $table->integer('tanggungan')->default(1); // legacy field
            $table->text('alamat')->nullable();
            $table->string('status', 50)->default('terverifikasi');
            $table->enum('status_penerimaan_kupon', ['belum_terima', 'sudah_terima', 'menunggu_verifikasi'])->default('belum_terima');
            $table->unsignedBigInteger('created_by')->nullable();

            $table->foreign('kategori_mustahik_id')
                ->references('id')
                ->on('kategori_mustahik')
                ->onDelete('restrict');
        });

        // Seed default categories
        DB::table('kategori_mustahik')->insert([
            ['nama' => 'Fakir', 'deskripsi' => 'Kategori fakir', 'status' => 'aktif', 'created_at' => now(), 'updated_at' => now()],
            ['nama' => 'Miskin', 'deskripsi' => 'Kategori miskin', 'status' => 'aktif', 'created_at' => now(), 'updated_at' => now()],
            ['nama' => 'Organisasi', 'deskripsi' => 'Kategori organisasi', 'status' => 'nonaktif', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('mustahik');
        Schema::dropIfExists('kategori_mustahik');

        parent::tearDown();
    }

    protected function createMockUser(): User
    {
        $user = User::factory()->create([
            'nama'   => 'Test Admin',
            'role'   => 'super_admin',
            'status' => 'aktif',
        ]);
        $user->assignRole('super_admin');

        return $user;
    }

    public function test_mustahik_page_can_be_displayed(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->get(route('admin.mustahik.index'));

        $response->assertOk();
        $response->assertViewIs('admin.kurban.mustahik');
        $response->assertViewHas('daftarMustahik');
        $response->assertViewHas('kategoriAktif');
    }

    public function test_mustahik_can_be_created_with_dynamic_category(): void
    {
        $user = $this->createMockUser();
        $kategoriFakir = KategoriMustahik::where('nama', 'Fakir')->first();

        $response = $this->actingAs($user)->post(route('admin.mustahik.store'), [
            'nama' => 'Test Penerima',
            'kategori_mustahik_id' => $kategoriFakir->id,
            'kontak' => '081234567890',
            'alamat' => 'Jl. Test No. 123',
            'status_penerimaan_kupon' => 'belum_terima',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('mustahik', [
            'nama' => 'Test Penerima',
            'kategori_mustahik_id' => $kategoriFakir->id,
            'status_penerimaan_kupon' => 'belum_terima',
        ]);
    }

    public function test_kode_kupon_is_auto_generated(): void
    {
        $user = $this->createMockUser();
        $kategoriFakir = KategoriMustahik::where('nama', 'Fakir')->first();

        $response = $this->actingAs($user)->post(route('admin.mustahik.store'), [
            'nama' => 'Test Auto Kupon',
            'kategori_mustahik_id' => $kategoriFakir->id,
            'alamat' => 'Jl. Test',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $mustahik = Mustahik::where('nama', 'Test Auto Kupon')->first();

        $this->assertNotNull($mustahik);
        $this->assertNotNull($mustahik->kode_kupon);
        $this->assertStringStartsWith('MST-', $mustahik->kode_kupon);
    }

    public function test_two_mustahik_get_different_kode_kupon(): void
    {
        $user = $this->createMockUser();
        $kategoriFakir = KategoriMustahik::where('nama', 'Fakir')->first();

        $response1 = $this->actingAs($user)->post(route('admin.mustahik.store'), [
            'nama' => 'Penerima 1',
            'kategori_mustahik_id' => $kategoriFakir->id,
            'alamat' => 'Alamat 1',
        ]);

        $response1->assertRedirect();
        $response1->assertSessionHas('success');

        $response2 = $this->actingAs($user)->post(route('admin.mustahik.store'), [
            'nama' => 'Penerima 2',
            'kategori_mustahik_id' => $kategoriFakir->id,
            'alamat' => 'Alamat 2',
        ]);

        $response2->assertRedirect();
        $response2->assertSessionHas('success');

        $mustahik1 = Mustahik::where('nama', 'Penerima 1')->first();
        $mustahik2 = Mustahik::where('nama', 'Penerima 2')->first();

        $this->assertNotNull($mustahik1);
        $this->assertNotNull($mustahik2);
        $this->assertNotEquals($mustahik1->kode_kupon, $mustahik2->kode_kupon);
    }

    public function test_mustahik_cannot_be_created_with_inactive_category(): void
    {
        $user = $this->createMockUser();
        $kategoriNonaktif = KategoriMustahik::where('status', 'nonaktif')->first();

        $response = $this->actingAs($user)->post(route('admin.mustahik.store'), [
            'nama' => 'Test Invalid Category',
            'kategori_mustahik_id' => $kategoriNonaktif->id,
            'alamat' => 'Jl. Test',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('kategori_mustahik_id');

        $this->assertDatabaseMissing('mustahik', [
            'nama' => 'Test Invalid Category',
        ]);
    }

    public function test_only_active_kategori_shown_in_form(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->get(route('admin.mustahik.index'));

        $response->assertOk();
        $kategoriAktif = $response->viewData('kategoriAktif');

        $this->assertNotNull($kategoriAktif);
        $this->assertGreaterThan(0, $kategoriAktif->count());

        foreach ($kategoriAktif as $kategori) {
            $this->assertEquals('aktif', $kategori->status);
        }
    }

    public function test_mustahik_can_be_updated(): void
    {
        $user = $this->createMockUser();
        $kategoriFakir = KategoriMustahik::where('nama', 'Fakir')->first();
        $kategoriMiskin = KategoriMustahik::where('nama', 'Miskin')->first();

        $mustahik = Mustahik::create([
            'kode_kupon' => 'MST-TEST01',
            'nama' => 'Original Name',
            'kategori_mustahik_id' => $kategoriFakir->id,
            'alamat' => 'Original Address',
            'status' => 'menunggu',
            'status_penerimaan_kupon' => 'belum_terima',
            'created_by' => 1,
        ]);

        $response = $this->actingAs($user)->put(route('admin.mustahik.update', $mustahik->id), [
            'nama' => 'Updated Name',
            'kategori_mustahik_id' => $kategoriMiskin->id,
            'alamat' => 'Updated Address',
            'status' => 'terverifikasi',
            'status_penerimaan_kupon' => 'sudah_terima',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('mustahik', [
            'id' => $mustahik->id,
            'nama' => 'Updated Name',
            'kategori_mustahik_id' => $kategoriMiskin->id,
            'status_penerimaan_kupon' => 'sudah_terima',
        ]);
    }

    public function test_mustahik_can_be_deleted(): void
    {
        $user = $this->createMockUser();
        $kategoriFakir = KategoriMustahik::where('nama', 'Fakir')->first();

        $mustahik = Mustahik::create([
            'kode_kupon' => 'MST-DEL001',
            'nama' => 'To Be Deleted',
            'kategori_mustahik_id' => $kategoriFakir->id,
            'alamat' => 'Test Address',
            'status' => 'terverifikasi',
            'created_by' => 1,
        ]);

        $response = $this->actingAs($user)->delete(route('admin.mustahik.destroy', $mustahik->id));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('mustahik', [
            'id' => $mustahik->id,
        ]);
    }

    public function test_status_penerimaan_kupon_is_saved(): void
    {
        $user = $this->createMockUser();
        $kategoriFakir = KategoriMustahik::where('nama', 'Fakir')->first();

        $response = $this->actingAs($user)->post(route('admin.mustahik.store'), [
            'nama' => 'Test Status Kupon',
            'kategori_mustahik_id' => $kategoriFakir->id,
            'alamat' => 'Jl. Test',
            'status_penerimaan_kupon' => 'sudah_terima',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('mustahik', [
            'nama' => 'Test Status Kupon',
            'status_penerimaan_kupon' => 'sudah_terima',
        ]);
    }

    public function test_cetak_kupon_page_can_be_displayed(): void
    {
        $user = $this->createMockUser();
        $kategoriFakir = KategoriMustahik::where('nama', 'Fakir')->first();

        $mustahik = Mustahik::create([
            'kode_kupon' => 'MST-PRINT1',
            'nama' => 'Test Print',
            'kategori_mustahik_id' => $kategoriFakir->id,
            'alamat' => 'Test Address',
            'status' => 'terverifikasi',
            'created_by' => 1,
        ]);

        $response = $this->actingAs($user)->get(route('admin.mustahik.cetak-kupon', $mustahik->id));

        $response->assertOk();
        $response->assertViewIs('admin.kurban.cetak-kupon');
        $response->assertViewHas('mustahik');
        $response->assertSee($mustahik->kode_kupon);
        $response->assertSee($mustahik->nama);
    }

    public function test_cetak_kupon_contains_actual_barcode_svg(): void
    {
        $user = $this->createMockUser();
        $kategoriFakir = KategoriMustahik::where('nama', 'Fakir')->first();

        $mustahik = Mustahik::create([
            'kode_kupon' => 'MST-BARCODE',
            'nama' => 'Test Barcode',
            'kategori_mustahik_id' => $kategoriFakir->id,
            'alamat' => 'Test Address',
            'status' => 'terverifikasi',
            'created_by' => 1,
        ]);

        $response = $this->actingAs($user)->get(route('admin.mustahik.cetak-kupon', $mustahik->id));

        $response->assertOk();
        $response->assertViewHas('barcodeSvg');

        // Verify barcode SVG is actual Code 39, not placeholder
        $barcodeSvg = $response->viewData('barcodeSvg');
        $this->assertStringContainsString('<svg', $barcodeSvg);
        $this->assertStringContainsString('<rect', $barcodeSvg);
        $this->assertStringContainsString('MST-BARCODE', $barcodeSvg);

        // Verify it's not the old placeholder pattern
        $this->assertStringNotContainsString('viewBox="0 0 100 100"', $barcodeSvg);
    }

    public function test_kategori_with_mustahik_cannot_be_deleted(): void
    {
        $user = $this->createMockUser();
        $kategoriFakir = KategoriMustahik::where('nama', 'Fakir')->first();

        // Create mustahik using this category
        Mustahik::create([
            'kode_kupon' => 'MST-TEST02',
            'nama' => 'Test Protected',
            'kategori_mustahik_id' => $kategoriFakir->id,
            'alamat' => 'Test Address',
            'status' => 'terverifikasi',
            'created_by' => 1,
        ]);

        $response = $this->actingAs($user)->delete(route('admin.kategori-mustahik.destroy', $kategoriFakir));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertDatabaseHas('kategori_mustahik', [
            'id' => $kategoriFakir->id,
        ]);
    }

    /**
     * 2026-09-22: form mustahik kini MEMAKAI field `tanggungan` (sebelumnya dianggap
     * legacy). Tes lama `test_field_tanggungan_not_used_in_form` sudah tidak relevan,
     * jadi diganti menjadi tes bahwa field itu memang ada di form dan nilainya tersimpan.
     */
    public function test_field_tanggungan_dipakai_di_form_dan_tersimpan(): void
    {
        $user = $this->createMockUser();

        $this->actingAs($user)
            ->get(route('admin.mustahik.index'))
            ->assertStatus(200)
            ->assertSee('name="tanggungan"', false);

        $kategoriFakir = KategoriMustahik::where('nama', 'Fakir')->first();

        $this->actingAs($user)->post(route('admin.mustahik.store'), [
            'nama'                    => 'Penerima Tanggungan',
            'kategori_mustahik_id'    => $kategoriFakir->id,
            'alamat'                  => 'Blok Tanggungan 3',
            'tanggungan'              => 4,
            'status_penerimaan_kupon' => 'belum_terima',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('mustahik', [
            'nama'       => 'Penerima Tanggungan',
            'tanggungan' => 4,
        ]);
    }

    public function test_relasi_kategori_mustahik_works(): void
    {
        $user = $this->createMockUser();
        $kategoriFakir = KategoriMustahik::where('nama', 'Fakir')->first();

        $mustahik = Mustahik::create([
            'kode_kupon' => 'MST-REL001',
            'nama' => 'Test Relasi',
            'kategori_mustahik_id' => $kategoriFakir->id,
            'alamat' => 'Test Address',
            'status' => 'terverifikasi',
            'created_by' => 1,
        ]);

        // Test relasi Eloquent
        $this->assertNotNull($mustahik->kategoriMustahik);
        $this->assertEquals('Fakir', $mustahik->kategoriMustahik->nama);
        $this->assertEquals($kategoriFakir->id, $mustahik->kategoriMustahik->id);
    }

    public function test_admin_mustahik_uses_admin_sidebar_layout_and_admin_form_actions(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->get(route('admin.mustahik.index'));

        $response->assertOk();
        $response->assertSee('Admin Panel');
        $response->assertSee(route('admin.mustahik.store'));
        $response->assertDontSee('marbot@dkmhub.com');
    }
}
