<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('system_menus')->cascadeOnDelete();

            $table->string('name', 100);

            // Slug dipakai sebagai identitas hak akses: permission:{slug},{aksi}
            $table->string('slug', 100)->unique();

            // Nama route Laravel. Null = menu grup (hanya pembungkus).
            $table->string('route', 150)->nullable();

            $table->string('icon', 50)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('description', 255)->nullable();
            $table->timestamps();

            $table->index(['parent_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_menus');
    }
};
