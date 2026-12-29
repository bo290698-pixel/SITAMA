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

        // Bersihkan permission modul yang tidak lagi terdaftar di registry
        Permission::query()
            ->whereNotIn('module_slug', array_merge(array_keys(Modules::enabled()), ['core']))
            ->each(function (Permission $p) {
                $p->roles()->detach();
                $p->delete();
            });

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
            ['email' => 'itsupport@stitmadani.ac.id'],
            [
                'name' => 'Administrator STITMA',
                'password' => Hash::make(env('SEED_ADMIN_PASSWORD', 'GantiSandiInilah#2027')),
                'is_active' => true,
            ],
        );

        $admin->roles()->syncWithoutDetaching([$superadmin->id]);

        // Role bawaan modul SDM (admin + staf)
        $sdmPerms = Permission::where('module_slug', 'sdm')->get()->keyBy('slug');
        $sdmAdmin = Role::firstOrCreate(['slug' => 'sdm.admin'], [
            'name' => 'Admin SDM', 'module_slug' => 'sdm',
        ]);
        $sdmAdmin->permissions()->sync($sdmPerms->pluck('id'));
        $sdmStaff = Role::firstOrCreate(['slug' => 'sdm.staff'], [
            'name' => 'Staf SDM', 'module_slug' => 'sdm',
        ]);
        $sdmStaff->permissions()->sync($sdmPerms->filter(fn ($p) => str_ends_with($p->slug, '.view'))->pluck('id'));

        // Role bawaan modul Sarpras & Kontroling
        $sarprasAdmin = Role::firstOrCreate(['slug' => 'sarpras.admin'], [
            'name' => 'Admin Sarpras', 'module_slug' => 'sarpras',
        ]);
        $sarprasAdmin->permissions()->sync(Permission::where('module_slug', 'sarpras')->pluck('id'));

        $sarprasStaff = Role::firstOrCreate(['slug' => 'sarpras.staff'], [
            'name' => 'Pegawai Sarpras', 'module_slug' => 'sarpras',
        ]);
        $sarprasStaff->permissions()->sync(Permission::where('slug', 'sarpras.aset.view')->pluck('id'));

        $kontrolingAdmin = Role::firstOrCreate(['slug' => 'kontroling.admin'], [
            'name' => 'Admin Kontroling', 'module_slug' => 'kontroling',
        ]);
        $kontrolingAdmin->permissions()->sync(Permission::where('module_slug', 'kontroling')->pluck('id'));

        $this->command?->info('Seed selesai. Login: itsupport@stitmadani.ac.id / SEED_ADMIN_PASSWORD (default: GantiSandiInilah#2027)');
    }
}
