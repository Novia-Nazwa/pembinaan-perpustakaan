<?php

namespace App\Support;

/**
 * Daftar pilihan yang dipakai di form, filter, dan impor.
 * Ubah di sini kalau ada kategori baru.
 */
class Opsi
{
    // Urutan dari kondisi terbaik ke yang paling perlu perhatian (4 kelompok hasil ensemble clustering)
    public const CLUSTER = ['Baik', 'Sedang', 'Kurang', 'Perlu Perhatian'];
    public const BELUM = 'Belum Dikelompokkan';

    // Penjelasan tiap kelompok kondisi (tampil di halaman "Panduan Istilah" dan di detail perpustakaan).
    // 'ciri' = ciri dominan kelompok itu pada data yang ada (dari hasil clustering).
    public const KONDISI = [
        'Baik' => [
            'kebutuhan' => 'Tidak perlu dibina',
            'perhatian' => 'Hampir semua sudah terpenuhi.',
            'tindak' => 'Cukup dicatat.',
        ],
        'Sedang' => [
            'kebutuhan' => 'Cukup dipantau',
            'perhatian' => 'Umumnya hanya belum terakreditasi.',
            'tindak' => 'Dipantau. Dibina bila ada laporan kendala.',
        ],
        'Kurang' => [
            'kebutuhan' => 'Perlu dibina',
            'perhatian' => 'Gedung bukan milik negara, belum terakreditasi.',
            'tindak' => 'Dikunjungi, lalu didampingi.',
        ],
        'Perlu Perhatian' => [
            'kebutuhan' => 'Perlu dibina lebih dulu',
            'perhatian' => 'Kunjungan sangat sedikit, belum terakreditasi.',
            'tindak' => 'Dikunjungi lebih dulu, datanya dicek, lalu dibuat rencana perbaikan.',
        ],
    ];

    // Status pembinaan. Tiga yang pertama adalah status AWAL (mengikuti kondisi), dua terakhir berubah karena kegiatan.
    public const STATUS_PEMBINAAN = ['Belum dibina', 'Sedang dibina', 'Sudah dibina', 'Cukup dipantau', 'Tidak perlu dibina'];
    public const STATUS_AWAL = ['Tidak perlu dibina', 'Cukup dipantau', 'Belum dibina'];
    public const STATUS_TUGAS = ['Belum', 'Diproses', 'Selesai'];

    // Rata-rata kunjungan di bawah angka ini dianggap rendah (ambang sementara; kelompok lain rata-rata 18-20)
    public const KUNJUNGAN_RENDAH = 5;

    public static function statusAwal(?string $cluster): string
    {
        return match ($cluster) {
            'Baik' => 'Tidak perlu dibina',
            'Sedang' => 'Cukup dipantau',
            default => 'Belum dibina',
        };
    }

    // Batas koordinat yang dianggap masuk akal untuk Kota Samarinda (kotak kasar).
    // Koordinat di luar kotak ini ditolak saat impor, karena biasanya salah ketik (mis. 177 seharusnya 117).
    public const BATAS_LAT = [-0.70, -0.30];
    public const BATAS_LNG = [117.00, 117.35];

    public const KATEGORI_KENDALA = [
        'Koleksi buku kurang',
        'Tidak ada komputer',
        'Butuh pelatihan / bintek',
        'Pengolahan buku (pelabelan)',
        'Tenaga pengelola',
        'Ruang / pencahayaan',
        'Lainnya',
    ];

    public const STATUS_KENDALA = ['Baru', 'Diproses', 'Selesai'];

    public const JENIS_KEGIATAN = ['Kunjungan', 'Bimbingan Teknis', 'Bantuan Buku', 'Konsultasi Online', 'Lainnya'];

    // Pesan validasi berbahasa Indonesia
    public const PESAN = [
        'required' => ':attribute wajib diisi.',
        'min.string' => ':attribute minimal :min karakter.',
        'max.string' => ':attribute maksimal :max karakter.',
        'in' => 'Pilihan :attribute tidak valid.',
        'exists' => ':attribute tidak ditemukan.',
        'regex' => 'Format :attribute tidak valid.',
        'date' => ':attribute harus berupa tanggal.',
        'before_or_equal' => ':attribute tidak boleh melewati hari ini.',
        'email' => 'Format :attribute tidak valid.',
        'file' => ':attribute harus berupa file.',
        'max.file' => 'Ukuran :attribute maksimal :max KB.',
    ];
}
