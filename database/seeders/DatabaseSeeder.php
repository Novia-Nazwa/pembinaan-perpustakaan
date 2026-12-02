<?php

namespace Database\Seeders;

use App\Support\Pengaturan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Hanya membuat akun petugas. Data perpustakaan TIDAK diisi dummy:
     * masukkan data asli lewat menu "Impor Data" (CSV) setelah login.
     */
    public function run(): void
    {
        DB::table('users')->updateOrInsert(
            ['email' => Pengaturan::admin()['email']],
            [
                'name' => Pengaturan::admin()['nama'],
                'password' => Hash::make(Pengaturan::admin()['password']),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
