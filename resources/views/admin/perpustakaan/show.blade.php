@extends('layouts.app')

@section('judul', $p->nama)

@section('content')
@php
    $kondisi = \App\Support\Opsi::KONDISI[$p->kondisi_cluster] ?? null;
    $perluDibina = in_array($p->kondisi_cluster, ['Kurang', 'Perlu Perhatian', \App\Support\Opsi::BELUM], true);

    // Tahapan pembinaan perpustakaan ini (otomatis dari tugas dan kunjungan)
    $tahap = [
        ['Sudah dinilai', 'Kondisinya sudah diketahui', true],
        ['Ada rencana', 'Tugas pembinaan sudah dibuat', $tugas->count() > 0],
        ['Sudah dikunjungi', 'Ada catatan kunjungan', $riwayat->count() > 0],
        ['Sedang dikerjakan', 'Tugas mulai dikerjakan', $tugas->whereIn('status', ['Diproses', 'Selesai'])->count() > 0],
        ['Selesai', 'Semua tugas selesai', $p->status_pembinaan === 'Sudah dibina'],
    ];
    $sudahMuncul = false;
@endphp

<div class="hero-head">
    <div>
        <h1><svg class="ic"><use href="#i-book"/></svg>{{ $p->nama }}</h1>
        <p>{{ collect([$p->jenis, $p->status_lembaga, $p->kelurahan, $p->kecamatan])->filter()->implode(' · ') }}</p>
    </div>
    <a class="btn" href="{{ route('admin.perpustakaan.index') }}">&larr; Kembali ke daftar</a>
</div>

<div class="card">
    <h2><svg class="ic"><use href="#i-flow"/></svg>Sejauh Mana Pembinaannya? {!! \App\Support\Format::badgePembinaan($p->status_pembinaan) !!}</h2>
    <div class="stepper">
        @foreach ($tahap as $i => [$judul, $ket, $selesai])
            @php
                $kelas = $selesai ? 'done' : (!$sudahMuncul ? 'now' : '');
                if (!$selesai) { $sudahMuncul = true; }
            @endphp
            <div class="step {{ $kelas }}">
                <div class="bulat">{{ $selesai ? '✓' : $i + 1 }}</div>
                <div class="t">{{ $judul }}</div>
                <div class="s">{{ $ket }}</div>
            </div>
        @endforeach
    </div>
    @unless ($perluDibina)
        <div class="callout"><span class="em">ℹ️</span><div>
            Perpustakaan ini berkondisi <b>{{ $p->kondisi_cluster }}</b> ({{ strtolower($kondisi['kebutuhan'] ?? '') }}).
            Tugas tetap bisa ditambahkan sendiri bila petugas menilai perlu.
        </div></div>
    @endunless
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Yang Perlu Diperhatikan</h2>
        <p style="margin-top:0">
            Kondisi: {!! \App\Support\Format::badgeCluster($p->kondisi_cluster) !!}
        </p>
        @php $kurang = \App\Support\Rekomendasi::yangKurang($p); @endphp
        @if (count($kurang) > 0 && $p->kondisi_cluster !== 'Baik')
            <p><b>Yang masih kurang:</b> {{ implode(', ', $kurang) }}.</p>
        @else
            <p><b>Tidak ada yang mendesak.</b></p>
        @endif
        <p style="margin:0 0 6px">
            <span class="chip {{ $p->jumlah_ruangan > 0 ? 'ok' : 'no' }}">{{ $p->jumlah_ruangan > 0 ? '✓ Ada ruangan' : '✗ Belum ada ruangan' }}</span>
            <span class="chip {{ $p->ada_kepala ? 'ok' : 'no' }}">{{ $p->ada_kepala ? '✓ Ada kepala perpustakaan' : '✗ Belum ada kepala perpustakaan' }}</span>
        </p>

        <h3>Hal yang dinilai</h3>
        <p class="hint tight">Tanda ✓ berarti sudah baik. Tanda ! berarti masih perlu diperbaiki.</p>
        <ul class="ind">
            @foreach ($indikator as $i)
                <li>
                    <span class="tanda {{ $i['baik'] ? 'ok' : 'no' }}">{{ $i['baik'] ? '✓' : '!' }}</span>
                    <div><span class="nm">{{ $i['nama'] }}:</span> <span class="vl">{{ $i['nilai'] }}</span><br><span class="ct">{{ $i['catatan'] }}</span></div>
                </li>
            @endforeach
        </ul>
        <p class="hint">Arti istilah ada di menu <a href="{{ route('admin.panduan') }}#kondisi">Arti Istilah</a>.</p>
    </div>

    <div class="card">
        <h2><svg class="ic"><use href="#i-map"/></svg>Lokasi &amp; Data</h2>
        @if ($p->lat !== null && $p->lng !== null)
            <div id="peta" class="map map-sm"></div>
            <p class="rute-info" id="rute-info"></p>
        @else
            <p class="hint">Koordinat belum diisi, jadi lokasi belum tampil di peta. Lengkapi kolom lat dan lng lewat menu Unggah Data.</p>
        @endif
        <dl class="kv mt">
            <dt>Alamat</dt><dd>{{ $p->alamat ?: '-' }}</dd>
            <dt>Jarak dari Dinas</dt><dd>{{ \App\Support\Jarak::teks($p->jarak_km) }} <span class="hint">(garis lurus)</span></dd>
            <dt>Koordinat</dt><dd>{{ $p->lat !== null ? $p->lat . ', ' . $p->lng : 'Belum diisi' }}</dd>
            <dt>Terakhir dibina</dt><dd>{{ \App\Support\Format::tgl($p->terakhir_dibina) }}</dd>
            <dt>Asal data</dt><dd>Pendataan mandiri oleh perpustakaan (belum diverifikasi)</dd>
        </dl>
    </div>
