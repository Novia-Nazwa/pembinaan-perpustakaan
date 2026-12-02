<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tugas tindak lanjut pembinaan (seperti to-do list: Belum -> Diproses -> Selesai)
        Schema::create('tugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perpustakaan_id')->constrained('perpustakaan')->cascadeOnDelete();
            $table->string('judul');
            $table->text('keterangan')->nullable();
            $table->string('status')->default('Belum');   // Belum / Diproses / Selesai
            $table->date('tenggat')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->string('dibuat_oleh')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas');
    }
};
