@extends('layouts.app')

@section('judul', 'Peta & Data Perpustakaan')

@section('content')
@php
    $st = fn ($k) => (int) $perStatus->get($k, 0);
    $perluDibina = $st('Belum dibina') + $st('Sedang dibina') + $st('Sudah dibina');
    $segmen = [
        ['Tidak perlu dibina', 'seg-hijau'],
        ['Cukup dipantau', 'seg-abu'],
        ['Belum dibina', 'seg-merah'],
        ['Sedang dibina', 'seg-kuning'],
        ['Sudah dibina', 'seg-biru'],
    ];
@endphp
<div class="hero-head">
    <div>
        <h1>Pembinaan Perpustakaan</h1>
        <p>Pantau perpustakaan yang perlu dibina, lihat lokasinya, dan catat perkembangannya.</p>
    </div>
</div>
@include('partials.tab-pembinaan')

@if ($total > 0)
<div class="grid grid-4 mb">
    <div class="stat"><div class="num">{{ $total }}</div><div class="lbl">Perpustakaan terdata</div></div>
    <div class="stat red"><div class="num">{{ $st('Belum dibina') }}</div><div class="lbl">Perlu dibina, belum ditangani</div></div>
    <div class="stat yellow"><div class="num">{{ $st('Sedang dibina') }}</div><div class="lbl">Sedang dibina</div></div>
    <div class="stat green"><div class="num">{{ $st('Sudah dibina') }}</div><div class="lbl">Sudah selesai dibina</div></div>
</div>

<div class="card">
    <h2>Sejauh Mana Pembinaannya?</h2>
    <p class="ringkas">Dari <b>{{ $total }}</b> perpustakaan, <b>{{ $perluDibina }}</b> perlu dibina.@if ($kendalaBaru > 0) <a href="{{ route('admin.kendala.index', ['status' => 'Baru']) }}">{{ $kendalaBaru }} laporan baru</a> menunggu ditanggapi.@endif</p>
    <div class="bar-seg">
        @foreach ($segmen as [$nama, $kelas])
            @if ($st($nama) > 0)
                <a class="{{ $kelas }}" style="flex-grow:{{ $st($nama) }}" href="{{ route('admin.perpustakaan.index', ['status' => $nama]) }}" title="{{ $nama }}: {{ $st($nama) }}">{{ $st($nama) }}</a>
            @endif
        @endforeach
    </div>
    <div class="legend-seg">
        @foreach ($segmen as [$nama, $kelas])
            <a href="{{ route('admin.perpustakaan.index', ['status' => $nama]) }}"><i class="{{ $kelas }}"></i><b>{{ $nama }}</b> ({{ $st($nama) }})</a>
        @endforeach
    </div>
</div>
@endif

