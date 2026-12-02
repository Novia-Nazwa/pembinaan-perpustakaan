@extends('layouts.app')

@section('judul', 'Laporan dari Perpustakaan')

@section('content')
<div class="page-head">
    <div>
        <h1>Laporan dari Perpustakaan</h1>
        <p>Kendala dan kebutuhan yang disampaikan langsung oleh pengelola perpustakaan lewat halaman publik. Beri tanggapan dan ubah statusnya setelah ditangani.</p>
    </div>
    <div>
        <a class="btn btn-sm {{ $status ? 'btn-light' : '' }}" href="{{ route('admin.kendala.index') }}">Semua</a>
        @foreach (\App\Support\Opsi::STATUS_KENDALA as $s)
            <a class="btn btn-sm {{ $status === $s ? '' : 'btn-light' }}" href="{{ route('admin.kendala.index', ['status' => $s]) }}">{{ $s }}</a>
        @endforeach
    </div>
</div>

@forelse ($rows as $k)
    <div class="card">
        <div>
            <strong class="judul-kecil">{{ $k->judul }}</strong>
            {!! \App\Support\Format::badgeStatus($k->status) !!}
            <span class="badge badge-blue">{{ $k->kategori }}</span><br>
            @if ($k->perpustakaan)
                <a href="{{ route('admin.perpustakaan.show', $k->perpustakaan) }}">{{ $k->perpustakaan->nama }}</a>
                <span class="hint">&middot; {{ $k->perpustakaan->jenis }} &middot; {{ $k->perpustakaan->kecamatan }} &middot; {{ \App\Support\Format::tgl($k->created_at) }}
                @if ($k->kontak) &middot; Kontak: {{ $k->kontak }} @endif</span>
            @endif
        </div>
        <p>{!! nl2br(e($k->deskripsi)) !!}</p>
        <form method="POST" action="{{ route('admin.kendala.update', $k) }}" class="grid" style="grid-template-columns:160px 1fr auto;align-items:end">
            @csrf
            @method('PATCH')
            <div>
                <label>Status</label>
                <select name="status">
                    @foreach (\App\Support\Opsi::STATUS_KENDALA as $s)
                        <option value="{{ $s }}" @selected($k->status === $s)>{{ $s }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Tanggapan / tindak lanjut</label>
                <input type="text" name="tanggapan" value="{{ $k->tanggapan }}" placeholder="Contoh: dijadwalkan bintek bulan depan">
            </div>
            <button class="btn" type="submit">Simpan</button>
        </form>
    </div>
@empty
    <div class="card">Belum ada laporan{{ $status ? ' dengan status ' . $status : '' }}.</div>
@endforelse
@endsection
