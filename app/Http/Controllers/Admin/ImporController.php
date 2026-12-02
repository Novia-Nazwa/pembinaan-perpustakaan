<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Perpustakaan;
use App\Support\Opsi;
use App\Support\PerpustakaanCsv;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Impor data perpustakaan + hasil clustering dari CSV.
 * Pencocokan memakai NAMA perpustakaan: nama sudah ada -> diperbarui, belum ada -> ditambahkan.
 */
class ImporController extends Controller
{
    public function form()
    {
        return view('admin.impor', ['total' => Perpustakaan::count()]);
    }

    public function proses(Request $request)
    {
        $request->validate(
            ['csv' => ['required', 'file', 'max:5120']],
            Opsi::PESAN,
            ['csv' => 'File CSV']
        );

        $file = $request->file('csv');
        if (!in_array(strtolower($file->getClientOriginalExtension()), ['csv', 'txt'], true)) {
            return back()->with('error', 'File harus berformat .csv (di Excel: Save As / Simpan Sebagai, pilih CSV).');
        }

        // Pemetaan angka cluster (jika kolom cluster berupa angka, mis. hasil K-Means: 0/1/2)
        $petaAngka = [];
        foreach (['0', '1', '2', '3', '4'] as $n) {
            $v = $request->input('map' . $n);
            if ($v && in_array($v, Opsi::CLUSTER, true)) {
                $petaAngka[$n] = $v;
            }
        }

        try {
            $hasil = PerpustakaanCsv::baca($file->getRealPath(), $petaAngka);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        // Kalau dicentang: hanya perpustakaan yang sudah ada yang diperbarui, nama baru tidak ditambahkan.
        // Dipakai untuk impor koordinat / data lengkap, supaya tidak muncul perpustakaan baru tanpa cluster.
        $hanyaPerbarui = $request->boolean('hanya_perbarui');

        $baru = 0;
        $diperbarui = 0;
        $tidakDitemukan = [];

        DB::transaction(function () use ($hasil, $hanyaPerbarui, &$baru, &$diperbarui, &$tidakDitemukan) {
            foreach ($hasil['rows'] as $row) {
                // Skala prioritas dihitung otomatis oleh model Perpustakaan saat disimpan (lihat app/Support/Prioritas.php).
                // Hasil cluster hanya menjadi keterangan kondisi, bukan penentu prioritas.
                if ($hanyaPerbarui) {
                    $p = Perpustakaan::where('nama', $row['nama'])->first();
                    if (!$p) {
                        $tidakDitemukan[] = $row['nama'];
                        continue;
                    }
                    $p->update($row);
                    $diperbarui++;
                    continue;
                }

                $p = Perpustakaan::updateOrCreate(['nama' => $row['nama']], $row);
                $p->wasRecentlyCreated ? $baru++ : $diperbarui++;
            }
        });

        $pesan = $hanyaPerbarui
            ? "Impor selesai: {$diperbarui} perpustakaan diperbarui."
            : "Impor selesai: {$baru} perpustakaan ditambahkan, {$diperbarui} diperbarui.";

        $perluPerhatian = false;
        if ($hasil['dilewati'] > 0) {
            $pesan .= " {$hasil['dilewati']} baris dilewati (nama kosong).";
            $perluPerhatian = true;
        }
        if ($hasil['cluster_gagal'] > 0) {
            $pesan .= " {$hasil['cluster_gagal']} nilai cluster tidak dikenali (cek pemetaan angka cluster).";
            $perluPerhatian = true;
        }
        if ($tidakDitemukan) {
            $pesan .= ' ' . count($tidakDitemukan) . ' baris tidak ditambahkan karena namanya belum ada di database.';
            $perluPerhatian = true;
        }
        if ($hasil['koordinat_ditolak']) {
            $contoh = array_slice($hasil['koordinat_ditolak'], 0, 10);
            $sisa = count($hasil['koordinat_ditolak']) - count($contoh);
            $pesan .= ' Koordinat ditolak karena kosong / bukan angka / di luar Samarinda (' . count($hasil['koordinat_ditolak']) . '): '
                . implode('; ', $contoh) . ($sisa > 0 ? "; dan {$sisa} lainnya" : '') . '.';
            $perluPerhatian = true;
        }

        return redirect()->route('admin.impor.form')
            ->with($perluPerhatian ? 'info' : 'sukses', $pesan);
    }

    /** Unduh template CSV kosong */
    public function template()
    {
        $isi = "nama,jenis,status_lembaga,kecamatan,kelurahan,jumlah_ruangan,status_gedung,akreditasi_sekolah,akreditasi_perpustakaan,kepala_perpustakaan,kunjungan,lat,lng,cluster\n"
            . "SDN Contoh Samarinda,SD,Negeri,Samarinda Ulu,Dadi Mulya,12,Bangunan Milik Negara,A,Belum Terakreditasi,Nama Kepala S.Pd.,15,-0.4620,117.1260,Sedang\n";

        return response()->streamDownload(function () use ($isi) {
            echo $isi;
        }, 'template_perpustakaan.csv', ['Content-Type' => 'text/csv']);
    }
}
