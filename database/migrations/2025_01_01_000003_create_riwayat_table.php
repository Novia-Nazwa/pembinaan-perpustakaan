<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('perpustakaan_id')->constrained('perpustakaan')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('jenis_kegiatan');
            $table->text('catatan')->nullable();   // hasil kunjungan / kegiatan
            $table->text('rencana')->nullable();   // rencana tindak lanjut ke depan
            $table->string('petugas')->nullable();
            $table->unsignedBigInteger('kendala_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat');
    }
};
