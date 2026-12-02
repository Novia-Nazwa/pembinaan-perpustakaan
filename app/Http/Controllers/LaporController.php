<?php

namespace App\Http\Controllers;

use App\Models\Kendala;
use App\Models\Perpustakaan;
use App\Support\Opsi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Form penyampaian kendala & kebutuhan pembinaan oleh pengelola perpustakaan (publik). */
class LaporController extends Controller
{
    public function form()
    {
        return view('lapor', [
            'daftar' => Perpustakaan::orderBy('nama')->get(['id', 'nama', 'jenis', 'kecamatan']),
        ]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'perpustakaan_id' => ['required', 'exists:perpustakaan,id'],
            'kategori' => ['required', Rule::in(Opsi::KATEGORI_KENDALA)],
            'judul' => ['required', 'string', 'min:5', 'max:120'],
            'deskripsi' => ['required', 'string', 'min:15', 'max:2000'],
            'kontak' => ['required', 'regex:/^[0-9+\-\s()]{8,20}$/'],
        ], Opsi::PESAN, [
            'perpustakaan_id' => 'Perpustakaan',
            'kategori' => 'Kategori',
            'judul' => 'Judul',
            'deskripsi' => 'Penjelasan',
            'kontak' => 'Nomor kontak',
        ]);

        Kendala::create($data + ['status' => 'Baru']);

        return redirect()->route('lapor')
            ->with('sukses', 'Terima kasih! Kendala Anda sudah diterima dan akan ditinjau oleh petugas dinas.');
    }
}
