<?php

namespace Database\Seeders;

use App\Models\Kurban;
use App\Models\KurbanKupon;
use App\Models\Mustahik;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DummyDataSeeder extends Seeder
{
    /**
     * Run the database seeds for sample kurban & mustahik data.
     */
    public function run(): void
    {
        // 1. Pastikan role dan user awal tersedia
        $this->call(RoleAndUserSeeder::class);

        $admin = User::where('kontak', '6281111111111')->first();
        $adminId = $admin ? $admin->id : 1;

        // 2. Seed Data Mustahik
        $mustahiks = [
            [
                'nama'        => 'Ahmad Dahlan',
                'kategori'    => 'fakir',
                'kontak'      => '6281234567890',
                'tanggungan'  => 4,
                'alamat'      => 'Jl. Masjid No. 12, RT 01 / RW 03',
                'status'      => 'terverifikasi',
                'created_by'  => $adminId,
            ],
            [
                'nama'        => 'Siti Rahma',
                'kategori'    => 'miskin',
                'kontak'      => '6281298765432',
                'tanggungan'  => 3,
                'alamat'      => 'Gang Melati No. 5, RT 02 / RW 03',
                'status'      => 'terverifikasi',
                'created_by'  => $adminId,
            ],
            [
                'nama'        => 'Pak Bambang',
                'kategori'    => 'miskin',
                'kontak'      => '6285711223344',
                'tanggungan'  => 5,
                'alamat'      => 'Jl. Mawar No. 8, RT 03 / RW 03',
                'status'      => 'terverifikasi',
                'created_by'  => $adminId,
            ],
            [
                'nama'        => 'Ibu Nurhayati',
                'kategori'    => 'dhuafa',
                'kontak'      => '6285899887766',
                'tanggungan'  => 2,
                'alamat'      => 'Jl. Kenanga No. 21, RT 01 / RW 04',
                'status'      => 'terverifikasi',
                'created_by'  => $adminId,
            ],
            [
                'nama'        => 'Ujang Supriadi',
                'kategori'    => 'dhuafa',
                'kontak'      => '6287700112233',
                'tanggungan'  => 3,
                'alamat'      => 'Komplek Masjid Baitul Muttaqin',
                'status'      => 'terverifikasi',
                'created_by'  => $adminId,
            ],
        ];

        foreach ($mustahiks as $m) {
            Mustahik::updateOrCreate(
                ['nama' => $m['nama'], 'kontak' => $m['kontak']],
                $m
            );
        }

        // 3. Seed Data Kurban
        $kurbans = [
            [
                'tracking_code'     => 'KRB-2026-084',
                'jenis_hewan'       => 'kambing',
                'tipe_paket'        => 'premium',
                'nominal'           => 3500000,
                'atas_nama'         => 'H. Abdullah & Keluarga',
                'opsi_daging'       => 'sepertiga',
                'status'            => 'penyembelihan',
                'waktu_pendaftaran' => Carbon::now()->subDays(2),
                'waktu_tiba'        => Carbon::now()->subHours(12),
                'waktu_sembelih'    => Carbon::now()->subHours(2),
                'created_by'        => $adminId,
            ],
            [
                'tracking_code'     => 'KRB-2026-101',
                'jenis_hewan'       => 'sapi',
                'tipe_paket'        => 'patungan',
                'nominal'           => 3200000,
                'atas_nama'         => 'Bpk. Fajar Ramadhan',
                'opsi_daging'       => 'paha',
                'status'            => 'tiba',
                'waktu_pendaftaran' => Carbon::now()->subDays(3),
                'waktu_tiba'        => Carbon::now()->subHours(6),
                'waktu_sembelih'    => null,
                'created_by'        => $adminId,
            ],
            [
                'tracking_code'     => 'KRB-2026-102',
                'jenis_hewan'       => 'sapi',
                'tipe_paket'        => 'utuh',
                'nominal'           => 22400000,
                'atas_nama'         => 'Keluarga Besar Alm. H. Sulaiman',
                'opsi_daging'       => 'diserahkan',
                'status'            => 'siap_diambil',
                'waktu_pendaftaran' => Carbon::now()->subDays(4),
                'waktu_tiba'        => Carbon::now()->subDays(1),
                'waktu_sembelih'    => Carbon::now()->subHours(5),
                'created_by'        => $adminId,
            ],
            [
                'tracking_code'     => 'KRB-2026-105',
                'jenis_hewan'       => 'kambing',
                'tipe_paket'        => 'standar',
                'nominal'           => 3000000,
                'atas_nama'         => 'Ibu Hj. Aminah',
                'opsi_daging'       => 'sepertiga',
                'status'            => 'pendaftaran',
                'waktu_pendaftaran' => Carbon::now()->subHours(8),
                'waktu_tiba'        => null,
                'waktu_sembelih'    => null,
                'created_by'        => $adminId,
            ],
        ];

        foreach ($kurbans as $k) {
            Kurban::updateOrCreate(
                ['tracking_code' => $k['tracking_code']],
                $k
            );
        }

        // 4. Seed Data Kupon Mustahik
        $allMustahiks = Mustahik::all();
        $sampleKurban = Kurban::first();

        foreach ($allMustahiks as $idx => $mst) {
            $code = 'KPN-KRB-' . str_pad($mst->id, 3, '0', STR_PAD_LEFT) . '-' . strtoupper(substr(md5($mst->nama), 0, 4));
            KurbanKupon::updateOrCreate(
                ['mustahik_id' => $mst->id],
                [
                    'kurban_id'   => $sampleKurban ? $sampleKurban->id : null,
                    'code'        => $code,
                    'expired_at'  => Carbon::now()->addDays(3),
                    'status'      => $idx === 0 ? 'digunakan' : 'aktif',
                    'sent_at'     => Carbon::now()->subHours(4),
                ]
            );
        }
    }
}
