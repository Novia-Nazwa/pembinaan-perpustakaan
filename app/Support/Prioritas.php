<?php

namespace App\Support;

/**
 * URUTAN KUNJUNGAN PEMBINAAN (aturan sementara, dihitung otomatis oleh sistem).
 *
 * Dasar aturan: jawaban pihak perpustakaan ("kalau ada ruangan tapi tidak ada kepala/pustakawan, dan
 * sebaliknya, yang didahulukan adalah yang ada ruangannya").
 *
 * Hanya perpustakaan yang perlu dibina (kondisi Kurang / Perlu Perhatian) yang masuk skala ini.
 * Kondisi Baik = mandiri, Sedang = dipantau, sehingga tidak diberi tingkat.
 *
 * Tingkat (1 = paling didahulukan):
 *   1  ada ruangan  + kepala perpustakaan tercatat
 *   2  ada ruangan  + kepala perpustakaan belum/tidak tercatat
 *   3  tanpa ruangan + kepala perpustakaan tercatat
 *   4  tanpa ruangan + tanpa kepala perpustakaan
 *   (kosong)  data ruangan belum ada -> belum dinilai
 *
 * Urutan di dalam satu tingkat: kondisi cluster yang lebih lemah dahulu (lihat urutanCluster()).
 * Bagian ini ASUMSI dan mudah diubah.
 *
 * CATATAN DATA: kolom "jumlah ruangan" saat ini kemungkinan total ruangan sekolah, bukan ruang perpustakaan.
 * Kalau sudah ada data ruang perpustakaan yang sebenarnya, cukup ganti nilai yang dikirim ke hitung().
 * Data pustakawan belum ada, jadi kepala perpustakaan dipakai sebagai penanda ketersediaan tenaga.
 */
class Prioritas
{
    // Isi kolom kepala yang dianggap "tidak tercatat" (huruf kecil)
    private const TIDAK_TERCATAT = ['', '-', '--', 'belum diketahui', 'tidak ada', 'tidak ada kepala', 'kosong', 'n/a'];

    public const KETERANGAN_TINGKAT = [
        1 => 'Ada ruangan dan kepala perpustakaan',
        2 => 'Ada ruangan, kepala perpustakaan belum tercatat',
        3 => 'Tanpa ruangan, kepala perpustakaan tercatat',
        4 => 'Tanpa ruangan dan tanpa kepala perpustakaan',
    ];

    public static function adaKepala(?string $kepala): bool
    {
        return !in_array(mb_strtolower(trim((string) $kepala)), self::TIDAK_TERCATAT, true);
    }

    /** Angka makin kecil = kondisi makin lemah = didahulukan dalam satu tingkat. */
    public static function urutanCluster(?string $cluster): int
    {
        return ['Perlu Perhatian' => 0, 'Kurang' => 1, 'Sedang' => 2, 'Baik' => 3][$cluster ?? ''] ?? 4;
    }

    /**
     * @return array{0: ?int, 1: string} [tingkat, alasan]
     */
    public static function hitung(?int $ruangan, ?string $kepala, ?string $cluster): array
    {
        // Skala prioritas hanya untuk perpustakaan yang perlu dibina (Kurang / Perlu Perhatian / belum dikelompokkan).
        if (in_array($cluster, ['Baik', 'Sedang'], true)) {
            return [null, $cluster === 'Baik'
                ? 'Tidak masuk antrean pembinaan: kondisi Baik (mandiri).'
                : 'Tidak masuk antrean pembinaan: kondisi Sedang (cukup dipantau).'];
        }

        if ($ruangan === null) {
            return [null, 'Belum dinilai: data jumlah ruangan belum ada.'];
        }

        $adaRuangan = $ruangan > 0;
        $adaKepala = self::adaKepala($kepala);

        $tingkat = $adaRuangan ? ($adaKepala ? 1 : 2) : ($adaKepala ? 3 : 4);

        $alasan = ucfirst(($adaRuangan ? "ada ruangan ({$ruangan})" : 'tidak ada ruangan')
            . ($adaKepala ? ' dan kepala perpustakaan tercatat' : (mb_strtolower(trim((string) $kepala)) === 'belum diketahui'
                ? ' dan kepala perpustakaan belum diketahui'
                : ' dan kepala perpustakaan tidak tercatat'))) . '.';

        return [$tingkat, $alasan];
    }
}
