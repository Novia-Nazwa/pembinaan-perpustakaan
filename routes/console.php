<?php

use App\Models\Perpustakaan;
use App\Support\Jarak;
use Illuminate\Support\Facades\Artisan;

/** Hitung ulang jarak semua perpustakaan (jalankan bila koordinat Dinas di .env diubah). */
Artisan::command('pembinaan:hitung-jarak', function () {
    $n = 0;
    Perpustakaan::query()->each(function ($p) use (&$n) {
        $p->forceFill(['jarak_km' => Jarak::dariDinas($p->lat, $p->lng)])->saveQuietly();
        $n++;
    });
    $this->info("Jarak {$n} perpustakaan sudah dihitung ulang.");
})->purpose('Hitung ulang jarak perpustakaan dari kantor Dinas');
