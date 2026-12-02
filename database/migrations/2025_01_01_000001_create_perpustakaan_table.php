<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('perpustakaan', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('jenis')->nullable();            // SD, SMP, SMA, SMK, MI, Umum, Khusus, dst. (Kategori 1)
            $table->string('status_lembaga')->nullable();   // Negeri / Swasta / Pojok Baca (Kategori 2)
            $table->string('kecamatan')->nullable();
            $table->string('kelurahan')->nullable();
            $table->string('alamat')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->decimal('jarak_km', 7, 2)->nullable(); // jarak garis lurus dari kantor Dinas

            // Data pendataan (NULL = belum ada datanya)
            $table->unsignedInteger('jumlah_ruangan')->nullable();
            $table->string('status_gedung')->nullable();
            $table->string('akreditasi_sekolah')->nullable();
            $table->string('akreditasi_perpus')->nullable();
            $table->string('kepala_perpustakaan')->nullable();
            $table->boolean('ada_kepala')->default(false);   // dihitung otomatis dari kepala_perpustakaan
            $table->decimal('kunjungan', 10, 2)->nullable(); // rata-rata kunjungan

            // Hasil pengelompokan (clustering): Baik / Sedang / Kurang / Perlu Perhatian
            $table->string('kondisi_cluster')->default('Belum Dikelompokkan');

            // Skala prioritas: dihitung otomatis oleh sistem (lihat app/Support/Prioritas.php)
            $table->unsignedTinyInteger('tingkat_prioritas')->nullable(); // 1 = paling didahulukan
            $table->string('alasan_prioritas', 500)->nullable();

            // Status pembinaan: Tidak perlu dibina / Dipantau / Belum dibina / Sedang dibina / Sudah dibina
            // (awalnya mengikuti kondisi cluster, lalu berubah otomatis mengikuti tugas dan kunjungan)
            $table->string('status_pembinaan')->default('Belum dibina');
            $table->date('terakhir_dibina')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('perpustakaan');
    }
};
