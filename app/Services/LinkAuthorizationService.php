<?php

namespace App\Services;

use App\Models\User;

/**
 * Service untuk validasi otorisasi link berdasarkan role user.
 *
 * ATURAN SISTEM: Hanya user terdaftar dengan role 'super_admin' atau
 * 'marbot' yang dapat menerima magic link login. Nomor yang TIDAK
 * terdaftar di tabel users = jamaah → tidak butuh login; cukup akses
 * halaman publik (read-only).
 */
class LinkAuthorizationService
{
    /**
     * Daftar role yang diizinkan menerima link.
     */
    protected const AUTHORIZED_ROLES = ['super_admin', 'marbot'];

    /**
     * Cek apakah user berdasarkan nomor kontak diizinkan menerima link.
     *
     * @param  string  $kontak  Nomor kontak pengguna (format 08xxx atau 62xxx)
     * @return array{authorized: bool, user: ?User, role: ?string, message: string, wa_reply: string}
     */
    public function canAccessLink(string $kontak): array
    {
        // Normalise nomor: hapus karakter non-digit, ganti awalan 0 → 62
        $kontakNormalized = preg_replace('/\D/', '', $kontak);
        if (str_starts_with($kontakNormalized, '0')) {
            $kontakNormalized = '62' . substr($kontakNormalized, 1);
        }

        // Cari user berdasarkan kolom kontak (coba format 08xxx dan 62xxx)
        $kontakAlternatif = '0' . substr($kontakNormalized, 2); // 62xxx → 08xxx

        $user = User::where('kontak', $kontakNormalized)
                    ->orWhere('kontak', $kontakAlternatif)
                    ->orWhere('kontak', $kontak)
                    ->first();

        // User tidak ditemukan
        if (!$user) {
            return [
                'authorized' => false,
                'user'       => null,
                'role'       => null,
                'message'    => 'Nomor kontak tidak terdaftar dalam sistem DKM Hub.',
                'wa_reply'   => 'Maaf, nomor WhatsApp kamu belum terdaftar di sistem DKM Hub. Hubungi pengurus masjid untuk mendaftarkan nomor kamu.',
            ];
        }

        // User tidak aktif
        if (!$user->isAktif()) {
            return [
                'authorized' => false,
                'user'       => $user,
                'role'       => $user->role,
                'message'    => 'Akun user berstatus nonaktif.',
                'wa_reply'   => 'Akun kamu saat ini dinonaktifkan. Hubungi pengurus masjid untuk mengaktifkan kembali.',
            ];
        }

        // Cek role — hanya role tertentu yang diizinkan
        if (!in_array($user->role, self::AUTHORIZED_ROLES)) {
            return [
                'authorized' => false,
                'user'       => $user,
                'role'       => $user->role,
                'message'    => 'User tidak memiliki otorisasi untuk menerima link. Role saat ini: ' . $user->role,
                'wa_reply'   => 'Maaf, akun kamu tidak memiliki akses untuk menerima link. Fitur ini hanya tersedia untuk *Marbot* dan *Admin* masjid.',
            ];
        }

        // Authorized
        $roleName = $user->role === 'super_admin' ? 'Super Admin' : 'Marbot';

        return [
            'authorized' => true,
            'user'       => $user,
            'role'       => $user->role,
            'message'    => "User {$user->nama} terotorisasi sebagai {$roleName}.",
            'wa_reply'   => "Akses diizinkan. Kamu terverifikasi sebagai *{$roleName}*.",
        ];
    }

    /**
     * Cek apakah role tertentu diizinkan menerima link.
     *
     * @param  string  $role  Role yang dicek
     * @return bool
     */
    public function isRoleAuthorized(string $role): bool
    {
        return in_array($role, self::AUTHORIZED_ROLES);
    }

    /**
     * Dapatkan daftar role yang diizinkan.
     *
     * @return array<string>
     */
    public function getAuthorizedRoles(): array
    {
        return self::AUTHORIZED_ROLES;
    }
}
