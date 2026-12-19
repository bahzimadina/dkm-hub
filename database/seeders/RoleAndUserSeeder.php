<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class RoleAndUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Create or locate roles
        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $marbotRole = Role::firstOrCreate(['name' => 'marbot', 'guard_name' => 'web']);

        // Create default super_admin user
        $superAdmin = User::updateOrCreate(
            ['kontak' => '6281111111111'],
            [
                'nama'          => 'Super Admin DKM Hub',
                'role'          => 'super_admin',
                'password_hash' => Hash::make('password'),
                'status'        => 'aktif',
            ]
        );
        $superAdmin->syncRoles([$superAdminRole]);

        // Akun MARBOT DEMO — sengaja NONAKTIF (Fase 1 bersih-bersih 2026-09-21):
        // akun contoh tidak boleh aktif di sistem produksi karena dapat dipakai
        // login siapa pun yang tahu nomornya. Aktifkan manual hanya bila perlu.
        $marbot = User::updateOrCreate(
            ['kontak' => '6282222222222'],
            [
                'nama'          => 'Marbot DKM Hub',
                'role'          => 'marbot',
                'password_hash' => Hash::make('password'),
                'status'        => 'nonaktif',
            ]
        );
        $marbot->syncRoles([$marbotRole]);
    }
}
