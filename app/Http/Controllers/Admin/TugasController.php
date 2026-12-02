<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tugas;
use App\Support\Opsi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TugasController extends Controller
{
    /** Papan tugas pembinaan, dikelompokkan per status */
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('q'));

        $semua = Tugas::with('perpustakaan')
            ->when($cari !== '', fn ($q) => $q->whereHas('perpustakaan', fn ($x) => $x->where('nama', 'like', "%{$cari}%")))
            ->orderBy('tenggat')
            ->orderByDesc('id')
            ->get();

        return view('admin.tugas', [
            'kolom' => $semua->groupBy('status'),
            'total' => $semua->count(),
            'cari' => $cari,
        ]);
    }

    public function update(Request $request, Tugas $tugas)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Opsi::STATUS_TUGAS)],
        ], Opsi::PESAN, ['status' => 'Status']);

        $tugas->update([
            'status' => $data['status'],
            'selesai_pada' => $data['status'] === 'Selesai' ? now() : null,
        ]);
        $tugas->perpustakaan->segarkanStatus();

        return back()->with('sukses', 'Status tugas diperbarui.');
    }

    public function destroy(Tugas $tugas)
    {
        $p = $tugas->perpustakaan;
        $tugas->delete();
        $p->segarkanStatus();

        return back()->with('sukses', 'Tugas dihapus.');
    }
}
