# Pembinaan Perpustakaan Binaan - versi Laravel 10

Zip ini berisi **file aplikasi saja** (tanpa folder `vendor`), untuk ditimpa ke proyek Laravel 10 yang baru dibuat.
Cocok untuk PHP 8.1 ke atas (Laragon-mu: PHP 8.1.10).

## Langkah pemasangan (sekali saja)

### 1. Buat proyek Laravel 10 kosong
Buka **Terminal Laragon** (atau terminal VS Code), lalu:

```
cd C:\laragon\www
composer create-project laravel/laravel:^10.0 pembinaan
```
(Atau pakai menu Laragon: Quick app -> Laravel, lalu pastikan versinya 10.)

### 2. Timpa dengan isi zip ini
- Ekstrak `pembinaan-laravel.zip`.
- Salin **semua isinya** (folder `app`, `database`, `public`, `resources`, `routes`) ke dalam `C:\laragon\www\pembinaan\`.
- Kalau Windows tanya "file sudah ada", pilih **Replace / Timpa**.

### 3. Buka di VS Code
File -> Open Folder -> pilih `C:\laragon\www\pembinaan`.
Buka terminal VS Code dengan tombol **Ctrl + `**.

### 4. Buat database
Di Laragon: nyalakan **Start All**, klik **Database** (HeidiSQL), buat database baru bernama `pembinaan`
(collation `utf8mb4_unicode_ci`).

### 5. Atur `.env`
Buka file `.env` di folder proyek, cari dan ubah:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pembinaan
DB_USERNAME=root
DB_PASSWORD=
```

### 6. Atur zona waktu (WITA)
Buka `config/app.php`, ubah:
```php
'timezone' => 'Asia/Makassar',
```

### 7. Jalankan perintah ini di terminal VS Code
```
cd /d D:\laragon\www\pembinaan
php artisan migrate:fresh --seed
```
Perintah ini membuat (ulang) semua tabel dan satu akun petugas. **Tidak ada data dummy.**
(`migrate:fresh` menghapus isi database lalu membuatnya dari awal, aman dipakai selama belum ada data penting.)

### 8. Jalankan aplikasi
```
php artisan serve
```
Buka Chrome: **http://127.0.0.1:8000**
(Di Laragon juga bisa lewat `http://pembinaan.test`.)

## Login petugas
- Email: `admin@pembinaan.test`
- Password: `admin123`

(Ganti sebelum dipakai sungguhan: ubah di `database/seeders/DatabaseSeeder.php` lalu `php artisan migrate:fresh --seed`,
atau ubah langsung lewat database.)

## Memasukkan data asli (gabungan data cleaning + hasil clustering v2)
Zip ini menyertakan **`data_perpustakaan_siap_impor.csv`** (257 perpustakaan): nama, jenis (SD/SMP/TBM/dst), negeri/swasta,
kecamatan, kelurahan, jumlah ruangan, status gedung, akreditasi, kepala perpustakaan, kunjungan, koordinat, dan kondisi cluster
(dari `data_cleaning_v2.xlsx`, `hasil_clustering_akhir_v2.xlsx`, dan `KOORDINAT.csv`).

**PENTING:** struktur tabel berubah (ada tabel tugas baru), jadi jalankan dulu `php artisan migrate:fresh --seed`.

1. Login, buka menu **IMPOR DATA**.
2. Pilih file `data_perpustakaan_siap_impor.csv`.
3. Pastikan kotak **"Hanya perbarui..." TIDAK dicentang** (database masih kosong).
4. Klik **Impor**. Hasil yang benar: 257 ditambahkan. 251 punya koordinat (tampil di peta); 6 belum punya koordinat karena datanya salah ketik / di luar Samarinda, perlu diperbaiki dulu di file.

## Cara kerja (versi 7)
- **Halaman publik** (sebelum login): hanya peta dan daftar perpustakaan yang dibina (nama, jenis, kecamatan, lokasi), dengan pencarian. Tidak menampilkan kondisi.
- **Halaman petugas** (setelah login) memakai menu samping: **Pembinaan** (peta, daftar, progres; tab Daftar Tugas dan Catatan Kunjungan), **Laporan dari Perpustakaan**, **Unggah Data**, **Arti Istilah**.
- **Tidak semua perpustakaan perlu dibina.** Baik = tidak perlu dibina (37), Sedang = cukup dipantau (114), Kurang dan Perlu Perhatian = perlu dibina (106).
- Setiap perpustakaan yang perlu dibina punya halaman detail: sejauh mana pembinaannya, kenapa kondisinya begitu, saran langkah, tugas yang bisa dicentang, dan catatan kunjungan (tanggal, hasil, rencana berikutnya).
- Status berubah otomatis; kondisi tidak berubah oleh pembinaan.

## Urutan kunjungan (aturan SEMENTARA)
Hanya untuk perpustakaan yang perlu dibina. Sesuai arahan petugas perpustakaan: **yang punya ruangan didahulukan**.

| Prioritas | Syarat |
|---|---|
| 1 | Ada ruangan dan kepala perpustakaan tercatat |
| 2 | Ada ruangan, kepala belum/tidak tercatat |
| 3 | Tanpa ruangan, kepala tercatat |
| 4 | Tanpa ruangan dan tanpa kepala |

Di dalam satu tingkat: Perlu Perhatian dulu, lalu Kurang. Aturan ada di `app/Support/Prioritas.php`; saran tindak lanjut dan ambang kunjungan rendah di `app/Support/Rekomendasi.php` dan `app/Support/Opsi.php`.

## Catatan / hal yang perlu dikonfirmasi
- "Jumlah Ruangan" kemungkinan total ruangan sekolah, bukan ruang perpustakaan.
- Belum ada data pustakawan; saat ini hanya kepala perpustakaan.
- "Belum diketahui" pada kepala perpustakaan dianggap belum tercatat.
- Data diisi sendiri oleh perpustakaan, keakuratannya belum diverifikasi.
- Tugas dan riwayat dimulai kosong; diisi petugas lewat aplikasi.

## Penting saat memasang versi ini
Nama status pembinaan diubah (Sudah dibina, Cukup dipantau, Tidak perlu dibina). Jalankan sekali:
```
php artisan migrate:fresh --seed
```
lalu unggah ulang `data_perpustakaan_siap_impor.csv` (centang "Hanya perbarui" dikosongkan). Tugas dan catatan kunjungan yang sudah dibuat akan hilang.


---
## Tambahan v13 (jarak dari Dinas)
1. Ada kolom baru, jadi jalankan: `php artisan migrate:fresh --seed`, lalu impor ulang CSV lewat menu **Unggah Data**.
2. Titik kantor Dinas bawaan sudah diisi dari Google Maps. Kalau mau diubah, tambahkan di file `.env`:
   `DINAS_LAT=...` dan `DINAS_LNG=...`, kemudian jalankan `php artisan pembinaan:hitung-jarak`.
