<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'id_pegawai')) {
                $table->unsignedBigInteger('id_pegawai')->nullable()->index()->after('id');
            }
            if (! Schema::hasColumn('users', 'google_id')) {
                $table->string('google_id', 191)->nullable()->after('password');
            }
            if (! Schema::hasColumn('users', 'is_superadmin')) {
                $table->boolean('is_superadmin')->default(false)->after('google_id');
            }
            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 64)->nullable()->after('is_superadmin');
            }
        });

        if (! Schema::hasTable('sdm_users')) {
            return;
        }

        $hasPegawai = Schema::hasTable('sdm_pegawai');
        $rows = DB::table('sdm_users')->get();

        foreach ($rows as $row) {
            $email = trim((string) ($row->email ?? ''));
            if ($email === '') {
                continue;
            }

            $name = null;
            if ($hasPegawai && ! empty($row->id_pegawai)) {
                $name = DB::table('sdm_pegawai')
                    ->where('id_pegawai', $row->id_pegawai)
                    ->value('nama_lengkap');
            }
            $name = $name ?: explode('@', $email)[0];

            $existing = DB::table('users')->where('email', $email)->first();
            if ($existing) {
                DB::table('users')->where('id', $existing->id)->update([
                    'id_pegawai' => $existing->id_pegawai ?: ($row->id_pegawai ?: null),
                    'google_id' => $existing->google_id ?: ($row->google_id ?: null),
                    'is_superadmin' => $existing->is_superadmin || (bool) ($row->is_superadmin ?? false),
                    'role' => $existing->role ?: ($row->role ?: null),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('users')->insert([
                    'id_pegawai' => $row->id_pegawai ?: null,
                    'name' => $name,
                    'email' => $email,
                    'password' => $row->password ?: \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(24)),
                    'google_id' => $row->google_id ?: null,
                    'is_superadmin' => (bool) ($row->is_superadmin ?? false),
                    'role' => $row->role ?: null,
                    'is_active' => true,
                    'created_at' => $row->created_at ?: now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['google_id', 'is_superadmin', 'role'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
