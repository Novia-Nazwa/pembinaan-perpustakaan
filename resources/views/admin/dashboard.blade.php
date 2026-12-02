@extends('layouts.app')

@section('judul', 'Dashboard Pembinaan')

@section('content')
@php
    $c = fn ($k) => (int) $perCluster->get($k, 0);
    $st = fn ($k) => (int) $perStatus->get($k, 0);
    $baik = $c('Baik'); $sedang = $c('Sedang'); $kurang = $c('Kurang'); $perlu = $c('Perlu Perhatian');
    $perluDibina = $kurang + $perlu;
    $belumDibina = $st('Belum dibina'); $sedangDibina = $st('Sedang dibina'); $selesaiDibina = $st('Selesai dibina');
    $dikelompokkan = $total - $c(\App\Support\Opsi::BELUM);
    $persen = fn ($n) => $total ? round($n / $total * 100) : 0;
    $tugasSelesai = (int) $perTugas->get('Selesai', 0);
    $tugasTotal = (int) $perTugas->sum();
@endphp

<div class="hero-head">
    <div>
        <h1><svg class="ic"><use href="#i-grid"/></svg>Dashboard Pembinaan</h1>
        <p>Pantau kondisi perpustakaan binaan, siapa yang perlu dibina lebih dulu, dan sejauh mana pembinaan berjalan.</p>
    </div>
    <a class="btn" href="{{ route('admin.perpustakaan.index') }}">Buka Peta &amp; Data</a>
</div>

@if ($total === 0)
    <div class="alert alert-info">Belum ada data. Masukkan data perpustakaan lewat menu <a href="{{ route('admin.impor.form') }}"><strong>Impor Data</strong></a>.</div>
@else
<div class="story">
    Dari <b>{{ $total }}</b> perpustakaan yang terdata, <b>{{ $baik }}</b> sudah berkondisi baik dan <b>tidak perlu pembinaan</b>,
    <b>{{ $sedang }}</b> cukup <b>dipantau</b>, dan <b>{{ $perluDibina }}</b> <b>perlu dibina</b>
    ({{ $perlu }} di antaranya perlu pembinaan intensif).
    @if ($perluDibina > 0)
        Dari yang perlu dibina, <b>{{ $belumDibina }}</b> belum ditangani, <b>{{ $sedangDibina }}</b> sedang berjalan, dan <b>{{ $selesaiDibina }}</b> sudah selesai.
    @endif
</div>

<div class="card">
    <h2><svg class="ic"><use href="#i-flow"/></svg>Alur Pembinaan</h2>
    <div class="stepper">
        <div class="step done"><div class="bulat">{{ $total }}</div><div class="t">Data terkumpul</div><div class="s">perpustakaan terdata</div></div>
        <div class="step {{ $dikelompokkan > 0 ? 'done' : '' }}"><div class="bulat">{{ $dikelompokkan }}</div><div class="t">Dikelompokkan</div><div class="s">sudah dinilai kondisinya</div></div>
        <div class="step {{ $perluDibina > 0 ? 'done' : '' }}"><div class="bulat">{{ $perluDibina }}</div><div class="t">Perlu dibina</div><div class="s">kondisi Kurang / Perlu Perhatian</div></div>
        <div class="step {{ $sedangDibina > 0 ? 'now' : '' }}"><div class="bulat">{{ $sedangDibina }}</div><div class="t">Sedang dibina</div><div class="s">ada tugas / kunjungan berjalan</div></div>
        <div class="step {{ $selesaiDibina > 0 ? 'done' : '' }}"><div class="bulat">{{ $selesaiDibina }}</div><div class="t">Selesai dibina</div><div class="s">semua tugas tuntas</div></div>
    </div>
</div>

