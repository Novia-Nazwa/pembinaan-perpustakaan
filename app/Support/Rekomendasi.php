<?php

namespace App\Support;

use App\Models\Perpustakaan;

/**
 * Indikator + rekomendasi tindak lanjut untuk satu perpustakaan.
 * Semuanya dihitung dari data yang ada, supaya petugas tahu KENAPA sebuah perpustakaan perlu dibina
 * dan APA yang perlu dilakukan. Ubah teks / ambang di sini.
 */
class Rekomendasi
{
    private static function belumAkreditasi(?string $a): bool
    {
        $a = mb_strtolower(trim((string) $a));

        return $a === '' || str_contains($a, 'belum') || $a === '-';
    }

    /**
     * @return array<int, array{nama:string, nilai:string, baik:bool, catatan:string}>
     */
    public static function indikator(Perpustakaan $p): array
    {
        $ruangan = $p->jumlah_ruangan;
        $kunj = $p->kunjungan;
        $akSekolah = trim((string) $p->akreditasi_sekolah);

        return [
            [
                'nama' => 'Jumlah ruangan',
                'nilai' => $ruangan === null ? 'Belum ada data' : (string) $ruangan,
                'baik' => $ruangan !== null && $ruangan > 0,
                'catatan' => $ruangan === null ? 'Data belum diisi.' : ($ruangan > 0 ? 'Ada ruangan.' : 'Tidak ada ruangan.'),
            ],
            [
                'nama' => 'Status gedung',
                'nilai' => $p->status_gedung ?: 'Belum ada data',
                'baik' => str_contains(mb_strtolower((string) $p->status_gedung), 'negara'),
                'catatan' => str_contains(mb_strtolower((string) $p->status_gedung), 'negara') ? 'Milik negara.' : 'Bukan milik negara / belum ada data.',
            ],
            [
                'nama' => 'Akreditasi sekolah',
                'nilai' => $akSekolah ?: 'Belum ada data',
                'baik' => in_array(strtoupper($akSekolah), ['A', 'B'], true),
                'catatan' => in_array(strtoupper($akSekolah), ['A', 'B'], true) ? 'Akreditasi A atau B.' : 'Di bawah B / belum terakreditasi.',
            ],
            [
                'nama' => 'Akreditasi perpustakaan',
                'nilai' => $p->akreditasi_perpus ?: 'Belum ada data',
                'baik' => !self::belumAkreditasi($p->akreditasi_perpus),
                'catatan' => self::belumAkreditasi($p->akreditasi_perpus) ? 'Belum terakreditasi.' : 'Sudah terakreditasi.',
            ],
            [
                'nama' => 'Kepala perpustakaan',
                'nilai' => $p->ada_kepala ? (string) $p->kepala_perpustakaan : 'Belum tercatat',
                'baik' => (bool) $p->ada_kepala,
                'catatan' => $p->ada_kepala ? 'Ada penanggung jawab.' : 'Belum ada nama penanggung jawab.',
            ],
            [
                'nama' => 'Rata-rata kunjungan',
                'nilai' => $kunj === null ? 'Belum ada data' : rtrim(rtrim(number_format($kunj, 2, ',', '.'), '0'), ','),
                'baik' => $kunj !== null && $kunj >= Opsi::KUNJUNGAN_RENDAH,
                'catatan' => $kunj === null ? 'Data belum diisi.' : ($kunj >= Opsi::KUNJUNGAN_RENDAH ? 'Cukup.' : 'Rendah (di bawah ' . Opsi::KUNJUNGAN_RENDAH . ').'),
            ],
        ];
    }

    /**
     * Daftar singkat hal yang masih kurang (kalimat pendek, siap tampil).
     *
     * @return array<int, string>
     */
    public static function yangKurang(Perpustakaan $p): array
    {
        $ind = collect(self::indikator($p))->keyBy('nama');
        $kurang = [];

        if (!$ind['Jumlah ruangan']['baik']) {
            $kurang[] = $p->jumlah_ruangan === null ? 'data ruangan belum ada' : 'belum ada ruangan';
        }
        if (!$ind['Akreditasi perpustakaan']['baik']) {
            $kurang[] = 'perpustakaan belum terakreditasi';
        }
        if (!$ind['Rata-rata kunjungan']['baik']) {
            $kurang[] = 'kunjungan sedikit';
        }
        if (!$ind['Kepala perpustakaan']['baik']) {
            $kurang[] = 'belum ada kepala perpustakaan';
        }
        if (!$ind['Status gedung']['baik']) {
            $kurang[] = 'gedung bukan milik negara';
        }

        return $kurang;
    }

    /**
     * Daftar tindak lanjut yang disarankan. Kosong untuk perpustakaan berkondisi Baik.
     *
     * @return array<int, array{judul:string, keterangan:string}>
     */
    public static function tindakLanjut(Perpustakaan $p): array
    {
        if ($p->kondisi_cluster === 'Baik') {
            return [];
        }

        $ind = collect(self::indikator($p))->keyBy('nama');
        $lemah = fn (string $n) => !$ind[$n]['baik'];
        $hasil = [];

        if (in_array($p->kondisi_cluster, ['Kurang', 'Perlu Perhatian'], true) || $p->kondisi_cluster === Opsi::BELUM) {
            $hasil[] = [
                'judul' => 'Kunjungan awal dan verifikasi data',
                'keterangan' => 'Data diisi sendiri oleh perpustakaan. Cek kondisi sebenarnya di lapangan (ruang, koleksi, pengelola) dan perbaiki data bila berbeda.',
            ];
        }
        if ($lemah('Rata-rata kunjungan')) {
            $hasil[] = [
                'judul' => 'Dorong peningkatan kunjungan',
                'keterangan' => 'Sarankan kegiatan literasi, jam baca terjadwal, dan promosi layanan perpustakaan kepada siswa / warga.',
            ];
        }
        if ($lemah('Akreditasi perpustakaan')) {
            $hasil[] = [
                'judul' => 'Pendampingan persiapan akreditasi perpustakaan',
                'keterangan' => 'Jelaskan syarat akreditasi dan bantu melengkapi kekurangannya.',
            ];
        }
        if ($lemah('Kepala perpustakaan')) {
            $hasil[] = [
                'judul' => 'Tetapkan penanggung jawab perpustakaan',
                'keterangan' => 'Minta pihak lembaga menunjuk kepala / pengelola perpustakaan, lalu perbarui datanya.',
            ];
        }
        if ($lemah('Jumlah ruangan')) {
            $hasil[] = [
                'judul' => 'Survei kebutuhan ruang perpustakaan',
                'keterangan' => 'Cek apakah tersedia ruang untuk perpustakaan dan koordinasikan dengan pihak lembaga.',
            ];
        }
        if ($lemah('Status gedung')) {
            $hasil[] = [
                'judul' => 'Koordinasi dukungan sarana dengan pengelola gedung',
                'keterangan' => 'Bangunan bukan milik negara; pastikan penggunaan ruang perpustakaan dan dukungan sarananya jelas.',
            ];
        }

        return $hasil;
    }
}
