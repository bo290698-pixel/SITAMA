<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sarpras_aduan', function (Blueprint $table) {
            $table->string('gcal_event_id', 120)->nullable()->after('alasan_tolak');
        });
    }

    public function down(): void
    {
        Schema::table('sarpras_aduan', function (Blueprint $table) {
            $table->dropColumn('gcal_event_id');
        });
    }
};
