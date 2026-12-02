<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kendala', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perpustakaan_id')->constrained('perpustakaan')->cascadeOnDelete();
            $table->string('kategori');
            $table->string('judul');
            $table->text('deskripsi');
            $table->string('kontak')->nullable();
            $table->string('status')->default('Baru'); // Baru, Diproses, Selesai
            $table->text('tanggapan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kendala');
    }
};
