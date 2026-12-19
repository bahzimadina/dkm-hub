<?php

namespace Database\Seeders;

use App\Models\KasDompet;
use Illuminate\Database\Seeder;

class KasDompetAlHikmahSeeder extends Seeder
{
    /**
     * Seed 8 dompet/rekening kas standar Al-Hikmah ke database DKM Hub.
     */
    public function run(): void
    {
        $dompetDefs = [
            [
                'nama_dompet'    => 'Kas Utama (Tunai)',
                'tipe_akun'      => 'tunai',
                'nomor_rekening' => null,
                'atas_nama'      => 'Kas Masjid Al-Hikmah PCV',
                'keterangan'     => 'Kas Tunai / Offline resmi masjid (Al-Hikmah CASH/OFFLINE)',
                'is_active'      => true,
            ],
            [
                'nama_dompet'    => 'Bank Mandiri (Operasional DKM)',
                'tipe_akun'      => 'rekening',
                'nomor_rekening' => '1320566336633',
                'atas_nama'      => 'Masjid Al-Hikmah PCV',
                'keterangan'     => 'Rekening operasional DKM Bank Mandiri',
                'is_active'      => true,
            ],
            [
                'nama_dompet'    => '(BSI) MASJID AL HIKMAH PCV',
                'tipe_akun'      => 'rekening',
                'nomor_rekening' => '1990009917',
                'atas_nama'      => 'Masjid Al-Hikmah PCV',
                'keterangan'     => 'Rekening BSI Masjid Al-Hikmah PCV (Rekening Utama)',
                'is_active'      => true,
            ],
            [
                'nama_dompet'    => '(BSI) AL HIKMAH PCV MASJID',
                'tipe_akun'      => 'rekening',
                'nomor_rekening' => '7743543577',
                'atas_nama'      => 'Masjid Al-Hikmah PCV',
                'keterangan'     => 'Rekening BSI Al-Hikmah PCV Masjid (Payment & ZIS)',
                'is_active'      => true,
            ],
            [
                'nama_dompet'    => 'SEABANK (Pembangunan / Konstruksi)',
                'tipe_akun'      => 'rekening',
                'nomor_rekening' => '901110038690',
                'atas_nama'      => 'Margodemaz Putra Kusuma',
                'keterangan'     => 'Tabungan khusus pembangunan dan konstruksi masjid',
                'is_active'      => true,
            ],
            [
                'nama_dompet'    => 'Dompet Kurban',
                'tipe_akun'      => 'rekening',
                'nomor_rekening' => null,
                'atas_nama'      => 'DKM Al-Hikmah',
                'keterangan'     => 'Wadah penampungan dana ibadah kurban',
                'is_active'      => true,
            ],
            [
                'nama_dompet'    => 'Dompet Zakat & Infak',
                'tipe_akun'      => 'rekening',
                'nomor_rekening' => null,
                'atas_nama'      => 'DKM Al-Hikmah',
                'keterangan'     => 'Wadah penampungan dan penyaluran dana ZIS & Kencleng',
                'is_active'      => true,
            ],
            [
                'nama_dompet'    => 'Dompet Ramadhan',
                'tipe_akun'      => 'rekening',
                'nomor_rekening' => null,
                'atas_nama'      => 'DKM Al-Hikmah',
                'keterangan'     => 'Wadah anggaran & kegiatan program Ramadhan (Santunan & Ibadah)',
                'is_active'      => true,
            ],
        ];

        foreach ($dompetDefs as $def) {
            $query = KasDompet::query();
            if (!empty($def['nomor_rekening'])) {
                $dompet = $query->where('nomor_rekening', $def['nomor_rekening'])->first();
            } else {
                $dompet = $query->where('nama_dompet', $def['nama_dompet'])->first();
            }

            if ($dompet) {
                $dompet->update($def);
            } else {
                KasDompet::create($def);
            }
        }
    }
}
