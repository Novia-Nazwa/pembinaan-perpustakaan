@extends('layouts.app')

@section('judul', 'Unggah Data Perpustakaan')

@section('content')
@php
    // Arti angka pada kolom cluster (sesuai file hasil clustering)
    $bawaan = ['1' => 'Perlu Perhatian', '2' => 'Kurang', '3' => 'Sedang', '4' => 'Baik'];
@endphp

<div class="tengah">
<div class="page-head">
    <div>
        <h1>Unggah Data Perpustakaan</h1>
        <p>Saat ini ada <strong>{{ $total }}</strong> perpustakaan di aplikasi.</p>
    </div>
</div>

<div class="card kartu-impor">
    <h2>Unggah File CSV</h2>

    <div class="langkah">
        <span class="no">1</span>
        <div class="teks">
            <b>Siapkan file</b>
            <div class="hint">Pakai contoh file agar nama kolomnya sesuai.</div>
        </div>
        <a class="btn btn-light btn-sm" href="{{ route('admin.impor.template') }}">Unduh contoh file</a>
    </div>

    <form method="POST" action="{{ route('admin.impor.proses') }}" enctype="multipart/form-data">
        @csrf
        <div class="langkah">
            <span class="no">2</span>
            <div class="teks">
                <b>Pilih file CSV</b>
                <input type="file" id="csv" name="csv" accept=".csv,.txt,text/csv" required>
                @error('csv') <div class="field-error">{{ $message }}</div> @enderror
                <label class="check kecil">
                    <input type="checkbox" name="hanya_perbarui" value="1" @checked(old('hanya_perbarui', false))>
                    Hanya perbarui data yang sudah ada
                </label>
                <div class="hint">Centang untuk menambah koordinat atau memperbaiki data. Kosongkan saat pertama kali mengunggah.</div>
            </div>
        </div>
        @foreach ($bawaan as $n => $c)
            <input type="hidden" name="map{{ $n }}" value="{{ $c }}">
        @endforeach
        <div class="langkah akhir">
            <span class="no">3</span>
            <div class="teks"><b>Unggah</b></div>
            <button class="btn" type="submit">Unggah</button>
        </div>
    </form>

    <details class="toggle mt">
        <summary>Format isi file</summary>
        <div class="isi">
            <p>Baris pertama berisi nama kolom. Kolom wajib: <code>nama</code>. Kolom lain boleh sebagian:</p>
            <p><code>jenis, status_lembaga, kecamatan, kelurahan, alamat, jumlah_ruangan, status_gedung, akreditasi_sekolah, akreditasi_perpustakaan, kepala_perpustakaan, kunjungan, lat, lng, cluster</code></p>
            <p class="hint tight">Koordinat <code>lat</code> dan <code>lng</code> memakai titik sebagai desimal dan harus di sekitar Samarinda.</p>
        </div>
    </details>
</div>
</div>
@endsection
