<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sarpras_aduan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_tiket', 32)->unique();
            $table->string('nama_pelapor', 120);
            $table->string('no_wa', 30);
            $table->string('kawasan', 120);
            $table->string('jenis', 60);
            $table->text('detail');
            $table->string('foto_path')->nullable();
            $table->string('status', 40)->default('01. Lapor');
            $table->string('petugas', 120)->nullable();
            $table->text('catatan_admin')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sarpras_aduan');
    }
};
