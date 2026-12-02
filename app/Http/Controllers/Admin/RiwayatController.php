<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Riwayat;
use App\Support\Opsi;
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        $jenis = $request->query('jenis_kegiatan');

        $rows = Riwayat::with('perpustakaan')
            ->when(in_array($jenis, Opsi::JENIS_KEGIATAN, true), fn ($q) => $q->where('jenis_kegiatan', $jenis))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        return view('admin.riwayat', ['rows' => $rows, 'jenis' => $jenis]);
    }
}