<div class="grid grid-4" style="margin-bottom:18px">
    <div class="stat red"><div class="num">{{ $belumDibina }}</div><div class="lbl">Perlu dibina, belum ditangani</div></div>
    <div class="stat yellow"><div class="num">{{ $sedangDibina }}</div><div class="lbl">Sedang dibina</div></div>
    <div class="stat"><div class="num">{{ $tugasSelesai }}/{{ $tugasTotal }}</div><div class="lbl">Tugas tindak lanjut selesai</div></div>
    <div class="stat orange"><div class="num">{{ $kendalaBaru }}</div><div class="lbl">Kendala baru dari perpustakaan</div></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Kondisi Perpustakaan <a class="btn btn-light btn-sm" style="margin-left:auto" href="{{ route('admin.panduan') }}#kondisi">Apa artinya?</a></h2>
        @foreach ([['Baik', 'c-green', $baik, 'Mandiri'], ['Sedang', 'c-yellow', $sedang, 'Dipantau'], ['Kurang', 'c-orange', $kurang, 'Perlu dibina'], ['Perlu Perhatian', 'c-red', $perlu, 'Dibina intensif']] as [$nama, $warna, $n, $ket])
            <div class="bar-row">
                <div class="bar-label">{{ $nama }}<br><span class="hint">{{ $ket }}</span></div>
                <div class="bar-track"><div class="bar-fill {{ $warna }}" style="width:{{ $persen($n) }}%"></div></div>
                <div class="bar-val">{{ $n }}</div>
            </div>
        @endforeach
        @if ($c(\App\Support\Opsi::BELUM) > 0)
            <div class="bar-row">
                <div class="bar-label">Belum dikelompokkan</div>
                <div class="bar-track"><div class="bar-fill c-gray" style="width:{{ $persen($c(\App\Support\Opsi::BELUM)) }}%"></div></div>
                <div class="bar-val">{{ $c(\App\Support\Opsi::BELUM) }}</div>
            </div>
        @endif
        <p class="hint">Hasil pengelompokan (clustering) berdasarkan jumlah ruangan, status gedung, akreditasi sekolah, akreditasi perpustakaan, dan kunjungan.</p>
    </div>

    <div class="card">
        <h2>Urutan Pembinaan <a class="btn btn-light btn-sm" style="margin-left:auto" href="{{ route('admin.panduan') }}#prioritas">Apa artinya?</a></h2>
        @php $dinilai = (int) $perTingkat->sum(); @endphp
        @foreach (\App\Support\Prioritas::KETERANGAN_TINGKAT as $t => $ket)
            @php $n = (int) $perTingkat->get($t, 0); @endphp
            <div class="bar-row">
                <div class="bar-label" style="width:230px"><b>Prioritas {{ $t }}</b><br><span class="hint">{{ $ket }}</span></div>
                <div class="bar-track"><div class="bar-fill c-blue" style="width:{{ $perluDibina ? round($n / $perluDibina * 100) : 0 }}%"></div></div>
                <div class="bar-val">{{ $n }}</div>
            </div>
        @endforeach
        <p class="hint">Hanya untuk {{ $perluDibina }} perpustakaan yang perlu dibina. Prioritas 1 = didahulukan. Perpustakaan berkondisi Baik / Sedang tidak masuk antrean.</p>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2><svg class="ic"><use href="#i-flow"/></svg>Antrean Pembinaan Teratas</h2>
        <div class="table-wrap"><table>
            <tr><th>Perpustakaan</th><th>Prioritas</th><th>Kondisi</th><th>Status</th></tr>
            @forelse ($antrean as $p)
                <tr>
                    <td><a href="{{ route('admin.perpustakaan.show', $p) }}">{{ $p->nama }}</a><br><span class="hint">{{ $p->kecamatan }}</span></td>
                    <td>{!! \App\Support\Format::badgeTingkat($p->tingkat_prioritas, $p->alasan_prioritas) !!}</td>
                    <td>{!! \App\Support\Format::badgeCluster($p->kondisi_cluster) !!}</td>
                    <td>{!! \App\Support\Format::badgePembinaan($p->status_pembinaan) !!}</td>
                </tr>
            @empty
                <tr><td colspan="4">Tidak ada antrean pembinaan.</td></tr>
            @endforelse
        </table></div>
        <p style="margin:10px 0 0"><a href="{{ route('admin.perpustakaan.index', ['status' => 'Belum dibina']) }}">Lihat semua yang belum dibina &rarr;</a></p>
    </div>

    <div class="card">
        <h2><svg class="ic"><use href="#i-check"/></svg>Tugas yang Sedang Berjalan</h2>
        @forelse ($tugasAktif as $t)
            <div style="padding:8px 0;border-bottom:1px solid var(--line)">
                <strong>{{ $t->judul }}</strong> {!! \App\Support\Format::badgeTugas($t->status) !!}<br>
                <span class="hint"><a href="{{ route('admin.perpustakaan.show', $t->perpustakaan) }}">{{ $t->perpustakaan->nama }}</a>@if ($t->tenggat) &middot; tenggat {{ \App\Support\Format::tgl($t->tenggat) }}@endif</span>
            </div>
        @empty
            <p class="hint">Belum ada tugas. Buka detail perpustakaan yang perlu dibina, lalu klik "Buat semua tugas dari saran".</p>
        @endforelse
        <p style="margin:10px 0 0"><a href="{{ route('admin.tugas.index') }}">Buka papan tugas &rarr;</a></p>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h2>Persebaran per Jenis</h2>
        @foreach ($perJenis as $j => $n)
            <div class="bar-row">
                <div class="bar-label">{{ $j ?: '(kosong)' }}</div>
                <div class="bar-track"><div class="bar-fill c-blue" style="width:{{ $persen($n) }}%"></div></div>
                <div class="bar-val">{{ $n }}</div>
            </div>
        @endforeach
    </div>
    <div class="card">
        <h2>Persebaran per Kecamatan</h2>
        @php $maxKec = max(1, (int) $perKecamatan->max()); @endphp
        @foreach ($perKecamatan as $k => $n)
            <div class="bar-row">
                <div class="bar-label">{{ $k ?: '(kosong)' }}</div>
                <div class="bar-track"><div class="bar-fill c-blue" style="width:{{ round($n / $maxKec * 100) }}%"></div></div>
                <div class="bar-val">{{ $n }}</div>
            </div>
        @endforeach
    </div>
</div>

<div class="card">
    <h2><svg class="ic"><use href="#i-alert"/></svg>Kendala Terbaru dari Perpustakaan</h2>
    <div class="table-wrap"><table>
        <tr><th>Perpustakaan</th><th>Kendala</th><th>Status</th></tr>
        @forelse ($kendalaTerbaru as $k)
            <tr>
                <td>{{ $k->perpustakaan->nama ?? '-' }}</td>
                <td>{{ $k->judul }}<br><span class="hint">{{ \App\Support\Format::tgl($k->created_at) }}</span></td>
                <td>{!! \App\Support\Format::badgeStatus($k->status) !!}</td>
            </tr>
        @empty
            <tr><td colspan="3">Belum ada kendala yang masuk.</td></tr>
        @endforelse
    </table></div>
    <p style="margin:10px 0 0"><a href="{{ route('admin.kendala.index') }}">Lihat semua kendala &rarr;</a></p>
</div>
@endif
@endsection
