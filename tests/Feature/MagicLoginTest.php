<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MagicLoginTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Create a test user matching our database structure
        $this->user = User::create([
            'nama' => 'Ahmad Test',
            'kontak' => '628123456789',
            'role' => 'marbot',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
            'api_key' => 'dkm_testkey1234567890abcdef'
        ]);
    }

    /**
     * Test successful magic link and OTP generation.
     */
    public function test_can_request_magic_login_link(): void
    {
        $response = $this->withHeaders([
            'X-Admin-Key'     => config('services.kas_admin_key'),
            'X-Caller-Kontak' => '628123456789',
        ])->postJson('/api/v1/masjid/request-login', [
            'kontak' => '628123456789'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'magic_link',
                'otp',
                'wa_reply'
            ])
            ->assertJson([
                'status' => 'success'
            ]);

        $this->assertNotNull(Cache::get('magic_otp_' . $this->user->id));
        $this->assertEquals($response->json('otp'), Cache::get('magic_otp_' . $this->user->id));
    }

    /**
     * Test magic link request fails for unregistered contact.
     */
    public function test_cannot_request_magic_link_for_unregistered_contact(): void
    {
        $response = $this->withHeaders([
            'X-Admin-Key'     => config('services.kas_admin_key'),
            'X-Caller-Kontak' => '628999999999',
        ])->postJson('/api/v1/masjid/request-login', [
            'kontak' => '628999999999'
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'status' => 'error',
                'message' => 'Nomor kontak tidak terdaftar dalam sistem DKM Hub.'
            ]);
    }

    /**
     * Test magic link access loads the OTP verification view.
     */
    public function test_magic_link_access_loads_verification_view(): void
    {
        $magicUrl = URL::temporarySignedRoute(
            'login.magic',
            now()->addMinutes(15),
            ['api_key' => $this->user->api_key]
        );

        $response = $this->get($magicUrl);

        $response->assertStatus(200);
        $response->assertViewIs('auth.verify_magic');
    }

    /**
     * Test magic link access fails with invalid or tampered signature.
     */
    public function test_magic_link_fails_with_invalid_signature(): void
    {
        $magicUrl = URL::temporarySignedRoute(
            'login.magic',
            now()->addMinutes(15),
            ['api_key' => $this->user->api_key]
        );

        // Tamper with the URL
        $tamperedUrl = $magicUrl . 'tampered';

        $response = $this->get($tamperedUrl);

        $response->assertStatus(403);
    }

    /**
     * Test successful login with correct OTP.
     */
    public function test_can_login_with_correct_otp(): void
    {
        $otp = '5678';
        Cache::put('magic_otp_' . $this->user->id, $otp, now()->addMinutes(15));

        // Create a signed verification route
        $verifyUrl = URL::temporarySignedRoute(
            'login.magic.verify',
            now()->addMinutes(15),
            ['api_key' => $this->user->api_key]
        );

        $response = $this->post($verifyUrl, [
            'api_key' => $this->user->api_key,
            'otp' => $otp
        ]);

        $response->assertRedirect('/posko');
        $this->assertAuthenticatedAs($this->user);
        $this->assertNull(Cache::get('magic_otp_' . $this->user->id)); // OTP destroyed on success
    }

    /**
     * Test login fails with incorrect OTP.
     */
    public function test_cannot_login_with_incorrect_otp(): void
    {
        $otp = '5678';
        Cache::put('magic_otp_' . $this->user->id, $otp, now()->addMinutes(15));

        $verifyUrl = URL::temporarySignedRoute(
            'login.magic.verify',
            now()->addMinutes(15),
            ['api_key' => $this->user->api_key]
        );

        $response = $this->from($verifyUrl)->post($verifyUrl, [
            'api_key' => $this->user->api_key,
            'otp' => '9999' // Incorrect OTP
        ]);

        $response->assertRedirect($verifyUrl);
        $response->assertSessionHas('error');
        $this->assertGuest();
        $this->assertEquals($otp, Cache::get('magic_otp_' . $this->user->id)); // OTP still exists
    }

    /**
     * Test super admin login redirects straight to the admin dashboard.
     */
    public function test_super_admin_login_redirects_to_admin_dashboard(): void
    {
        Role::findOrCreate('super_admin');

        $admin = User::create([
            'nama' => 'Admin Utama',
            'kontak' => '628814507348',
            'role' => 'super_admin',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
            'api_key' => 'dkm_adminkey111111111111'
        ]);
        $admin->assignRole('super_admin');

        $otp = '4321';
        Cache::put('magic_otp_' . $admin->id, $otp, now()->addMinutes(15));

        $verifyUrl = URL::temporarySignedRoute(
            'login.magic.verify',
            now()->addMinutes(15),
            ['api_key' => $admin->api_key]
        );

        $response = $this->post($verifyUrl, [
            'api_key' => $admin->api_key,
            'otp' => $otp
        ]);

        // Langsung ke dashboard admin, bukan /users
        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    /**
     * Test api_key NULL tidak menggagalkan pembuatan magic link (auto-generate).
     */
    public function test_magic_link_auto_generates_api_key_saat_null(): void
    {
        $userNoKey = User::create([
            'nama' => 'User Tanpa Key',
            'kontak' => '628812345678',
            'role' => 'marbot',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
            'api_key' => null,
        ]);

        $response = $this->withHeaders([
            'X-Admin-Key'     => config('services.kas_admin_key'),
            'X-Caller-Kontak' => '628812345678',
        ])->postJson('/api/v1/masjid/request-login', [
            'kontak' => '628812345678'
        ]);

        $response->assertStatus(200)->assertJson(['status' => 'success']);

        $this->assertNotNull($userNoKey->fresh()->api_key);
        $this->assertStringContainsString('api_key=', $response->json('magic_link'));
        $this->assertEquals('/posko', $response->json('redirect_to'));
    }

    /**
     * Test response redirect_to super admin = /admin/dashboard.
     */
    public function test_request_login_redirect_to_admin_dashboard_untuk_super_admin(): void
    {
        $admin = User::create([
            'nama' => 'Admin Request',
            'kontak' => '628812345679',
            'role' => 'super_admin',
            'password_hash' => bcrypt('secret123'),
            'status' => 'aktif',
            'api_key' => 'dkm_adminkey222222222222'
        ]);

        $response = $this->withHeaders([
            'X-Admin-Key'     => config('services.kas_admin_key'),
            'X-Caller-Kontak' => '628812345679',
        ])->postJson('/api/v1/masjid/request-login', [
            'kontak' => '628812345679'
        ]);

        $response->assertStatus(200)
            ->assertJson(['status' => 'success'])
            ->assertJsonPath('redirect_to', '/admin/dashboard');
    }

    /**
     * Test OTP admin TIDAK bisa diambil saat caller-nya nomor lain (anti-bocor).
     */
    public function test_request_login_body_dan_header_kontak_harus_sama(): void
    {
        // Minta OTP admin (body) tapi header menunjukkan pengirim lain → 403
        $response = $this->withHeaders([
            'X-Admin-Key'     => config('services.kas_admin_key'),
            'X-Caller-Kontak' => '6288220604831',
        ])->postJson('/api/v1/masjid/request-login', [
            'kontak' => '628814507348'
        ]);

        $response->assertStatus(403)
                 ->assertJson(['status' => 'error']);

        // Tanpa header X-Caller-Kontak sama sekali → 403
        $response = $this->withHeaders(['X-Admin-Key' => config('services.kas_admin_key')])
            ->postJson('/api/v1/masjid/request-login', [
                'kontak' => '628814507348'
            ]);

        $response->assertStatus(403);
    }
}
