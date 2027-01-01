<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('keu_unit_kerja')) {
            Schema::create('keu_unit_kerja', function (Blueprint $table) {
                $table->increments('id');
                $table->string('kode', 20)->unique();
                $table->string('nama', 100);
                $table->string('kepala', 100)->nullable();
                $table->decimal('pagu_anggaran', 15, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('keu_kategori_pengeluaran')) {
            Schema::create('keu_kategori_pengeluaran', function (Blueprint $table) {
                $table->increments('id');
                $table->string('kode', 10)->unique();
                $table->string('nama', 100);
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('keu_pengajuan')) {
            Schema::create('keu_pengajuan', function (Blueprint $table) {
                $table->increments('id');
                $table->string('no_pengajuan', 50)->unique();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('unit_kerja_id');
                $table->string('judul', 255);
                $table->decimal('nominal', 15, 2)->default(0);
                $table->enum('status', ['draft', 'submitted', 'approved', 'rejected', 'completed', 'revision'])->default('draft');
                $table->text('catatan_reviewer')->nullable();
                $table->string('file_pendukung', 255)->nullable();
                $table->date('tanggal_pengajuan')->nullable();
                $table->date('tanggal_approval')->nullable();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('status');
                $table->index('tanggal_pengajuan');
                $table->foreign('unit_kerja_id')->references('id')->on('keu_unit_kerja')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('keu_pengajuan_rincian')) {
            Schema::create('keu_pengajuan_rincian', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('pengajuan_id');
                $table->string('uraian', 255);
                $table->integer('qty')->default(1);
                $table->string('satuan', 50)->default('Unit');
                $table->decimal('harga_satuan', 15, 2)->default(0);
                $table->decimal('jumlah', 15, 2)->default(0);
                $table->unsignedInteger('kategori_id')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('pengajuan_id')->references('id')->on('keu_pengajuan')->cascadeOnDelete();
                $table->foreign('kategori_id')->references('id')->on('keu_kategori_pengeluaran')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('keu_laporan')) {
            Schema::create('keu_laporan', function (Blueprint $table) {
                $table->increments('id');
                $table->string('no_lpj', 50)->unique();
                $table->unsignedInteger('pengajuan_id')->nullable();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('unit_kerja_id');
                $table->decimal('total_realisasi', 15, 2)->default(0);
                $table->enum('status', ['draft', 'submitted', 'approved', 'rejected', 'completed', 'revision'])->default('draft');
                $table->text('catatan')->nullable();
                $table->text('catatan_reviewer')->nullable();
                $table->string('file_bukti', 255)->nullable();
                $table->date('tanggal_lapor')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index('status');
                $table->index('tanggal_lapor');
                $table->foreign('pengajuan_id')->references('id')->on('keu_pengajuan')->nullOnDelete();
                $table->foreign('unit_kerja_id')->references('id')->on('keu_unit_kerja')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('keu_laporan_item')) {
            Schema::create('keu_laporan_item', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('laporan_id');
                $table->string('uraian', 255);
                $table->decimal('jumlah', 15, 2)->default(0);
                $table->unsignedInteger('kategori_id')->nullable();
                $table->string('file_nota', 255)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('laporan_id')->references('id')->on('keu_laporan')->cascadeOnDelete();
                $table->foreign('kategori_id')->references('id')->on('keu_kategori_pengeluaran')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('keu_settings')) {
            Schema::create('keu_settings', function (Blueprint $table) {
                $table->string('setting_key', 100)->primary();
                $table->string('setting_value', 255)->default('1');
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('keu_settings');
        Schema::dropIfExists('keu_laporan_item');
        Schema::dropIfExists('keu_laporan');
        Schema::dropIfExists('keu_pengajuan_rincian');
        Schema::dropIfExists('keu_pengajuan');
        Schema::dropIfExists('keu_kategori_pengeluaran');
        Schema::dropIfExists('keu_unit_kerja');
    }
};
