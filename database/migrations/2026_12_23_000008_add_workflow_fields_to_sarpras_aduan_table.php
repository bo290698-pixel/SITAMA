<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sarpras_aduan', function (Blueprint $table) {
            $table->string('foto_selesai_path')->nullable()->after('foto_path');
            $table->text('alasan_tolak')->nullable()->after('catatan_admin');
            $table->timestamp('verified_at')->nullable()->after('alasan_tolak');
            $table->timestamp('completed_at')->nullable()->after('verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('sarpras_aduan', function (Blueprint $table) {
            $table->dropColumn(['foto_selesai_path', 'alasan_tolak', 'verified_at', 'completed_at']);
        });
    }
};