<div class="card filter-bar">
    <form method="GET" action="{{ route('admin.perpustakaan.index') }}" id="form-filter">
        <input type="hidden" name="status" value="{{ $filter['status'] ?? '' }}">

        <label class="lbl-kecil">Status pembinaan (klik untuk memilih)</label>
        <div class="chips">
            @php $semuaKecuali = collect($filter)->except('status')->filter()->all(); @endphp
            <a class="chip-link {{ empty($filter['status']) ? 'on' : '' }}" href="{{ route('admin.perpustakaan.index', $semuaKecuali) }}">Semua <span>{{ $total }}</span></a>
            @foreach (\App\Support\Opsi::STATUS_PEMBINAAN as $s)
                <a class="chip-link {{ ($filter['status'] ?? '') === $s ? 'on' : '' }}" href="{{ route('admin.perpustakaan.index', $semuaKecuali + ['status' => $s]) }}">{{ $s }} <span>{{ (int) $perStatus->get($s, 0) }}</span></a>
            @endforeach
        </div>

        <div class="filter-isi">
            <div class="cari">
                <label for="q">Cari nama perpustakaan</label>
                <input type="text" id="q" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Ketik nama, lalu tekan Enter">
            </div>
            <div>
                <label for="jenis">Jenis</label>
                <select id="jenis" name="jenis" onchange="this.form.submit()">
                    <option value="">Semua jenis</option>
                    @foreach ($jenisList as $j)
                        <option value="{{ $j }}" @selected(($filter['jenis'] ?? '') === $j)>{{ $j }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="kecamatan">Wilayah</label>
                <select id="kecamatan" name="kecamatan" onchange="this.form.submit()">
                    <option value="">Semua kecamatan</option>
                    @foreach ($kecamatanList as $k)
                        <option value="{{ $k }}" @selected(($filter['kecamatan'] ?? '') === $k)>{{ $k }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="radius">Jarak dari Dinas</label>
                <select id="radius" name="radius" onchange="this.form.submit()">
                    <option value="">Semua jarak</option>
                    @foreach ($radiusList as $r)
                        <option value="{{ $r }}" @selected((string) ($filter['radius'] ?? '') === (string) $r)>Dalam {{ $r }} km</option>
                    @endforeach
                </select>
            </div>
            <div class="lebar">
                <label for="tingkat">Keadaan ruangan &amp; kepala perpustakaan</label>
                <select id="tingkat" name="tingkat" onchange="this.form.submit()">
                    <option value="">Semua keadaan</option>
                    @foreach (\App\Support\Prioritas::KETERANGAN_TINGKAT as $t => $ket)
                        <option value="{{ $t }}" @selected((string) ($filter['tingkat'] ?? '') === (string) $t)>{{ $ket }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="filter-aksi">
            <button class="btn btn-sm" type="submit">Cari</button>
            <a href="{{ route('admin.perpustakaan.index') }}">Hapus semua pilihan</a>
            <span class="hint">Pilihan ruangan &amp; kepala hanya berlaku untuk perpustakaan yang perlu dibina.</span>
        </div>
    </form>
</div>

<div class="grid grid-map">
    <div class="card">
        <h2>Daftar Perpustakaan ({{ $rows->count() }})</h2>
        <p class="sub">Yang paling perlu dikunjungi ada di atas; bila sama, yang lebih dekat dari Dinas didahulukan.</p>
        <div class="scroll-list table-wrap">
            <table class="daftar">
                @forelse ($rows as $p)
                    @php
                        $perlu = in_array($p->kondisi_cluster, ['Kurang', 'Perlu Perhatian'], true);
                        $kurang = $perlu ? \App\Support\Rekomendasi::yangKurang($p) : [];
                    @endphp
                    <tr class="klik" data-id="{{ $p->id }}">
                        <td>
                            <div class="baris-atas">
                                <a class="nama" href="{{ route('admin.perpustakaan.show', $p) }}">{{ $p->nama }}</a>
                                {!! \App\Support\Format::badgePembinaan($p->status_pembinaan) !!}
                            </div>
                            <div class="hint tight">{{ collect([$p->jenis, $p->status_lembaga, $p->kecamatan])->filter()->implode(' · ') }}</div>
                            <div class="baris-info">
                                {!! \App\Support\Format::badgeCluster($p->kondisi_cluster) !!}
                                <span class="mini {{ $p->jumlah_ruangan > 0 ? 'ok' : 'no' }}">{{ $p->jumlah_ruangan > 0 ? '✓ Ada ruangan' : '✗ Belum ada ruangan' }}</span>
                                <span class="mini {{ $p->ada_kepala ? 'ok' : 'no' }}">{{ $p->ada_kepala ? '✓ Ada kepala' : '✗ Belum ada kepala' }}</span>
                                <span class="mini jarak">📍 {{ \App\Support\Jarak::teks($p->jarak_km) }}</span>
                            </div>
                            @if ($kurang)<div class="kurang-baris">Kurang: {{ implode(', ', $kurang) }}</div>@endif
                            @if ($p->terakhir_dibina || $p->tugas_count || $p->rencana_terakhir)
                                <div class="lacak">
                                    @if ($p->terakhir_dibina)Dikunjungi {{ \App\Support\Format::tgl($p->terakhir_dibina) }}@endif
                                    @if ($p->tugas_count) &middot; Tugas {{ $p->tugas_selesai }}/{{ $p->tugas_count }}@endif
                                    @if ($p->rencana_terakhir) &middot; Rencana: {{ \Illuminate\Support\Str::limit($p->rencana_terakhir, 60) }}@endif
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td>Tidak ada perpustakaan yang cocok. Coba ubah pilihan penyaringan.</td></tr>
                @endforelse
            </table>
        </div>
    </div>
    <div class="card">
        <h2>Peta Lokasi</h2>
        <div id="peta" class="map"></div>
        <p class="rute-info" id="rute-info">Klik satu perpustakaan (di daftar atau di peta) untuk melihat rute dan jarak dari Dinas.</p>
        <div class="legend">
            <span><i class="dot" style="background:#43a047"></i>Baik</span>
            <span><i class="dot" style="background:#e0a21b"></i>Sedang</span>
            <span><i class="dot" style="background:#f08a24"></i>Kurang</span>
            <span><i class="dot" style="background:#d9503f"></i>Perlu Perhatian</span>
            <span><i class="dot" style="background:#6b7280"></i>Belum dikelompokkan</span>
        </div>
        <p class="hint">Warna titik = kondisi perpustakaan. <b style="color:#0b2f86">&#9632;</b> Biru = kantor Dinas, lingkaran = jarak {{ implode(', ', $radiusList) }} km.</p>
    </div>
</div>
@endsection

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    window.PERPUS = {{ \Illuminate\Support\Js::from($peta) }};
    window.PETA_ID = 'peta';
    window.DINAS = {{ \Illuminate\Support\Js::from($dinas + ['radius' => $radiusList]) }};
    window.DETAIL_URL = {{ \Illuminate\Support\Js::from(route('admin.perpustakaan.show', '__ID__')) }};
</script>
<script src="{{ asset('assets/js/peta.js') }}"></script>
@endpush
