<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sarpras_kawasan', function (Blueprint $table) {
            $table->decimal('latitude', 11, 8)->nullable()->after('luas');
            $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            $table->json('dokumen')->nullable()->after('keterangan');
        });

        $now = now();
        $defaults = [
            [
                'kode' => 'KW-01',
                'nama' => 'Kompleks Kuden',
                'luas' => '-',
                'latitude' => -7.84250570,
                'longitude' => 110.43632864,
                'keterangan' => 'Kawasan pendidikan, perkantoran, dan fasilitas utama kampus.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode' => 'KW-02',
                'nama' => 'Kompleks Aisyah',
                'luas' => '-',
                'latitude' => -7.84065285,
                'longitude' => 110.44433569,
                'keterangan' => 'Kawasan asrama, sarana ibadah, dan lingkungan belajar.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode' => 'KW-03',
                'nama' => 'Kompleks Khadijah',
                'luas' => '-',
                'latitude' => -7.83999430,
                'longitude' => 110.44439746,
                'keterangan' => 'Kawasan asrama putri, ruang kegiatan, dan fasilitas pendukung.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode' => 'KW-04',
                'nama' => 'Kompleks Juday',
                'luas' => '-',
                'latitude' => -7.83968479,
                'longitude' => 110.44799741,
                'keterangan' => 'Kawasan hunian pendukung, area terbuka, dan logistik.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        foreach ($defaults as $row) {
            DB::table('sarpras_kawasan')->updateOrInsert(['kode' => $row['kode']], $row);
        }
    }

    public function down(): void
    {
        Schema::table('sarpras_kawasan', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'dokumen']);
        });
    }
};
