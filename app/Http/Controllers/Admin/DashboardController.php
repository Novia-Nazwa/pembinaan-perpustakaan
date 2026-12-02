<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kendala;
use App\Models\Perpustakaan;
use App\Models\Tugas;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $hitungPer = fn (string $kolom) => Perpustakaan::select($kolom, DB::raw('count(*) as n'))
            ->groupBy($kolom)
            ->orderByDesc('n')
            ->pluck('n', $kolom);

        return view('admin.dashboard', [
            'total' => Perpustakaan::count(),
            'perStatus' => $hitungPer('status_pembinaan'),
            'perCluster' => $hitungPer('kondisi_cluster'),
            'perKecamatan' => $hitungPer('kecamatan'),
            'perJenis' => $hitungPer('jenis'),
            'perTingkat' => Perpustakaan::whereNotNull('tingkat_prioritas')
                ->select('tingkat_prioritas', DB::raw('count(*) as n'))
                ->groupBy('tingkat_prioritas')
                ->pluck('n', 'tingkat_prioritas'),
            // Antrean pembinaan: yang perlu dibina dan belum selesai, urut sesuai skala prioritas
            'antrean' => Perpustakaan::whereIn('status_pembinaan', ['Belum dibina', 'Sedang dibina'])->urut()->limit(8)->get(),
            'perTugas' => Tugas::select('status', DB::raw('count(*) as n'))->groupBy('status')->pluck('n', 'status'),
            'tugasAktif' => Tugas::with('perpustakaan')->where('status', '!=', 'Selesai')->orderBy('tenggat')->orderBy('id')->limit(6)->get(),
            'kendalaBaru' => Kendala::where('status', 'Baru')->count(),
            'kendalaTerbaru' => Kendala::with('perpustakaan')->where('status', '!=', 'Selesai')->latest()->limit(4)->get(),
        ]);
    }
}
