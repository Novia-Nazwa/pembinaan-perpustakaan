@extends('layouts.app')

@section('judul', 'Arti Istilah')

@section('content')
<div class="hero-head">
    <div>
        <h1>Arti Istilah</h1>
        <p>Penjelasan singkat istilah yang dipakai di aplikasi ini.</p>
    </div>
</div>

<div class="card" id="kondisi">
    <h2>Kondisi perpustakaan</h2>
    <p class="sub">Dinilai dari ruangan, gedung, akreditasi, dan jumlah kunjungan. Data diisi sendiri oleh perpustakaan.</p>
    <div class="table-wrap"><table>
        <tr><th>Kondisi</th><th>Yang perlu diperhatikan</th><th>Dibina?</th></tr>
        @foreach (['Perlu Perhatian', 'Kurang', 'Sedang', 'Baik'] as $k)
            @php $i = \App\Support\Opsi::KONDISI[$k]; @endphp
            <tr>
                <td>{!! \App\Support\Format::badgeCluster($k) !!}</td>
                <td>{{ $i['perhatian'] }}</td>
                <td><b>{{ $i['kebutuhan'] }}</b></td>
            </tr>
        @endforeach
    </table></div>
</div>

<div class="card" id="status">
    <h2>Status pembinaan</h2>
    <div class="table-wrap"><table>
        <tr><th>Status</th><th>Artinya</th></tr>
        <tr><td>{!! \App\Support\Format::badgePembinaan('Belum dibina') !!}</td><td>Perlu dibina, belum ada tugas atau kunjungan.</td></tr>
        <tr><td>{!! \App\Support\Format::badgePembinaan('Sedang dibina') !!}</td><td>Sudah ada kunjungan atau tugas yang belum selesai.</td></tr>
        <tr><td>{!! \App\Support\Format::badgePembinaan('Sudah dibina') !!}</td><td>Semua tugas sudah selesai.</td></tr>
        <tr><td>{!! \App\Support\Format::badgePembinaan('Cukup dipantau') !!}</td><td>Kondisi Sedang, tidak perlu pembinaan khusus.</td></tr>
        <tr><td>{!! \App\Support\Format::badgePembinaan('Tidak perlu dibina') !!}</td><td>Kondisi Baik.</td></tr>
    </table></div>
</div>

<div class="card" id="prioritas">
    <h2>Siapa dikunjungi lebih dulu?</h2>
    <p class="sub">Perpustakaan yang sudah punya ruangan didahulukan. Bila sama, yang lebih dekat dari kantor Dinas didahulukan. Urutannya:</p>
    <ol style="margin:0;padding-left:20px">
        @foreach (\App\Support\Prioritas::KETERANGAN_TINGKAT as $ket)
            <li>{{ $ket }}</li>
        @endforeach
    </ol>
</div>

<div class="card" id="jarak">
    <h2>Jarak dari Dinas</h2>
    <p class="sub">Dihitung otomatis dari koordinat: jarak garis lurus dari kantor Dinas ke perpustakaan. Saat perpustakaan dipilih di peta, rute dari Dinas dan jarak lewat jalannya langsung tampil.</p>
</div>
@endsection
