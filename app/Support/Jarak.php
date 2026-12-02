<?php

namespace App\Support;

/** Hitung jarak dari kantor Dinas ke perpustakaan. */
class Jarak
{
    /** Jarak garis lurus (km) antara dua titik, rumus haversine. */
    public static function km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /** Jarak dari Dinas ke titik; null bila koordinat kosong. */
    public static function dariDinas($lat, $lng): ?float
    {
        if ($lat === null || $lng === null || $lat === '' || $lng === '') {
            return null;
        }
        $d = Pengaturan::dinas();

        return round(self::km((float) $d['lat'], (float) $d['lng'], (float) $lat, (float) $lng), 2);
    }

    /** Tampilan ramah: "850 m" atau "4,2 km". */
    public static function teks($km): string
    {
        if ($km === null || $km === '') {
            return 'jarak belum diketahui';
        }
        $km = (float) $km;

        return $km < 1 ? round($km * 1000 / 10) * 10 . ' m' : number_format($km, 1, ',', '.') . ' km';
    }
}
