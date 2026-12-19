<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Jalur login KEDUA berbasis kontak + password, TERPISAH TOTAL dari jalur
 * magic-link/OTP WhatsApp yang sudah ada (lihat
 * Api\MasjidApiController::loginViaLink/verifyMagicOtp). Dibuat untuk pihak
 * eksternal (mis. pembimbing proyek) yang tidak bisa menerima OTP via bot WA.
 *
 * Reusable untuk SEMUA role (super_admin & marbot) yang akunnya punya
 * `password_hash` sengaja di-set lewat tool `dkm_pengguna` — bukan fitur yang
 * dibatasi ke satu akun tertentu.
 */
class LoginController extends Controller
{
    /**
     * Tampilkan form login password.
     *
     * Route: GET /login
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect(Auth::user()->dashboardRedirectPath());
        }

        return view('auth.login');
    }

    /**
     * Proses login kontak + password.
     *
     * Route: POST /login  [middleware: throttle:5,1]
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'kontak'   => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Pesan error generik: TIDAK membedakan "kontak tidak ada" vs
        // "password salah" (anti user-enumeration) — sama persis dengan
        // perilaku jalur magic-link yang tidak membocorkan alasan spesifik
        // ke pengunjung yang belum terautentikasi.
        $gagal = fn () => back()
            ->withErrors(['kontak' => 'Kontak atau password salah.'])
            ->onlyInput('kontak');

        if (! Auth::attempt($credentials)) {
            return $gagal();
        }

        /** @var User $user */
        $user = Auth::user();

        // Akun nonaktif tetap ditolak walau password benar — pola sama
        // persis dengan loginViaLink() di jalur magic-link.
        if (! $user->isAktif()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $gagal();
        }

        $request->session()->regenerate();

        return redirect($user->dashboardRedirectPath())
            ->with('success', "Selamat datang, {$user->nama}! Login berhasil.");
    }
}
