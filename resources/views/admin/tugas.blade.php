@extends('layouts.app')

@section('judul', 'Daftar Tugas Pembinaan')

@section('content')
<div class="hero-head">
    <div>
        <h1>Daftar Tugas Pembinaan</h1>
        <p>Semua pekerjaan pembinaan yang harus dilakukan, dari semua perpustakaan. Centang kotak jika sudah selesai, maka tugasnya otomatis tercoret. Tugas baru dibuat dari halaman detail tiap perpustakaan.</p>
    </div>
</div>
@include('partials.tab-pembinaan')

<div class="card">
    <form method="GET" action="{{ route('admin.tugas.index') }}" style="display:flex;gap:10px;flex-wrap:wrap;align-items:end">
        <div style="flex:1;min-width:220px">
            <label for="q">Cari nama perpustakaan</label>
            <input type="text" id="q" name="q" value="{{ $cari }}" placeholder="Nama perpustakaan...">
        </div>
        <button class="btn" type="submit">Cari</button>
        <a class="btn btn-light" href="{{ route('admin.tugas.index') }}">Reset</a>
    </form>
</div>

@if ($total === 0)
    <div class="alert alert-info">Belum ada tugas. Buka detail perpustakaan yang perlu dibina (<a href="{{ route('admin.perpustakaan.index', ['status' => 'Belum dibina']) }}">lihat daftarnya</a>), lalu klik "Jadikan semua saran sebagai tugas".</div>
@endif

<div class="board">
    @foreach (['Belum' => 'Belum dikerjakan', 'Diproses' => 'Sedang dikerjakan', 'Selesai' => 'Sudah selesai'] as $status => $judul)
        @php $isi = $kolom->get($status, collect()); @endphp
        <div class="kolom">
            <h3>{{ $judul }} <span class="badge badge-gray">{{ $isi->count() }}</span></h3>
            <ul class="todo">
                @forelse ($isi as $t)
                    <li class="{{ $status === 'Selesai' ? 'selesai' : '' }}">
                        <form method="POST" action="{{ route('admin.tugas.update', $t) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="{{ $status === 'Selesai' ? 'Belum' : 'Selesai' }}">
                            <input class="cek" type="checkbox" data-autosubmit {{ $status === 'Selesai' ? 'checked' : '' }} title="Centang jika sudah selesai">
                        </form>
                        <div style="flex:1;min-width:0">
                            <div class="jd">{{ $t->judul }}</div>
                            <div class="ket"><a href="{{ route('admin.perpustakaan.show', $t->perpustakaan) }}">{{ $t->perpustakaan->nama }}</a></div>
                            @if ($t->tenggat)<div class="ket">Tenggat {{ \App\Support\Format::tgl($t->tenggat) }}</div>@endif
                            @if ($status === 'Selesai' && $t->selesai_pada)<div class="ket">Selesai {{ \App\Support\Format::tgl($t->selesai_pada) }}</div>@endif
                        </div>
                        @if ($status === 'Belum')
                            <form method="POST" action="{{ route('admin.tugas.update', $t) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="Diproses"><button class="btn btn-light btn-sm" type="submit">Mulai kerjakan</button></form>
                        @endif
                    </li>
                @empty
                    <li><span class="hint">Kosong.</span></li>
                @endforelse
            </ul>
        </div>
    @endforeach
</div>
@endsection
