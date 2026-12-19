<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KategoriMustahikFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::findOrCreate('super_admin');
    }

    /**
     * Create a real Super Admin user (persisted + role) untuk akses route terlindungi.
     */
    protected function createMockUser(): User
    {
        $user = User::factory()->create([
            'nama'   => 'Test Super Admin',
            'role'   => 'super_admin',
            'status' => 'aktif',
        ]);
        $user->assignRole('super_admin');

        return $user;
    }

    public function test_super_admin_can_view_kategori_mustahik_page(): void
    {
        $user = $this->createMockUser();

        $response = $this->actingAs($user)->get(route('admin.kategori-mustahik.index'));

        $response->assertOk();
    }

    public function test_super_admin_can_crud_kategori_mustahik(): void
    {
        $user = $this->createMockUser();

        $this->actingAs($user)
            ->post(route('admin.kategori-mustahik.store'), [
                'nama' => 'Test Kategori',
                'deskripsi' => 'Kategori test',
                'status' => 'aktif',
            ])
            ->assertRedirect(route('admin.kategori-mustahik.index'));

        $this->assertDatabaseHas('kategori_mustahik', [
            'nama' => 'Test Kategori',
            'status' => 'aktif',
        ]);

        $kategori = \App\Models\KategoriMustahik::where('nama', 'Test Kategori')->firstOrFail();

        $this->actingAs($user)
            ->put(route('admin.kategori-mustahik.update', $kategori), [
                'nama' => 'Test Kategori Baru',
                'deskripsi' => 'Updated',
                'status' => 'nonaktif',
            ])
            ->assertRedirect(route('admin.kategori-mustahik.index'));

        $this->assertDatabaseHas('kategori_mustahik', [
            'id' => $kategori->id,
            'nama' => 'Test Kategori Baru',
            'status' => 'nonaktif',
        ]);

        $this->actingAs($user)
            ->delete(route('admin.kategori-mustahik.destroy', $kategori))
            ->assertRedirect(route('admin.kategori-mustahik.index'));

        $this->assertDatabaseMissing('kategori_mustahik', [
            'id' => $kategori->id,
        ]);
    }
}
