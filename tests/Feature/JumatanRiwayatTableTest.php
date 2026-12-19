<?php

namespace Tests\Feature;

use App\Models\InfakJumat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JumatanRiwayatTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_riwayat_infak_table_displays_kas_tunai_otomatis_correctly(): void
    {
        Role::findOrCreate('super_admin');
        $admin = User::create([
            'nama' => 'Admin Infak Test',
            'kontak' => '628119999888',
            'role' => 'super_admin',
            'password_hash' => bcrypt('password'),
        ])->assignRole('super_admin');

        // Create an automated infak record where jumlah_tunai is 0 but kas_tunai_otomatis has value
        InfakJumat::create([
            'tanggal' => '2026-09-11',
            'jumlah_tunai' => 0,
            'jumlah_transfer' => 0,
            'kas_tunai_otomatis' => 480000,
            'sumber' => 'otomatis',
        ]);

        InfakJumat::create([
            'tanggal' => '2026-09-04',
            'jumlah_tunai' => 100000,
            'jumlah_transfer' => 50000,
            'kas_tunai_otomatis' => 200000,
            'sumber' => 'manual',
        ]);

        $response = $this->actingAs($admin)->get('/admin/jumatan');

        $response->assertOk();
        // Row 1 (2026-09-11): Total should be 480.000, not 0
        $response->assertSee('480.000');
        // Row 2 (2026-09-04): Total should be 350.000 (100k + 200k + 50k)
        $response->assertSee('350.000');
    }
}
