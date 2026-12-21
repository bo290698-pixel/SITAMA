<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('module_slug', 64)->default('core');
            $table->string('action', 96);               // login, user.create, role.update, dst.
            $table->string('subject_type')->nullable(); // class model
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('properties')->nullable();     // data sebelum/sesudah (tanpa secret)
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 256)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['module_slug', 'action', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
