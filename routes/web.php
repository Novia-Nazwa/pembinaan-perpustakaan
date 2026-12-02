<?php

use App\Http\Controllers\Admin\ImporController;
use App\Http\Controllers\Admin\KendalaController;
use App\Http\Controllers\Admin\PerpustakaanController;
use App\Http\Controllers\Admin\RiwayatController;
use App\Http\Controllers\Admin\TugasController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\LaporController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik
|--------------------------------------------------------------------------
*/
Route::get('/', [BerandaController::class, 'index'])->name('beranda');

Route::get('/lapor', [LaporController::class, 'form'])->name('lapor');
Route::post('/lapor', [LaporController::class, 'simpan'])->middleware('throttle:10,1')->name('lapor.simpan');

/*
|--------------------------------------------------------------------------
| Login petugas
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'form'])->name('login');
Route::post('/login', [AuthController::class, 'masuk'])->middleware('throttle:10,1')->name('login.proses');
Route::post('/logout', [AuthController::class, 'keluar'])->name('logout');

/*
|--------------------------------------------------------------------------
| Halaman petugas (wajib login)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    // Dashboard digabung ke halaman Pembinaan (peta + daftar + progres)
    Route::redirect('/dashboard', '/admin/perpustakaan')->name('dashboard');

    Route::get('/perpustakaan', [PerpustakaanController::class, 'index'])->name('perpustakaan.index');
    Route::get('/perpustakaan/{perpustakaan}', [PerpustakaanController::class, 'show'])->name('perpustakaan.show');
    Route::post('/perpustakaan/{perpustakaan}/tugas', [PerpustakaanController::class, 'simpanTugas'])->name('perpustakaan.tugas');
    Route::post('/perpustakaan/{perpustakaan}/tugas-otomatis', [PerpustakaanController::class, 'tugasOtomatis'])->name('perpustakaan.tugas.otomatis');
    Route::post('/perpustakaan/{perpustakaan}/riwayat', [PerpustakaanController::class, 'simpanRiwayat'])->name('perpustakaan.riwayat');

    Route::get('/tugas', [TugasController::class, 'index'])->name('tugas.index');
    Route::patch('/tugas/{tugas}', [TugasController::class, 'update'])->name('tugas.update');
    Route::delete('/tugas/{tugas}', [TugasController::class, 'destroy'])->name('tugas.destroy');

    Route::view('/panduan', 'admin.panduan')->name('panduan');

    Route::get('/kendala', [KendalaController::class, 'index'])->name('kendala.index');
    Route::patch('/kendala/{kendala}', [KendalaController::class, 'update'])->name('kendala.update');

    Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');

    Route::get('/impor', [ImporController::class, 'form'])->name('impor.form');
    Route::post('/impor', [ImporController::class, 'proses'])->name('impor.proses');
    Route::get('/impor/template', [ImporController::class, 'template'])->name('impor.template');
});
