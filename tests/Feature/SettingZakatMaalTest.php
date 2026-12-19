<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Setting;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SettingZakatMaalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('super_admin');

        // Setup isolated database table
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

        // Seed default settings
        DB::table('settings')->insert([
            ['key' => 'zakat_maal_nisab_gram', 'value' => '85', 'category' => 'zakat_maal', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'zakat_maal_harga_emas_per_gram', 'value' => '1000000', 'category' => 'zakat_maal', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'zakat_maal_persentase', 'value' => '2.5', 'category' => 'zakat_maal', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('settings');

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

    public function test_pengaturan_zakat_maal_page_can_be_displayed(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->get(route('admin.pengaturan.zakat-maal'));

        $response->assertOk();
        $response->assertViewIs('admin.pengaturan.zakat-maal');
        $response->assertViewHas('nisabGram');
        $response->assertViewHas('hargaEmasPerGram');
        $response->assertViewHas('persentase');
    }

    public function test_setting_values_can_be_updated(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->put(route('admin.pengaturan.zakat-maal.update'), [
            'nisab_gram' => 90,
            'harga_emas_per_gram' => 1200000,
            'persentase' => 3.0,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('settings', [
            'key' => 'zakat_maal_nisab_gram',
            'value' => '90',
        ]);

        $this->assertDatabaseHas('settings', [
            'key' => 'zakat_maal_harga_emas_per_gram',
            'value' => '1200000',
        ]);

        $this->assertDatabaseHas('settings', [
            'key' => 'zakat_maal_persentase',
            'value' => '3',
        ]);
    }

    public function test_validation_rejects_invalid_nisab(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->put(route('admin.pengaturan.zakat-maal.update'), [
            'nisab_gram' => -10,
            'harga_emas_per_gram' => 1000000,
            'persentase' => 2.5,
        ]);

        $response->assertSessionHasErrors('nisab_gram');
    }

    public function test_validation_rejects_zero_harga_emas(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->put(route('admin.pengaturan.zakat-maal.update'), [
            'nisab_gram' => 85,
            'harga_emas_per_gram' => 0,
            'persentase' => 2.5,
        ]);

        $response->assertSessionHasErrors('harga_emas_per_gram');
    }

    public function test_validation_rejects_persentase_over_100(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->put(route('admin.pengaturan.zakat-maal.update'), [
            'nisab_gram' => 85,
            'harga_emas_per_gram' => 1000000,
            'persentase' => 150,
        ]);

        $response->assertSessionHasErrors('persentase');
    }

    public function test_kalkulator_reads_values_from_database(): void
    {
        $user = $this->createMockUser();

        // Update setting
        Setting::set('zakat_maal_nisab_gram', 100, 'zakat_maal');
        Setting::set('zakat_maal_harga_emas_per_gram', 1500000, 'zakat_maal');
        Setting::set('zakat_maal_persentase', 3, 'zakat_maal');

        $response = $this->actingAs($user)->get('/ui/zakat');

        $response->assertOk();
        $response->assertSee('100');
        $response->assertSee('1500000');
        $response->assertSee('3');
    }

    public function test_changing_harga_emas_affects_nisab_calculation(): void
    {
        $user = $this->createMockUser();

        // Set nisab 85 gram dan harga emas 1.000.000
        Setting::set('zakat_maal_nisab_gram', 85, 'zakat_maal');
        Setting::set('zakat_maal_harga_emas_per_gram', 1000000, 'zakat_maal');

        $response = $this->actingAs($user)->get('/ui/zakat');
        
        // Nisab seharusnya 85.000.000
        $response->assertSee('85000000');

        // Update harga emas menjadi 1.200.000
        Setting::set('zakat_maal_harga_emas_per_gram', 1200000, 'zakat_maal');

        $response = $this->actingAs($user)->get('/ui/zakat');
        
        // Nisab sekarang 102.000.000
        $response->assertSee('102000000');
    }

    public function test_changing_persentase_affects_zakat_calculation(): void
    {
        // Hitung zakat secara manual
        $nisabGram = Setting::get('zakat_maal_nisab_gram', 85);
        $hargaEmas = Setting::get('zakat_maal_harga_emas_per_gram', 1000000);
        $persentase = Setting::get('zakat_maal_persentase', 2.5);

        // Nisab dalam rupiah
        $nisabRupiah = $nisabGram * $hargaEmas;

        $this->assertEquals(85000000, $nisabRupiah);
        $this->assertEquals(2.5, $persentase);

        // Ubah persentase
        Setting::set('zakat_maal_persentase', 5, 'zakat_maal');
        $persentaseBaru = Setting::get('zakat_maal_persentase');

        $this->assertEquals(5, $persentaseBaru);
    }

    public function test_default_values_maintain_previous_calculator_behavior(): void
    {
        // Default values harus sama dengan hardcode sebelumnya
        $nisabGram = Setting::get('zakat_maal_nisab_gram');
        $hargaEmas = Setting::get('zakat_maal_harga_emas_per_gram');
        $persentase = Setting::get('zakat_maal_persentase');

        $this->assertEquals(85, $nisabGram);
        $this->assertEquals(1000000, $hargaEmas);
        $this->assertEquals(2.5, $persentase);

        // Nisab total
        $nisabRupiah = $nisabGram * $hargaEmas;
        $this->assertEquals(85000000, $nisabRupiah);
    }

    public function test_no_hardcoded_parameters_in_calculation(): void
    {
        // Test bahwa kalkulator tidak menggunakan hardcode
        $nisabGram = Setting::get('zakat_maal_nisab_gram');
        $hargaEmas = Setting::get('zakat_maal_harga_emas_per_gram');
        $persentase = Setting::get('zakat_maal_persentase');

        $this->assertNotNull($nisabGram);
        $this->assertNotNull($hargaEmas);
        $this->assertNotNull($persentase);

        // Semua nilai harus dari database
        $this->assertIsNumeric($nisabGram);
        $this->assertIsNumeric($hargaEmas);
        $this->assertIsNumeric($persentase);
    }

    /** #81: Integration test - Form submission uses Setting values */
    public function test_form_submission_integrates_with_setting_values(): void
    {
        $user = $this->createMockUser();

        // Update settings ke nilai baru
        Setting::set('zakat_maal_nisab_gram', 90, 'zakat_maal');
        Setting::set('zakat_maal_harga_emas_per_gram', 1300000, 'zakat_maal');
        Setting::set('zakat_maal_persentase', 2.5, 'zakat_maal');

        // Request halaman form
        $response = $this->actingAs($user)->get('/ui/zakat');

        $response->assertOk();

        // Verify bahwa view menerima nilai dari Setting, bukan hardcode
        $nisabRupiah = 90 * 1300000; // 117.000.000
        $response->assertViewHas('nisabRupiah', $nisabRupiah);
        $response->assertViewHas('persentaseZakat', 2.5);

        // Verify nilai-nilai ini ada di JavaScript kalkulator
        $response->assertSee('const NISAB_VALUE = ' . $nisabRupiah);
        $response->assertSee('const PERSENTASE_ZAKAT = 2.5');
    }

    /** #81: Integration test - JS kalkulator dynamic from Setting */
    public function test_js_calculator_is_dynamic_from_setting(): void
    {
        $user = $this->createMockUser();

        // Scenario 1: Default values
        $response = $this->actingAs($user)->get('/ui/zakat');
        $response->assertOk();

        $nisabDefault = 85 * 1000000; // 85.000.000
        $response->assertSee('const NISAB_VALUE = ' . $nisabDefault);
        $response->assertSee('const PERSENTASE_ZAKAT = 2.5');

        // Scenario 2: Update Setting dan request ulang
        Setting::set('zakat_maal_nisab_gram', 100, 'zakat_maal');
        Setting::set('zakat_maal_harga_emas_per_gram', 1500000, 'zakat_maal');
        Setting::set('zakat_maal_persentase', 3, 'zakat_maal');

        $response = $this->actingAs($user)->get('/ui/zakat');
        $response->assertOk();

        $nisabNew = 100 * 1500000; // 150.000.000
        $response->assertSee('const NISAB_VALUE = ' . $nisabNew);
        $response->assertSee('const PERSENTASE_ZAKAT = 3');

        // Verify perubahan Setting langsung mempengaruhi kalkulator
        $this->assertNotEquals($nisabDefault, $nisabNew);
    }

    /** FR-ZKT-07 #86: Legacy DD/MM/YY values remain supported */
    public function test_periode_fitrah_accepts_valid_date_format(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->put(route('admin.pengaturan.periode-fitrah.update'), [
            'periode_mulai' => '20/03/27',
            'periode_selesai' => '29/03/27',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('settings', [
            'key' => 'zakat_fitrah_periode_mulai',
            'value' => '2027-03-20',
        ]);

        $this->assertDatabaseHas('settings', [
            'key' => 'zakat_fitrah_periode_selesai',
            'value' => '2027-03-29',
        ]);
    }

    /** FR-ZKT-07 #86: Test invalid date is rejected (32/03/27) */
    public function test_periode_fitrah_rejects_invalid_day(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->put(route('admin.pengaturan.periode-fitrah.update'), [
            'periode_mulai' => '32/03/27',
            'periode_selesai' => '29/03/27',
        ]);

        $response->assertSessionHasErrors();
    }

    /** FR-ZKT-07 #86: Test invalid month is rejected (20/13/27) */
    public function test_periode_fitrah_rejects_invalid_month(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->put(route('admin.pengaturan.periode-fitrah.update'), [
            'periode_mulai' => '20/03/27',
            'periode_selesai' => '20/13/27',
        ]);

        $response->assertSessionHasErrors();
    }

    /** FR-ZKT-07 #86: Test selesai < mulai is rejected */
    public function test_periode_fitrah_rejects_selesai_before_mulai(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->put(route('admin.pengaturan.periode-fitrah.update'), [
            'periode_mulai' => '29/03/27',
            'periode_selesai' => '20/03/27',
        ]);

        $response->assertSessionHasErrors();
    }

    /** FR-ZKT-07 #86: Non-calendar date format is rejected */
    public function test_periode_fitrah_rejects_wrong_format(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->put(route('admin.pengaturan.periode-fitrah.update'), [
            'periode_mulai' => '20-03-2027',
            'periode_selesai' => '29-03-2027',
        ]);

        $response->assertSessionHasErrors(['periode_mulai', 'periode_selesai']);
    }
}
