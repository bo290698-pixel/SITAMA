<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('module_states', function (Blueprint $table) {
            $table->string('name', 100)->nullable()->after('enabled');
            $table->string('description', 255)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('module_states', function (Blueprint $table) {
            $table->dropColumn(['name', 'description']);
        });
    }
};
