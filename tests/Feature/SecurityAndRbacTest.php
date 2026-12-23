<?php

namespace Tests\Feature;

use App\Core\Authorization\Permission;
use App\Core\Authorization\Role;
use App\Models\User;
use App\Modules\Kontroling\Models\Tugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_protected_routes(): void
    {
        $this->get('/portal')->assertRedirect('/login');
        $this->get('/sarpras')->assertRedirect('/login');
        $this->get('/kontroling')->assertRedirect('/login');
        $this->get('/sdm/master-data/unit-kerja')->assertRedirect('/login');
    }

    public function test_sdm_master_data_route_is_not_shadowed_by_legacy_wildcard(): void
    {
        $matched = Route::getRoutes()->match(
            \Illuminate\Http\Request::create('/sdm/master-data/unit-kerja', 'GET')
        );

        $this->assertSame('sdm.masterdata', $matched->getName());
    }

    public function test_sarpras_mutations_require_permission(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->post('/sarpras/aset', [
                'nama' => 'Proyektor Uji',
                'kategori' => 'Elektronik',
                'kondisi' => 'baik',
                'status' => 'tersedia',
            ])
            ->assertForbidden();
    }

    public function test_kontroling_task_creation_requires_permission(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->post('/kontroling/tugas', [
                'judul' => 'Tugas Uji',
                'modul' => 'sdm',
                'pic' => 'Admin',
                'status' => 'belum_selesai',
            ])
            ->assertForbidden();
    }

    public function test_kontroling_task_update_blocks_idor_for_non_owner(): void
    {
        $perm = Permission::create([
            'slug' => 'kontroling.tindaklanjut',
            'name' => 'Tindak Lanjut Kontroling',
            'module_slug' => 'kontroling',
        ]);
        $role = Role::create([
            'slug' => 'kontroling.admin',
            'name' => 'Admin Kontroling',
            'module_slug' => 'kontroling',
        ]);
        $role->permissions()->attach($perm->id);

        $owner = User::factory()->create(['is_active' => true]);
        $other = User::factory()->create(['is_active' => true]);
        $other->roles()->attach($role->id);

        $tugas = Tugas::create([
            'judul' => 'Tugas Milik Owner',
            'modul' => 'sdm',
            'pic' => 'Owner',
            'status' => 'belum_selesai',
            'user_id' => $owner->id,
        ]);

        $this->actingAs($other)
            ->post('/kontroling/tugas', [
                'edit' => $tugas->id,
                'judul' => 'Diubah Pihak Lain',
                'modul' => 'sdm',
                'pic' => 'Other',
                'status' => 'selesai',
            ])
            ->assertForbidden();
    }

    public function test_user_has_module_role_helper_matches_prefix_and_module_slug(): void
    {
        $role = Role::create([
            'slug' => 'keu.staff',
            'name' => 'Staf Keuangan',
            'module_slug' => 'keuangan',
        ]);

        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach($role->id);
        $user->load('roles');

        $this->assertTrue($user->hasModuleRole('keuangan'));
        $this->assertFalse($user->hasModuleRole('sdm'));
    }

    public function test_security_headers_are_present_on_web_responses(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
