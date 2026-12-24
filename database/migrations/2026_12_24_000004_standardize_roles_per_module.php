<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // 1. Hapus role "Admin Pengguna" (users.admin)
        $usersAdminId = DB::table('roles')->where('slug', 'users.admin')->value('id');
        if ($usersAdminId) {
            DB::table('role_user')->where('role_id', $usersAdminId)->delete();
            DB::table('permission_role')->where('role_id', $usersAdminId)->delete();
            DB::table('roles')->where('id', $usersAdminId)->delete();
        }

        // 2. Pastikan daftar role sesuai matriks resmi per modul
        $roles = [
            // Core / Sistem
            ['slug' => 'superadmin', 'name' => 'Superadmin', 'module_slug' => 'core'],
            // SDM
            ['slug' => 'sdm.admin', 'name' => 'Admin', 'module_slug' => 'sdm'],
            ['slug' => 'sdm.staff', 'name' => 'Pegawai', 'module_slug' => 'sdm'],
            ['slug' => 'sdm.pimpinan', 'name' => 'Pimpinan', 'module_slug' => 'sdm'],
            // Sarpras
            ['slug' => 'sarpras.admin', 'name' => 'Admin', 'module_slug' => 'sarpras'],
            ['slug' => 'sarpras.staff', 'name' => 'Pegawai', 'module_slug' => 'sarpras'],
            ['slug' => 'sarpras.pimpinan', 'name' => 'Pimpinan', 'module_slug' => 'sarpras'],
            // Keuangan
            ['slug' => 'keuangan.admin', 'name' => 'Admin', 'module_slug' => 'keuangan'],
            ['slug' => 'keuangan.staff', 'name' => 'Pegawai', 'module_slug' => 'keuangan'],
            ['slug' => 'keuangan.pimpinan', 'name' => 'Pimpinan', 'module_slug' => 'keuangan'],
            // Kontroling
            ['slug' => 'kontroling.pimpinan', 'name' => 'Pimpinan', 'module_slug' => 'kontroling'],
        ];

        foreach ($roles as $r) {
            $existing = DB::table('roles')->where('slug', $r['slug'])->first();
            if ($existing) {
                DB::table('roles')->where('id', $existing->id)->update([
                    'name' => $r['name'],
                    'module_slug' => $r['module_slug'],
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('roles')->insert([
                    'slug' => $r['slug'],
                    'name' => $r['name'],
                    'module_slug' => $r['module_slug'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 3. Pindahkan assignment kontroling.admin (jika ada) ke kontroling.pimpinan lalu hapus
        $oldKontrolingId = DB::table('roles')->where('slug', 'kontroling.admin')->value('id');
        $newKontrolingId = DB::table('roles')->where('slug', 'kontroling.pimpinan')->value('id');
        if ($oldKontrolingId && $newKontrolingId) {
            $userIds = DB::table('role_user')->where('role_id', $oldKontrolingId)->pluck('user_id');
            foreach ($userIds as $uid) {
                DB::table('role_user')->updateOrInsert(['user_id' => $uid, 'role_id' => $newKontrolingId]);
            }
            DB::table('role_user')->where('role_id', $oldKontrolingId)->delete();
            DB::table('permission_role')->where('role_id', $oldKontrolingId)->delete();
            DB::table('roles')->where('id', $oldKontrolingId)->delete();
        }
    }

    public function down(): void
    {
        // Non-destructive rollback
    }
};
