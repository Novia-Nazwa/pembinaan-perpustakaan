<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Perpustakaan;
use App\Models\Riwayat;
use App\Models\Tugas;
use Illuminate\Support\Facades\DB;
use App\Support\Opsi;
use App\Support\Rekomendasi;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PerpustakaanController extends Controller
{
    /** Daftar + filter + peta */
    public function index(Request $request)
    {
        $filter = $request->only(['q', 'jenis', 'status_lembaga', 'kecamatan', 'cluster', 'tingkat', 'status', 'radius']);
        $rows = Perpustakaan::filter($filter)
            ->withCount(['tugas', 'tugas as tugas_selesai' => fn ($q) => $q->where('status', 'Selesai')])
            ->addSelect(['rencana_terakhir' => Riwayat::select('rencana')
                ->whereColumn('perpustakaan_id', 'perpustakaan.id')
                ->whereNotNull('rencana')->where('rencana', '!=', '')
                ->orderByDesc('tanggal')->orderByDesc('id')->limit(1)])
            ->urut()
            ->get();

        return view('admin.perpustakaan.index', [
            'rows' => $rows,
            'filter' => $filter,
            'peta' => Perpustakaan::untukPeta($rows),
            'dinas' => \App\Support\Pengaturan::dinas(),
            'radiusList' => \App\Support\Pengaturan::RADIUS_KM,
            // Ringkasan progres (semua data, tidak terpengaruh filter)
            'total' => Perpustakaan::count(),
            'perStatus' => Perpustakaan::select('status_pembinaan', DB::raw('count(*) as n'))->groupBy('status_pembinaan')->pluck('n', 'status_pembinaan'),
            'perCluster' => Perpustakaan::select('kondisi_cluster', DB::raw('count(*) as n'))->groupBy('kondisi_cluster')->pluck('n', 'kondisi_cluster'),
            'tugasTotal' => Tugas::count(),
            'tugasSelesai' => Tugas::where('status', 'Selesai')->count(),
            'kendalaBaru' => \App\Models\Kendala::where('status', 'Baru')->count(),
            // Pilihan filter diambil dari data yang benar-benar ada di database
            'jenisList' => Perpustakaan::whereNotNull('jenis')->distinct()->orderBy('jenis')->pluck('jenis'),
            'statusList' => Perpustakaan::whereNotNull('status_lembaga')->distinct()->orderBy('status_lembaga')->pluck('status_lembaga'),
            'kecamatanList' => Perpustakaan::whereNotNull('kecamatan')->distinct()->orderBy('kecamatan')->pluck('kecamatan'),
        ]);
    }

    /** Detail + indikator + tugas + riwayat kunjungan + kendala */
    public function show(Perpustakaan $perpustakaan)
    {
        $tugas = $perpustakaan->tugas()->orderByRaw("CASE status WHEN 'Selesai' THEN 1 ELSE 0 END")->orderBy('id')->get();
        $sudah = $tugas->pluck('judul')->all();

        return view('admin.perpustakaan.show', [
            'p' => $perpustakaan,
            'tugas' => $tugas,
            'indikator' => Rekomendasi::indikator($perpustakaan),
            // Saran tindak lanjut yang belum dijadikan tugas
            'saran' => collect(Rekomendasi::tindakLanjut($perpustakaan))->reject(fn ($s) => in_array($s['judul'], $sudah, true))->values()->all(),
            'riwayat' => $perpustakaan->riwayat()->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'kendala' => $perpustakaan->kendala()->latest()->get(),
            'peta' => Perpustakaan::untukPeta([$perpustakaan]),
            'dinas' => \App\Support\Pengaturan::dinas(),
        ]);
    }

    /** Tambah satu tugas (dari saran sistem atau ditulis sendiri oleh petugas) */
    public function simpanTugas(Request $request, Perpustakaan $perpustakaan)
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'min:3', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'tenggat' => ['nullable', 'date'],
        ], Opsi::PESAN, ['judul' => 'Judul tugas', 'keterangan' => 'Keterangan', 'tenggat' => 'Tenggat']);

        Tugas::create($data + [
            'perpustakaan_id' => $perpustakaan->id,
            'dibuat_oleh' => $request->user()->name,
        ]);
        $perpustakaan->segarkanStatus();

        return back()->with('sukses', 'Tugas ditambahkan.');
    }

    /** Jadikan semua saran sistem sebagai tugas sekaligus */
    public function tugasOtomatis(Request $request, Perpustakaan $perpustakaan)
    {
        $sudah = $perpustakaan->tugas()->pluck('judul')->all();
        $n = 0;

        foreach (Rekomendasi::tindakLanjut($perpustakaan) as $s) {
            if (in_array($s['judul'], $sudah, true)) {
                continue;
            }
            Tugas::create($s + [
                'perpustakaan_id' => $perpustakaan->id,
                'dibuat_oleh' => $request->user()->name,
            ]);
            $n++;
        }
        $perpustakaan->segarkanStatus();

        return back()->with('sukses', $n > 0 ? "{$n} tugas tindak lanjut dibuat." : 'Tidak ada saran baru untuk dijadikan tugas.');
    }

    /** Catat kunjungan / kegiatan pembinaan: tanggal, hasil, dan rencana ke depan */
    public function simpanRiwayat(Request $request, Perpustakaan $perpustakaan)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kegiatan' => ['required', Rule::in(Opsi::JENIS_KEGIATAN)],
            'catatan' => ['required', 'string', 'min:5', 'max:2000'],
            'rencana' => ['nullable', 'string', 'max:2000'],
        ], Opsi::PESAN, [
            'tanggal' => 'Tanggal',
            'jenis_kegiatan' => 'Jenis kegiatan',
            'catatan' => 'Hasil kunjungan',
            'rencana' => 'Rencana tindak lanjut',
        ]);

        Riwayat::create($data + [
            'perpustakaan_id' => $perpustakaan->id,
            'petugas' => $request->user()->name,
        ]);

        // Perbarui "terakhir dibina" bila tanggal ini lebih baru
        if (!$perpustakaan->terakhir_dibina || $perpustakaan->terakhir_dibina->lt($data['tanggal'])) {
            $perpustakaan->update(['terakhir_dibina' => $data['tanggal']]);
        }
        $perpustakaan->segarkanStatus();

        return back()->with('sukses', 'Kunjungan tersimpan.');
    }
}
