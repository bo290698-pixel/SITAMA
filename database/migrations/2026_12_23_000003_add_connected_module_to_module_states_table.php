<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('module_states', function (Blueprint $table) {
            $table->string('connected_module', 64)->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('module_states', function (Blueprint $table) {
            $table->dropColumn('connected_module');
        });
    }
};
