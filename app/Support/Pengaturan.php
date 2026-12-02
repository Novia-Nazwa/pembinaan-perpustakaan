<?php

namespace App\Support;

/**
 * Pengaturan titik kantor Dinas & akun petugas.
 * Koordinat bawaan hanya PERKIRAAN: cek di Google Maps (klik kanan di kantor Dinas),
 * lalu isi DINAS_LAT dan DINAS_LNG di file .env.
 */
class Pengaturan
{
    /** Lingkaran jarak di peta & pilihan filter (km) */
    public const RADIUS_KM = [3, 5, 10];

    public static function dinas(): array
    {
        return [
            'nama' => env('DINAS_NAMA', 'Dinas Perpustakaan dan Kearsipan Kota Samarinda'),
            'alamat' => env('DINAS_ALAMAT', 'Jl. Kesuma Bangsa No.5, Dadi Mulya, Samarinda Kota'),
            'lat' => (float) env('DINAS_LAT', -0.49012703847883493),
            'lng' => (float) env('DINAS_LNG', 117.14770101245695),
        ];
    }

    public static function admin(): array
    {
        return [
            'email' => env('ADMIN_EMAIL', 'admin@pembinaan.test'),
            'password' => env('ADMIN_PASSWORD', 'admin123'),
            'nama' => env('ADMIN_NAMA', 'Petugas Pembinaan'),
        ];
    }
}
