<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Penyeragaman parameter zakat dengan data sumber SAHABAT (2026-09-21):
 *   fitrahRate 42.500/jiwa · fitrahRiceWeight 2,5 kg · fidyahRate 45.000/hari ·
 *   zakatFitrahPrice 45.000 (= 2,5 kg beras → Rp 18.000/kg).
 * Sekaligus memastikan kadar zakat maal 2,5% dan nisab 85 gram emas.
 */
class ParameterZakatTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        Role::findOrCreate('super_admin');

        return User::create([
            'nama'          => 'Admin Zakat',
            'kontak'        => '628999000222',
            'role'          => 'super_admin',
            'password_hash' => bcrypt('secret'),
        ])->assignRole('super_admin');
    }

    public function test_parameter_zakat_tersimpan_dari_form_pengaturan(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.pengaturan.sistem.update'), [
            'nama_masjid'            => 'Masjid Al-Hikmah PCV',
            'alokasi_sapi'           => 7,
            'alokasi_kambing'        => 1,
            'estimasi_kambing_biasa' => 1.0,
            'estimasi_kambing_premium' => 1.2,
            'estimasi_sapi_patungan' => 7.0,
            'estimasi_sapi_perorangan' => 1.0,
            'sepertiga_persen'       => 33.3,
            'paha_cap_kg'            => 3.0,
            'harga_beras'            => 18000,
            'zakat_fitrah_per_jiwa'  => 42500,
            'zakat_fitrah_beras_kg'  => 2.5,
            'zakat_fidyah_per_hari'  => 45000,
        ])->assertRedirect();

        $this->assertSame('42500', (string) Setting::get('zakat_fitrah_per_jiwa'));
        $this->assertSame('2.5', (string) Setting::get('zakat_fitrah_beras_kg'));
        $this->assertSame('45000', (string) Setting::get('zakat_fidyah_per_hari'));
        $this->assertSame('18000', (string) Setting::get('harga_beras_per_kg'));
    }

    public function test_halaman_pengaturan_menampilkan_field_parameter_zakat(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.pengaturan.sistem'))
            ->assertStatus(200)
            ->assertSee('Nilai Fitrah per Jiwa')
            ->assertSee('Berat Beras Fitrah per Jiwa')
            ->assertSee('Fidyah per Hari');
    }

    public function test_form_zakat_publik_menampilkan_acuan_fitrah_dari_setting(): void
    {
        Setting::set('zakat_fitrah_per_jiwa', 42500, 'zakat_fitrah', 1);
        Setting::set('zakat_fitrah_beras_kg', 2.5, 'zakat_fitrah', 1);
        Setting::set('harga_beras_per_kg', 18000, 'zakat_fitrah', 1);

        $this->get(route('zakat.create'))
            ->assertStatus(200)
            ->assertSee('42.500')
            ->assertSee('45.000', false);   // setara 2,5 kg × 18.000
    }

    public function test_jawaban_bot_zakat_memakai_parameter_terbaru(): void
    {
        Setting::set('zakat_maal_nisab_gram', 85, 'zakat_maal', 1);
        Setting::set('zakat_maal_harga_emas_per_gram', 2500000, 'zakat_maal', 1);
        Setting::set('zakat_maal_persentase', 2.5, 'zakat_maal', 1);
        Setting::set('zakat_fitrah_per_jiwa', 42500, 'zakat_fitrah', 1);
        Setting::set('zakat_fitrah_beras_kg', 2.5, 'zakat_fitrah', 1);
        Setting::set('zakat_fidyah_per_hari', 45000, 'zakat_fitrah', 1);

        $service = app(\App\Services\FaqService::class);
        $method = new \ReflectionMethod($service, 'jawabZakatInfo');
        $method->setAccessible(true);
        $teks = $method->invoke($service);

        $this->assertStringContainsString('85 gram emas', $teks);
        $this->assertStringContainsString('2,5%', $teks);
        $this->assertStringContainsString('42.500', $teks);
        $this->assertStringContainsString('45.000', $teks);
        $this->assertStringContainsString('2,5 kg', $teks);
    }
}
