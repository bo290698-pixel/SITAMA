<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel master data milik modul SDM (prefix sdm_, PRD §5.2/pedoman modul).
 * Unit kerja, jabatan, bagian, lokasi, dan referensi bersama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sdm_unit_kerja', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 32)->nullable()->unique();
            $table->string('nama', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sdm_jabatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->foreignId('unit_kerja_id')->nullable()->constrained('sdm_unit_kerja')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sdm_bagian', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->foreignId('unit_kerja_id')->nullable()->constrained('sdm_unit_kerja')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sdm_lokasi', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->string('alamat', 255)->nullable();
            $table->foreignId('unit_kerja_id')->nullable()->constrained('sdm_unit_kerja')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sdm_referensi', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 64);   // mis. status_pegawai, golongan
            $table->string('kode', 32)->nullable();
            $table->string('nama', 120);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['kategori', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sdm_referensi');
        Schema::dropIfExists('sdm_lokasi');
        Schema::dropIfExists('sdm_bagian');
        Schema::dropIfExists('sdm_jabatan');
        Schema::dropIfExists('sdm_unit_kerja');
    }
};