</div>

<div class="card" id="tugas">
    <h2><svg class="ic"><use href="#i-check"/></svg>Tugas Pembinaan
        <span class="badge badge-gray" style="margin-left:auto">{{ $tugas->where('status', 'Selesai')->count() }}/{{ $tugas->count() }} selesai</span>
    </h2>

    @if ($tugas->isNotEmpty())
        <ul class="todo">
            @foreach ($tugas as $t)
                <li class="{{ $t->status === 'Selesai' ? 'selesai' : '' }}">
                    <form method="POST" action="{{ route('admin.tugas.update', $t) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="{{ $t->status === 'Selesai' ? 'Belum' : 'Selesai' }}">
                        <input class="cek" type="checkbox" data-autosubmit {{ $t->status === 'Selesai' ? 'checked' : '' }} title="Centang jika sudah selesai">
                    </form>
                    <div style="flex:1;min-width:0">
                        <div class="jd">{{ $t->judul }}</div>
                        @if ($t->keterangan)<div class="ket">{{ $t->keterangan }}</div>@endif
                        <div class="ket">
                            {!! \App\Support\Format::badgeTugas($t->status) !!}
                            @if ($t->tenggat) Tenggat {{ \App\Support\Format::tgl($t->tenggat) }} @endif
                            @if ($t->status === 'Selesai' && $t->selesai_pada) &middot; Selesai {{ \App\Support\Format::tgl($t->selesai_pada) }} @endif
                        </div>
                    </div>
                    <div class="aksi">
                        @if ($t->status === 'Belum')
                            <form method="POST" action="{{ route('admin.tugas.update', $t) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="Diproses"><button class="btn btn-light btn-sm" type="submit">Mulai</button></form>
                        @endif
                        <form method="POST" action="{{ route('admin.tugas.destroy', $t) }}">@csrf @method('DELETE')<button class="btn btn-light btn-sm" type="submit" data-confirm="Hapus tugas ini?">Hapus</button></form>
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <p class="hint">Belum ada tugas untuk perpustakaan ini.</p>
    @endif

    @if (count($saran) > 0)
        <div class="callout"><span class="em">💡</span><div style="flex:1">
            <b>Saran langkah dari sistem</b> (berdasarkan hal yang masih kurang di atas):
            <ul style="margin:6px 0 10px;padding-left:18px">
                @foreach ($saran as $s)
                    <li><b>{{ $s['judul'] }}</b> &ndash; {{ $s['keterangan'] }}</li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('admin.perpustakaan.tugas.otomatis', $p) }}">
                @csrf
                <button class="btn btn-green btn-sm" type="submit">Jadikan semua saran sebagai tugas</button>
            </form>
        </div></div>
    @endif

    <details class="toggle" style="margin-top:12px">
        <summary>+ Tambah tugas sendiri</summary>
        <div class="isi">
            <form method="POST" action="{{ route('admin.perpustakaan.tugas', $p) }}">
                @csrf
                <div class="form-row">
                    <label for="judul">Tugas</label>
                    <input type="text" id="judul" name="judul" value="{{ old('judul') }}" required minlength="3" maxlength="150" placeholder="Contoh: Antar buku bacaan anak">
                    @error('judul') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <div class="form-row">
                    <label for="keterangan">Keterangan (boleh kosong)</label>
                    <textarea id="keterangan" name="keterangan" maxlength="1000">{{ old('keterangan') }}</textarea>
                </div>
                <div class="form-row">
                    <label for="tenggat">Tenggat (boleh kosong)</label>
                    <input type="date" id="tenggat" name="tenggat" value="{{ old('tenggat') }}">
                    @error('tenggat') <div class="field-error">{{ $message }}</div> @enderror
                </div>
                <button class="btn" type="submit">Simpan tugas</button>
            </form>
        </div>
    </details>
