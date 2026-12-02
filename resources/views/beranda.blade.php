@extends('layouts.app')

@section('judul', 'Peta Perpustakaan Binaan')

@section('content')
<div class="hero">
    <h1>Perpustakaan Binaan Kota Samarinda</h1>
    <p>Daftar dan lokasi perpustakaan sekolah, kelurahan, dan Taman Bacaan Masyarakat (TBM) yang dibina oleh Dinas Perpustakaan dan Kearsipan Kota Samarinda.
    Pengelola perpustakaan dapat menyampaikan kendala langsung kepada dinas.</p>
    <a class="btn btn-green" href="{{ route('lapor') }}">Sampaikan Kendala atau Kebutuhan</a>
</div>

@if ($total === 0)
    <div class="alert alert-info">Data perpustakaan belum tersedia.</div>
@endif

<div class="card">
    <form method="GET" action="{{ route('beranda') }}" class="filters" style="grid-template-columns:2fr 1fr 1fr auto">
        <div>
            <label for="q">Cari nama perpustakaan</label>
            <input type="text" id="q" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Ketik nama, misalnya SDN 001...">
        </div>
        <div>
            <label for="jenis">Jenis</label>
            <select id="jenis" name="jenis">
                <option value="">Semua jenis</option>
                @foreach ($jenisList as $j)
                    <option value="{{ $j }}" @selected(($filter['jenis'] ?? '') === $j)>{{ $j }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="kecamatan">Kecamatan</label>
            <select id="kecamatan" name="kecamatan">
                <option value="">Semua kecamatan</option>
                @foreach ($kecamatanList as $k)
                    <option value="{{ $k }}" @selected(($filter['kecamatan'] ?? '') === $k)>{{ $k }}</option>
                @endforeach
            </select>
        </div>
        <div style="display:flex;gap:8px">
            <button class="btn" type="submit">Cari</button>
            <a class="btn btn-light" href="{{ route('beranda') }}">Reset</a>
        </div>
    </form>
</div>

<div class="grid grid-map">
    <div class="card">
        <h2>Daftar Perpustakaan ({{ $rows->count() }})</h2>
        <p class="sub">Klik nama untuk melihat lokasinya di peta.</p>
        <div class="scroll-list table-wrap">
            <table>
                @forelse ($rows as $p)
                    <tr class="klik" data-id="{{ $p->id }}">
                        <td>
                            <strong>{{ $p->nama }}</strong><br>
                            <span class="hint">{{ collect([$p->jenis, $p->status_lembaga, $p->kecamatan])->filter()->implode(' · ') }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td>Tidak ada perpustakaan yang cocok dengan pencarian.</td></tr>
                @endforelse
            </table>
        </div>
    </div>
    <div class="card">
        <h2>Peta Lokasi</h2>
        <div id="peta" class="map"></div>
        <p class="hint">Setiap titik biru adalah satu perpustakaan binaan. Klik titik untuk melihat nama dan alamatnya.</p>
    </div>
</div>

@if ($total > 0)
<div class="card" id="grafik">
    <h2>Jumlah Perpustakaan Binaan</h2>
    <div class="pilih-grafik" role="tablist">
        @foreach (array_keys($grafik) as $i => $nama)
            <button type="button" class="{{ $i === 0 ? 'on' : '' }}" data-grafik="{{ $i }}">{{ $nama }}</button>
        @endforeach
    </div>
    @foreach ($grafik as $nama => $baris)
        @php $maks = max(1, collect($baris)->max('n')); @endphp
        <div class="grafik" data-panel="{{ $loop->index }}" @if (!$loop->first) hidden @endif>
            <p class="judul-grafik">Jumlah tiap kategori: {{ $nama }}</p>
            @foreach ($baris as $b)
                <div class="g-baris">
                    <span class="g-label" title="{{ $b['label'] }}">{{ $b['label'] }}</span>
                    <span class="g-lajur"><span class="g-batang" style="width:{{ round($b['n'] / $maks * 100, 1) }}%"></span></span>
                    <span class="g-nilai">{{ $b['n'] }} <small>({{ number_format($b['n'] / $total * 100, 1, ',', '.') }}%)</small></span>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
@endif
@endsection

@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    window.PERPUS = {{ \Illuminate\Support\Js::from($peta) }};
    window.PETA_ID = 'peta';
    window.DETAIL_URL = null;
</script>
<script src="{{ asset('assets/js/peta.js') }}"></script>
@endpush
