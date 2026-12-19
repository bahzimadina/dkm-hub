<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ApiAndRbacTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test success response format.
     */
    public function test_api_success_response_format(): void
    {
        $response = $this->getJson('/api/test-success');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'app_name',
                    'version',
                    'environment',
                    'scope'
                ]
            ])
            ->assertJson([
                'status' => true,
                'message' => 'API success response demonstrated successfully.'
            ]);
    }

    /**
     * Test error response format.
     */
    public function test_api_error_response_format(): void
    {
        $response = $this->getJson('/api/test-error');

        $response->assertStatus(422)
            ->assertJsonStructure([
                'status',
                'message',
                'data',
                'errors' => [
                    'email',
                    'password'
                ]
            ])
            ->assertJson([
                'status' => false,
                'message' => 'Validation failed.',
                'data' => null
            ]);
    }

    /**
     * Test middleware restrictions for guest.
     */
    public function test_role_middleware_restricts_guests(): void
    {
        $response = $this->getJson('/api/admin-only');
        $response->assertStatus(403);
    }

    /**
     * Test middleware permission granted for super_admin on /api/admin-only.
     */
    public function test_role_middleware_allows_super_admin(): void
    {
        $superAdminRole = Role::create(['name' => 'super_admin']);
        // RoleMiddleware hanya membaca kolom NATIVE users.role, sedangkan
        // UserFactory memakai randomElement(['super_admin','marbot']) → tes ini
        // kadang LULUS kadang GAGAL. Perbaikan 2026-09-28: set eksplisit.
        $user = User::factory()->create(['role' => 'super_admin']);
        $user->assignRole($superAdminRole);

        $response = $this->actingAs($user)->getJson('/api/admin-only');

        $response->assertStatus(200)
            ->assertJson([
                'status' => true,
                'message' => 'Access granted for super_admin role',
                'data' => [
                    'role' => 'super_admin'
                ]
            ]);
    }

    /**
     * Test middleware permission denied for marbot on /api/admin-only.
     */
    public function test_role_middleware_denies_marbot_from_admin_only(): void
    {
        Role::create(['name' => 'super_admin']);
        $marbotRole = Role::create(['name' => 'marbot']);
        // role NATIVE ditentukan eksplisit: UserFactory memakai randomElement(['super_admin','marbot'])
        // sehingga tes ini kadang lolos kadang gagal (flaky) — perbaikan 2026-09-28.
        $user = User::factory()->create(['role' => 'marbot']);
        $user->assignRole($marbotRole);

        $response = $this->actingAs($user)->getJson('/api/admin-only');

        $response->assertStatus(403);
    }

    /**
     * Test middleware shared access allows both super_admin and marbot.
     */
    public function test_role_middleware_allows_both_on_shared_endpoint(): void
    {
        $superAdminRole = Role::create(['name' => 'super_admin']);
        $marbotRole = Role::create(['name' => 'marbot']);

        $adminUser = User::factory()->create();
        $adminUser->assignRole($superAdminRole);

        $marbotUser = User::factory()->create();
        $marbotUser->assignRole($marbotRole);

        // Test Admin
        $response1 = $this->actingAs($adminUser)->getJson('/api/shared-access');
        $response1->assertStatus(200);

        // Test Marbot
        $response2 = $this->actingAs($marbotUser)->getJson('/api/shared-access');
        $response2->assertStatus(200);
    }
}
