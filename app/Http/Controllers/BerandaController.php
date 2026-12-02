<?php

namespace App\Http\Controllers;

use App\Models\Perpustakaan;
use Illuminate\Http\Request;

/** Halaman publik: peta dan daftar perpustakaan yang dibina (tanpa data kondisi). */
class BerandaController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->only(['q', 'jenis', 'kecamatan']);
        $rows = Perpustakaan::filter($filter)->orderBy('nama')->get(['id', 'nama', 'jenis', 'status_lembaga', 'kecamatan', 'kelurahan', 'alamat', 'lat', 'lng']);

        // Grafik jumlah perpustakaan binaan (seluruh data, tanpa kondisi)
        $hitung = function (string $kolom) {
            return Perpustakaan::selectRaw("COALESCE(NULLIF($kolom, ''), 'Belum tercatat') as label, count(*) as n")
                ->groupBy('label')->orderByDesc('n')->orderBy('label')->get()
                ->map(fn ($r) => ['label' => $r->label, 'n' => (int) $r->n])->all();
        };

        return view('beranda', [
            'grafik' => [
                'Jenis lembaga' => $hitung('jenis'),
                'Status lembaga' => $hitung('status_lembaga'),
                'Kecamatan' => $hitung('kecamatan'),
            ],
            'rows' => $rows,
            'filter' => $filter,
            'total' => Perpustakaan::count(),
            'peta' => Perpustakaan::untukPetaPublik($rows),
            'jenisList' => Perpustakaan::whereNotNull('jenis')->distinct()->orderBy('jenis')->pluck('jenis'),
            'kecamatanList' => Perpustakaan::whereNotNull('kecamatan')->distinct()->orderBy('kecamatan')->pluck('kecamatan'),
        ]);
    }
}
