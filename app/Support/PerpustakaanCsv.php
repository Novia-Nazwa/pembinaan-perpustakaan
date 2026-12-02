<?php

namespace App\Support;

use InvalidArgumentException;
use RuntimeException;

/**
 * Pembaca CSV data perpustakaan + hasil clustering.
 * Sengaja tidak bergantung pada Laravel supaya mudah diuji.
 *
 * - Pemisah kolom (koma / titik koma / tab) dideteksi otomatis (CSV dari Excel Indonesia biasanya titik koma).
 * - Nama kolom fleksibel (lihat ALIAS), kolom yang tidak dikenal diabaikan.
 * - Hanya kolom yang ADA dan TIDAK KOSONG yang diperbarui, jadi file berisi "nama,cluster" saja
 *   hanya mengubah kondisi cluster.
 * - Kolom cluster boleh berupa label (Baik/Sedang/Kurang/Perlu Perhatian) atau angka (1,2,3,4)
 *   yang dipetakan lewat $petaAngka, mis. ['1' => 'Perlu Perhatian', '4' => 'Baik'].
 */
class PerpustakaanCsv
{
    private const ALIAS = [
        'nama' => 'nama', 'nama_perpustakaan' => 'nama', 'perpustakaan' => 'nama',
        'jenis' => 'jenis', 'jenis_perpustakaan' => 'jenis',
        'kecamatan' => 'kecamatan', 'kelurahan' => 'kelurahan', 'alamat' => 'alamat',
        'lat' => 'lat', 'latitude' => 'lat',
        'lng' => 'lng', 'long' => 'lng', 'lon' => 'lng', 'longitude' => 'lng',
        // Nama kolom dari file data_cleaning (Kategori 1 = jenis, Kategori 2 = negeri/swasta)
        'nama_lembaga' => 'nama', 'kategori_1' => 'jenis', 'kategori_2' => 'status_lembaga',
        'status_lembaga' => 'status_lembaga',
        'jumlah_ruangan' => 'jumlah_ruangan', 'ruangan' => 'jumlah_ruangan', 'ruangan_asli' => 'jumlah_ruangan',
        'status_gedung' => 'status_gedung',
        'akreditasi_sekolah' => 'akreditasi_sekolah',
        'akreditasi_perpustakaan' => 'akreditasi_perpus', 'akreditasi_perpus' => 'akreditasi_perpus',
        'kepala_perpustakaan' => 'kepala_perpustakaan', 'kepala' => 'kepala_perpustakaan',
        'kunjungan' => 'kunjungan', 'rata_rata_kunjungan' => 'kunjungan', 'kunjungan_asli' => 'kunjungan',
        // Hasil akhir yang dipakai adalah ensemble (kolom "Status"/"cluster"). Cluster_KMeans / Cluster_Agglomerative diabaikan.
        'cluster' => 'kondisi_cluster', 'kondisi' => 'kondisi_cluster', 'status' => 'kondisi_cluster',
        'kondisi_cluster' => 'kondisi_cluster', 'label' => 'kondisi_cluster', 'hasil_cluster' => 'kondisi_cluster',
        'cluster_ensemble' => 'kondisi_cluster', 'ensemble' => 'kondisi_cluster',
    ];

