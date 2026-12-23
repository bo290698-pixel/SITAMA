<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sarpras_kawasan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 32)->unique();
            $table->string('nama', 120);
            $table->string('luas', 64)->nullable();
            $table->string('penanggung_jawab', 120)->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sarpras_ruang', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 32)->unique();
            $table->string('nama', 120);
            $table->foreignId('kawasan_id')->nullable()->constrained('sarpras_kawasan')->nullOnDelete();
            $table->unsignedInteger('kapasitas')->nullable();
            $table->enum('kondisi', ['baik', 'rusak_ringan', 'rusak_berat'])->default('baik');
            $table->string('penanggung_jawab', 120)->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sarpras_kategori', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 32)->unique();
            $table->string('nama', 100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sarpras_kode_setting', function (Blueprint $table) {
            $table->id();
            $table->string('prefix', 24)->default('SPT');
            $table->string('separator', 8)->default('-');
            $table->unsignedTinyInteger('digit_length')->default(4);
            $table->boolean('include_year')->default(false);
            $table->timestamps();
        });

        // Seed default kategori & pengaturan kode inventaris
        $now = now();
        DB::table('sarpras_kategori')->insert([
            ['kode' => 'ELK', 'nama' => 'Elektronik', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['kode' => 'FRN', 'nama' => 'Furnitur', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['kode' => 'KND', 'nama' => 'Kendaraan', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['kode' => 'RBG', 'nama' => 'Ruang & Bangunan', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('sarpras_kode_setting')->insert([
            'prefix' => 'SPT',
            'separator' => '-',
            'digit_length' => 4,
            'include_year' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('sarpras_kode_setting');
        Schema::dropIfExists('sarpras_kategori');
        Schema::dropIfExists('sarpras_ruang');
        Schema::dropIfExists('sarpras_kawasan');
    }
};
