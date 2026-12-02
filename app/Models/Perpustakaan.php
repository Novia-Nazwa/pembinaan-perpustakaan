<?php

namespace App\Models;

use App\Support\Jarak;
use App\Support\Opsi;
use App\Support\Prioritas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Perpustakaan extends Model
{
    protected $table = 'perpustakaan';

    protected $guarded = [];

    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
        'jarak_km' => 'float',
        'jumlah_ruangan' => 'integer',
        'ada_kepala' => 'boolean',
        'kunjungan' => 'float',
        'tingkat_prioritas' => 'integer',
        'terakhir_dibina' => 'date',
    ];

    /**
     * Setiap kali data disimpan (impor CSV maupun edit), tingkat prioritas dihitung ulang
     * oleh sistem memakai aturan di app/Support/Prioritas.php.
     */
    protected static function booted(): void
    {
        static::saving(function (Perpustakaan $p) {
            $p->ada_kepala = Prioritas::adaKepala($p->kepala_perpustakaan);

            $jumlah = $p->jumlah_ruangan === null ? null : (int) $p->jumlah_ruangan;
            [$tingkat, $alasan] = Prioritas::hitung($jumlah, $p->kepala_perpustakaan, $p->kondisi_cluster);

            // Jarak dari kantor Dinas dihitung otomatis dari koordinat.
            $p->jarak_km = Jarak::dariDinas($p->lat, $p->lng);

            $p->tingkat_prioritas = $tingkat;
            $p->alasan_prioritas = $alasan;

            // Status awal mengikuti kondisi cluster; status "Sedang/Sudah dibina" tidak ditimpa oleh impor.
            if (!$p->exists || !$p->status_pembinaan || in_array($p->status_pembinaan, Opsi::STATUS_AWAL, true)) {
                $p->status_pembinaan = Opsi::statusAwal($p->kondisi_cluster);
            }
        });
    }

    public function kendala(): HasMany
    {
        return $this->hasMany(Kendala::class, 'perpustakaan_id');
    }

    public function tugas(): HasMany
    {
        return $this->hasMany(Tugas::class, 'perpustakaan_id');
    }

    /** Hitung status pembinaan dari tugas dan kunjungan, lalu simpan bila berubah. */
    public function segarkanStatus(): void
    {
        $total = $this->tugas()->count();
        $selesai = $this->tugas()->where('status', 'Selesai')->count();
        $kunjungan = $this->riwayat()->count();

        if ($total > 0 && $selesai === $total) {
            $status = 'Sudah dibina';
        } elseif ($total > $selesai || $kunjungan > 0) {
            $status = 'Sedang dibina';
        } else {
            $status = Opsi::statusAwal($this->kondisi_cluster);
        }

        if ($status !== $this->status_pembinaan) {
            $this->forceFill(['status_pembinaan' => $status])->saveQuietly();
        }
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(Riwayat::class, 'perpustakaan_id');
    }

    /** Filter daftar: q (nama), jenis, status_lembaga, kecamatan, cluster, tingkat, status (status pembinaan) */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when(!empty($f['q']), fn ($x) => $x->where('nama', 'like', '%' . $f['q'] . '%'))
            ->when(!empty($f['jenis']), fn ($x) => $x->where('jenis', $f['jenis']))
            ->when(!empty($f['status_lembaga']), fn ($x) => $x->where('status_lembaga', $f['status_lembaga']))
            ->when(!empty($f['kecamatan']), fn ($x) => $x->where('kecamatan', $f['kecamatan']))
            ->when(!empty($f['cluster']), fn ($x) => $x->where('kondisi_cluster', $f['cluster']))
            ->when(!empty($f['tingkat']), function ($x) use ($f) {
                return $f['tingkat'] === 'belum'
                    ? $x->whereNull('tingkat_prioritas')
                    : $x->where('tingkat_prioritas', (int) $f['tingkat']);
            })
            ->when(!empty($f['status']), fn ($x) => $x->where('status_pembinaan', $f['status']))
            ->when(!empty($f['radius']), fn ($x) => $x->whereNotNull('jarak_km')->where('jarak_km', '<=', (float) $f['radius']));
    }

    /**
     * Urutan daftar = skala prioritas:
     * tingkat prioritas (1 dahulu; yang tidak perlu dibina / belum dinilai terakhir),
     * lalu kondisi cluster yang paling lemah, lalu yang JARAKNYA lebih dekat dari Dinas, lalu nama.
     */
    public function scopeUrut(Builder $q): Builder
    {
        return $q->orderByRaw('CASE WHEN tingkat_prioritas IS NULL THEN 9 ELSE tingkat_prioritas END')
            ->orderByRaw("CASE kondisi_cluster WHEN 'Perlu Perhatian' THEN 0 WHEN 'Kurang' THEN 1 WHEN 'Sedang' THEN 2 WHEN 'Baik' THEN 3 ELSE 4 END")
            ->orderByRaw('CASE WHEN jarak_km IS NULL THEN 1 ELSE 0 END')
            ->orderBy('jarak_km')
            ->orderBy('nama');
    }

    /** Data peta untuk halaman PUBLIK: hanya nama, jenis, wilayah, dan koordinat (tanpa kondisi / status pembinaan). */
    public static function untukPetaPublik($rows): array
    {
        return collect($rows)->map(fn ($p) => [
            'id' => $p->id,
            'nama' => $p->nama,
            'jenis' => $p->jenis,
            'kecamatan' => $p->kecamatan,
            'alamat' => $p->alamat ?: ($p->kelurahan ? 'Kel. ' . $p->kelurahan : ''),
            'lat' => $p->lat,
            'lng' => $p->lng,
        ])->values()->all();
    }

    /** Data minimal untuk peta (dikirim sebagai JSON ke JavaScript). Nama kepala tidak ikut dikirim. */
    public static function untukPeta($rows): array
    {
        return collect($rows)->map(fn ($p) => [
            'id' => $p->id,
            'nama' => $p->nama,
            'jenis' => $p->jenis,
            'kecamatan' => $p->kecamatan,
            'alamat' => $p->alamat ?: ($p->kelurahan ? 'Kel. ' . $p->kelurahan : ''),
            'kondisi' => $p->kondisi_cluster,
            'status' => $p->status_pembinaan,
            'jarak' => $p->jarak_km === null ? null : Jarak::teks($p->jarak_km),
            'lat' => $p->lat,
            'lng' => $p->lng,
        ])->values()->all();
    }
}
