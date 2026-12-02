<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/** Fungsi bantu tampilan (tanggal & badge warna), dipakai dari Blade. */
class Format
{
    public static function tgl($t): string
    {
        if (!$t) {
            return '-';
        }
        $c = $t instanceof DateTimeInterface ? Carbon::instance($t) : Carbon::parse($t);
        $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return $c->day . ' ' . $bulan[$c->month] . ' ' . $c->year;
    }

    public static function badgeCluster(?string $c): string
    {
        $kelas = ['Baik' => 'badge-green', 'Sedang' => 'badge-yellow', 'Kurang' => 'badge-orange', 'Perlu Perhatian' => 'badge-red'][$c ?? ''] ?? 'badge-gray';

        return '<span class="badge ' . $kelas . '">' . e($c ?: Opsi::BELUM) . '</span>';
    }

    /** Lencana status pembinaan (Tidak perlu / Cukup dipantau / Belum dibina / Sedang dibina / Sudah dibina). */
    public static function badgePembinaan(?string $s): string
    {
        $kelas = [
            'Tidak perlu dibina' => 'badge-green',
            'Cukup dipantau' => 'badge-gray',
            'Belum dibina' => 'badge-red',
            'Sedang dibina' => 'badge-yellow',
            'Sudah dibina' => 'badge-blue',
        ][$s ?? ''] ?? 'badge-gray';

        return '<span class="badge ' . $kelas . '">' . e($s ?: '-') . '</span>';
    }

    public static function badgeTugas(?string $s): string
    {
        $kelas = ['Belum' => 'badge-red', 'Diproses' => 'badge-yellow', 'Selesai' => 'badge-green'][$s ?? ''] ?? 'badge-gray';

        return '<span class="badge ' . $kelas . '">' . e($s) . '</span>';
    }

    public static function badgeStatus(?string $s): string
    {
        $kelas = ['Baru' => 'badge-red', 'Diproses' => 'badge-yellow', 'Selesai' => 'badge-green'][$s ?? ''] ?? 'badge-gray';

        return '<span class="badge ' . $kelas . '">' . e($s) . '</span>';
    }
}
