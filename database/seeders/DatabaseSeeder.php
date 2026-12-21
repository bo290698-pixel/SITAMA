<?php

namespace Database\Seeders;

use App\Core\Audit\Audit;
use App\Core\Authorization\Permission;
use App\Core\Authorization\Role;
use App\Core\Support\Modules;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Permission dari registry modul
        foreach (Modules::enabled() as $slug => $module) {
            foreach (Modules::permissions($slug) as $perm) {
                Permission::firstOrCreate(['slug' => $perm], [
                    'name' => $perm,
                    'module_slug' => $slug,
                ]);
            }
        }

        // Permission manajemen akun
        foreach (['users.view' => 'Lihat pengguna', 'users.manage' => 'Kelola pengguna & role'] as $slug => $name) {
            Permission::firstOrCreate(['slug' => $slug], [
                'name' => $name,
                'module_slug' => 'core',
            ]);
        }

        // Role superadmin
        $superadmin = Role::firstOrCreate(['slug' => 'superadmin'], [
            'name' => 'Superadmin',
            'module_slug' => 'core',
            'is_superadmin' => true,
        ]);

        // Role admin akun
        $accountAdmin = Role::firstOrCreate(['slug' => 'users.admin'], [
            'name' => 'Admin Pengguna',
            'module_slug' => 'core',
        ]);
        $accountAdmin->permissions()->sync(Permission::whereIn('slug', ['users.view', 'users.manage'])->pluck('id'));

        // Akun superadmin awal (kredensial produksi diganti saat go-live)
        $admin = User::firstOrCreate(
            ['email' => 'admin@stitma.local'],
            [
                'name' => 'Administrator STITMA',
                'password' => Hash::make(env('SEED_ADMIN_PASSWORD', 'GantiSandiInilah#2027')),
                'is_active' => true,
            ],
        );

        $admin->roles()->syncWithoutDetaching([$superadmin->id]);

        $this->command?->info('Seed selesai. Login: admin@stitma.local / SEED_ADMIN_PASSWORD (default: GantiSandiInilah#2027)');
    }
}
