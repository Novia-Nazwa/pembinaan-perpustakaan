@extends('layouts.app')

@section('judul', 'Catatan Kunjungan')

@section('content')
<div class="hero-head">
    <div>
        <h1>Catatan Kunjungan</h1>
        <p>Semua kunjungan dan kegiatan pembinaan yang sudah dicatat: kapan dilakukan, apa hasilnya, dan rencana berikutnya. Catatan baru dibuat dari halaman detail tiap perpustakaan.</p>
    </div>
    <form method="GET" action="{{ route('admin.riwayat.index') }}" style="display:flex;gap:8px;align-items:center">
        <select name="jenis_kegiatan" onchange="this.form.submit()">
            <option value="">Semua kegiatan</option>
            @foreach (\App\Support\Opsi::JENIS_KEGIATAN as $j)
                <option value="{{ $j }}" @selected($jenis === $j)>{{ $j }}</option>
            @endforeach
        </select>
    </form>
</div>
@include('partials.tab-pembinaan')

<div class="card">
    <div class="table-wrap"><table>
        <tr><th>Tanggal</th><th>Perpustakaan</th><th>Kegiatan</th><th>Hasil</th><th>Rencana berikutnya</th><th>Petugas</th></tr>
        @forelse ($rows as $r)
            <tr>
                <td>{{ \App\Support\Format::tgl($r->tanggal) }}</td>
                <td>
                    @if ($r->perpustakaan)
                        <a href="{{ route('admin.perpustakaan.show', $r->perpustakaan) }}">{{ $r->perpustakaan->nama }}</a><br>
                        <span class="hint">{{ $r->perpustakaan->kecamatan }}</span>
                    @endif
                </td>
                <td><span class="badge badge-blue">{{ $r->jenis_kegiatan }}</span></td>
                <td>{!! nl2br(e($r->catatan)) !!}</td>
                <td>{!! nl2br(e($r->rencana ?: '-')) !!}</td>
                <td>{{ $r->petugas }}</td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada kunjungan yang dicatat.</td></tr>
        @endforelse
    </table></div>
</div>
@endsection
