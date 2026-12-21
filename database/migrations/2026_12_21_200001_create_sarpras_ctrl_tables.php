<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sarpras_aset', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 32)->unique();
            $table->string('nama', 150);
            $table->string('kategori', 50);          // Elektronik, Furnitur, Kendaraan, Ruang & Bangunan
            $table->string('lokasi', 120)->nullable();
            $table->enum('kondisi', ['baik', 'rusak_ringan', 'rusak_berat'])->default('baik');
            $table->string('penanggung_jawab', 120)->nullable();
            $table->enum('status', ['tersedia', 'dipinjam', 'diperbaiki'])->default('tersedia');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['kategori', 'kondisi']);
        });

        // Tugas & tindak lanjut milik Kontroling
        Schema::create('ctrl_tugas', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('modul', 32);             // sdm, keuangan, sarpras
            $table->string('pic', 120);
            $table->date('tenggat')->nullable();
            $table->enum('status', ['belum_selesai', 'proses', 'selesai'])->default('belum_selesai');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'tenggat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ctrl_tugas');
        Schema::dropIfExists('sarpras_aset');
    }
};