    /**
     * @return array{rows: array<int, array<string, mixed>>, dilewati: int, cluster_gagal: int, koordinat_ditolak: array<int, string>, kolom: array<int, string>}
     */
    public static function baca(string $path, array $petaAngka = []): array
    {
        $h = @fopen($path, 'r');
        if (!$h) {
            throw new RuntimeException('File tidak bisa dibaca.');
        }

        // Lewati BOM UTF-8 (ada di CSV hasil Excel) lalu deteksi pemisah dari baris pertama
        if (fread($h, 3) !== "\xEF\xBB\xBF") {
            rewind($h);
        }
        $pos = ftell($h);
        $first = fgets($h);
        if ($first === false) {
            fclose($h);
            throw new InvalidArgumentException('File CSV kosong.');
        }
        fseek($h, $pos);

        $delim = ',';
        $maks = substr_count($first, ',');
        foreach ([';' => ';', "\t" => "\t"] as $d) {
            if (substr_count($first, $d) > $maks) {
                $delim = $d;
                $maks = substr_count($first, $d);
            }
        }

        $header = fgetcsv($h, 0, $delim, '"', '\\');
        $idx = [];
        foreach ((array) $header as $i => $cell) {
            $kunci = strtolower(trim(preg_replace('/[\s\-]+/', '_', (string) $cell)));
            if (isset(self::ALIAS[$kunci])) {
                $idx[$i] = self::ALIAS[$kunci];
            }
        }
        if (!in_array('nama', $idx, true)) {
            fclose($h);
            throw new InvalidArgumentException('Kolom "nama" tidak ditemukan di baris pertama file. Pakai template CSV yang disediakan.');
        }

        $rows = [];
        $dilewati = 0;
        $clusterGagal = 0;
        $koordinatDitolak = [];

        while (($r = fgetcsv($h, 0, $delim, '"', '\\')) !== false) {
            if ($r === [null]) {
                continue; // baris kosong
            }
            $b = [];
            foreach ($idx as $i => $nama) {
                $b[$nama] = isset($r[$i]) ? trim((string) $r[$i]) : '';
            }
            // Rapikan nama: buang spasi di tepi dan spasi ganda supaya pencocokan nama tidak meleset
            $b['nama'] = trim((string) preg_replace('/\s+/u', ' ', $b['nama'] ?? ''));
            if ($b['nama'] === '') {
                $dilewati++;
                continue;
            }

            $data = ['nama' => $b['nama']];

            foreach (['kecamatan', 'kelurahan', 'alamat', 'status_gedung', 'akreditasi_sekolah', 'akreditasi_perpus', 'kepala_perpustakaan'] as $k) {
                if (($b[$k] ?? '') !== '') {
                    $data[$k] = preg_replace('/\s+/u', ' ', $b[$k]);
                }
            }
            if (($b['jenis'] ?? '') !== '') {
                $u = mb_strtoupper($b['jenis']);
                $data['jenis'] = in_array($u, ['SD', 'SMP', 'SMA', 'SMK', 'MI', 'TBM'], true) ? $u : mb_convert_case($b['jenis'], MB_CASE_TITLE);
            }
            if (($b['status_lembaga'] ?? '') !== '') {
                $data['status_lembaga'] = mb_convert_case($b['status_lembaga'], MB_CASE_TITLE); // Negeri / Swasta / Pojok Baca
            }

            // Koordinat: harus lengkap (lat DAN lng) dan berada di sekitar Kota Samarinda.
            // Kalau salah satu kosong / bukan angka / di luar batas, keduanya tidak disimpan
            // dan nama perpustakaannya dicatat supaya bisa diperbaiki di file.
            if (($b['lat'] ?? '') !== '' || ($b['lng'] ?? '') !== '') {
                $lat = self::keAngka($b['lat'] ?? '');
                $lng = self::keAngka($b['lng'] ?? '');
                if ($lat !== null && $lng !== null
                    && $lat >= Opsi::BATAS_LAT[0] && $lat <= Opsi::BATAS_LAT[1]
                    && $lng >= Opsi::BATAS_LNG[0] && $lng <= Opsi::BATAS_LNG[1]) {
                    $data['lat'] = $lat;
                    $data['lng'] = $lng;
                } else {
                    $koordinatDitolak[] = $b['nama'];
                }
            }
            if (($b['kunjungan'] ?? '') !== '') {
                $v = self::keAngka($b['kunjungan']);
                if ($v !== null && $v >= 0) {
                    $data['kunjungan'] = $v;
                }
            }
            if (($b['jumlah_ruangan'] ?? '') !== '') {
                $angka = preg_replace('/\D/', '', explode(',', $b['jumlah_ruangan'])[0]); // "26 Ruangan" -> 26
                if ($angka !== '') {
                    $data['jumlah_ruangan'] = (int) $angka;
                }
            }
            if (($b['kondisi_cluster'] ?? '') !== '') {
                $c = self::normalisasiCluster($b['kondisi_cluster'], $petaAngka);
                if ($c === null) {
                    $clusterGagal++;
                } else {
                    $data['kondisi_cluster'] = $c;
                }
            }

            $rows[] = $data;
        }
        fclose($h);

        return [
            'rows' => $rows,
            'dilewati' => $dilewati,
            'cluster_gagal' => $clusterGagal,
            'koordinat_ditolak' => $koordinatDitolak,
            'kolom' => array_values(array_unique($idx)),
        ];
    }

    /** Ubah teks angka ("-0,5091", " -0.50 ", "-0. 478") jadi float; null jika bukan angka. */
    private static function keAngka(string $v): ?float
    {
        $v = str_replace(',', '.', preg_replace('/\s+/u', '', $v));
        $v = rtrim($v, '.');

        return $v !== '' && is_numeric($v) ? (float) $v : null;
    }

    public static function normalisasiCluster(string $v, array $petaAngka = []): ?string
    {
        $k = mb_strtolower(trim($v));
        foreach (Opsi::CLUSTER as $label) {
            $l = mb_strtolower($label);
            if ($k === $l || $k === str_replace(' ', '_', $l)) {
                return $label;
            }
        }
        if (is_numeric($k)) {
            $n = (string) (int) $k;
            if (isset($petaAngka[$n]) && in_array($petaAngka[$n], Opsi::CLUSTER, true)) {
                return $petaAngka[$n];
            }
        }

        return null;
    }
}
