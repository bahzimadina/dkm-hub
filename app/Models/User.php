<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * Kolom password di database menggunakan nama 'password_hash'.
     * Override agar Laravel Auth menggunakan kolom tersebut.
     */
    protected $authPasswordName = 'password_hash';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'kontak',
        'role',
        'password_hash',
        'status',
        'api_key',
        'foto_profil',
    ];


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password_hash',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
        ];
    }

    /**
     * Override getAuthPassword untuk kolom password_hash.
     */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    /**
     * Cek apakah user memiliki role tertentu berdasarkan kolom 'role' native.
     * (Metode helper tambahan, bukan Spatie)
     */
    public function hasNativeRole(string $role): bool
    {
        return $this->role === $role;
    }

    /**
     * Cek apakah user berstatus aktif.
     */
    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }

    /**
     * Tentukan alamat redirect dashboard setelah login berhasil, berdasarkan
     * role native (kolom `role`). Dipakai BERSAMA oleh jalur magic-link/OTP
     * (MasjidApiController::buatLinkLoginUntuk) dan jalur login password
     * (Auth\LoginController::login) supaya aturan redirect cukup satu tempat.
     */
    public function dashboardRedirectPath(): string
    {
        return match ($this->role) {
            'super_admin' => '/admin/dashboard',
            default       => '/posko',
        };
    }

    /**
     * URL publik foto profil (null jika belum pernah diunggah, supaya
     * tampilan bisa fallback ke inisial nama).
     */
    public function getFotoProfilUrlAttribute(): ?string
    {
        return $this->foto_profil ? asset('storage/'.$this->foto_profil) : null;
    }
}
