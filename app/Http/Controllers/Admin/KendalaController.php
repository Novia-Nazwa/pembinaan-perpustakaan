<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kendala;
use App\Models\Riwayat;
use App\Support\Opsi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class KendalaController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $rows = Kendala::with('perpustakaan')
            ->when(in_array($status, Opsi::STATUS_KENDALA, true), fn ($q) => $q->where('status', $status))
            ->orderByRaw("CASE status WHEN 'Baru' THEN 0 WHEN 'Diproses' THEN 1 ELSE 2 END")
            ->latest()
            ->get();

        return view('admin.kendala', ['rows' => $rows, 'status' => $status]);
    }

    public function update(Request $request, Kendala $kendala)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Opsi::STATUS_KENDALA)],
            'tanggapan' => ['nullable', 'string', 'max:500'],
        ], Opsi::PESAN, ['status' => 'Status', 'tanggapan' => 'Tanggapan']);

        $baruSelesai = $data['status'] === 'Selesai' && $kendala->status !== 'Selesai';

        DB::transaction(function () use ($kendala, $data, $baruSelesai, $request) {
            $kendala->update($data);

            // Saat selesai, otomatis tercatat ke riwayat pembinaan
            if ($baruSelesai) {
                Riwayat::create([
                    'perpustakaan_id' => $kendala->perpustakaan_id,
                    'tanggal' => now()->toDateString(),
                    'jenis_kegiatan' => 'Konsultasi Online',
                    'catatan' => 'Kendala "' . $kendala->judul . '" ditangani. ' . ($data['tanggapan'] ?? ''),
                    'petugas' => $request->user()->name,
                    'kendala_id' => $kendala->id,
                ]);
                $kendala->perpustakaan?->segarkanStatus();
            }
        });

        return back()->with('sukses', $baruSelesai
            ? 'Kendala selesai dan otomatis dicatat ke riwayat pembinaan.'
            : 'Kendala diperbarui.');
    }
}