</div>

<div class="grid grid-2" id="riwayat">
    <div class="card">
        <h2><svg class="ic"><use href="#i-clock"/></svg>Catatan Kunjungan</h2>
        @if ($riwayat->isNotEmpty())
            <ul class="timeline">
                @foreach ($riwayat as $r)
                    <li>
                        <div class="when">{{ \App\Support\Format::tgl($r->tanggal) }} &middot; {{ $r->petugas }}</div>
                        <strong>{{ $r->jenis_kegiatan }}</strong><br>
                        <b>Hasil:</b> {!! nl2br(e($r->catatan)) !!}
                        @if ($r->rencana)<br><b>Rencana berikutnya:</b> {!! nl2br(e($r->rencana)) !!}@endif
                    </li>
                @endforeach
            </ul>
        @else
            <p class="hint">Belum ada kunjungan yang dicatat. Catat kunjungan pertama lewat formulir di sebelah.</p>
        @endif
    </div>
    <div class="card">
        <h2>Catat Kunjungan Baru</h2>
        <form method="POST" action="{{ route('admin.perpustakaan.riwayat', $p) }}">
            @csrf
            <div class="form-row">
                <label for="tanggal">Tanggal kunjungan</label>
                <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                @error('tanggal') <div class="field-error">{{ $message }}</div> @enderror
            </div>
            <div class="form-row">
                <label for="jenis_kegiatan">Jenis kegiatan</label>
                <select id="jenis_kegiatan" name="jenis_kegiatan" required>
                    @foreach (\App\Support\Opsi::JENIS_KEGIATAN as $j)
                        <option value="{{ $j }}" @selected(old('jenis_kegiatan') === $j)>{{ $j }}</option>
                    @endforeach
                </select>
                @error('jenis_kegiatan') <div class="field-error">{{ $message }}</div> @enderror
            </div>
            <div class="form-row">
                <label for="catatan">Hasil kunjungan</label>
                <textarea id="catatan" name="catatan" required minlength="5" placeholder="Apa yang ditemukan / dilakukan...">{{ old('catatan') }}</textarea>
                @error('catatan') <div class="field-error">{{ $message }}</div> @enderror
            </div>
            <div class="form-row">
                <label for="rencana">Rencana berikutnya (boleh kosong)</label>
                <textarea id="rencana" name="rencana" placeholder="Langkah berikutnya, jadwal kunjungan lanjutan...">{{ old('rencana') }}</textarea>
                @error('rencana') <div class="field-error">{{ $message }}</div> @enderror
            </div>
            <button class="btn btn-green" type="submit">Simpan Kunjungan</button>
        </form>
    </div>
</div>

<div class="card">
    <h2><svg class="ic"><use href="#i-alert"/></svg>Laporan Kendala dari Perpustakaan Ini</h2>
    @if ($kendala->isNotEmpty())
        <div class="table-wrap"><table>
            <tr><th>Tanggal</th><th>Kategori</th><th>Kendala</th><th>Status</th></tr>
            @foreach ($kendala as $k)
                <tr>
                    <td>{{ \App\Support\Format::tgl($k->created_at) }}</td>
                    <td>{{ $k->kategori }}</td>
                    <td><strong>{{ $k->judul }}</strong><br>{{ $k->deskripsi }}</td>
                    <td>{!! \App\Support\Format::badgeStatus($k->status) !!}</td>
                </tr>
            @endforeach
        </table></div>
    @else
        <p class="hint">Belum ada kendala yang disampaikan.</p>
    @endif
</div>
@endsection

@if ($p->lat !== null && $p->lng !== null)
    @push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    @endpush

    @push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        window.PERPUS = {{ \Illuminate\Support\Js::from($peta) }};
        window.PETA_ID = 'peta';
        window.DINAS = {{ \Illuminate\Support\Js::from($dinas) }};
        window.RUTE_OTOMATIS = true;
        window.DETAIL_URL = null;
    </script>
    <script src="{{ asset('assets/js/peta.js') }}"></script>
    @endpush
@endif
