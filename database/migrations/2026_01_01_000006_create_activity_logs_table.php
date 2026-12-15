<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('system_users')->nullOnDelete();
            $table->string('user_name', 150)->nullable()->comment('Disimpan agar log tetap terbaca walau user dihapus');
            $table->string('event', 50)->comment('login, logout, created, updated, deleted, ...');
            $table->string('module', 100)->nullable()->comment('Slug menu / modul terkait');
            $table->string('description', 255);
            $table->string('subject_type', 150)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->index(['module', 'event']);
            $table->index('created_at');
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_activity_logs');
    }
};
