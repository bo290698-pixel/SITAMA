<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sarpras_aduan', function (Blueprint $table) {
            if (!Schema::hasColumn('sarpras_aduan', 'latitude')) {
                $table->decimal('latitude', 11, 8)->nullable()->after('kawasan');
            }
            if (!Schema::hasColumn('sarpras_aduan', 'longitude')) {
                $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sarpras_aduan', function (Blueprint $table) {
            $drops = [];
            if (Schema::hasColumn('sarpras_aduan', 'latitude')) {
                $drops[] = 'latitude';
            }
            if (Schema::hasColumn('sarpras_aduan', 'longitude')) {
                $drops[] = 'longitude';
            }
            if ($drops) {
                $table->dropColumn($drops);
            }
        });
    }
};
