<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sarpras_aduan', function (Blueprint $table) {
            $table->text('catatan_verifikasi')->nullable()->after('petugas');
        });
    }

    public function down(): void
    {
        Schema::table('sarpras_aduan', function (Blueprint $table) {
            $table->dropColumn('catatan_verifikasi');
        });
    }
};
