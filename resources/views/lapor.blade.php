@extends('layouts.app')

@section('judul', 'Sampaikan Kendala & Kebutuhan Pembinaan')

@section('content')
<div class="page-head">
    <div>
        <h1>Sampaikan Kendala &amp; Kebutuhan Pembinaan</h1>
        <p>Untuk pengelola perpustakaan sekolah, kelurahan, dan TBM binaan Dinas Perpustakaan dan Kearsipan Kota Samarinda.</p>
    </div>
</div>

<div class="card" style="max-width:760px">
    <form method="POST" action="{{ route('lapor.simpan') }}" novalidate>
        @csrf
        <div class="form-row">
            <label for="perpustakaan_id">Perpustakaan Anda</label>
            <select id="perpustakaan_id" name="perpustakaan_id" required>
                <option value="">-- Pilih perpustakaan --</option>
                @foreach ($daftar as $d)
                    <option value="{{ $d->id }}" @selected((string) old('perpustakaan_id') === (string) $d->id)>
                        {{ $d->nama }}@if ($d->jenis || $d->kecamatan) ({{ $d->jenis }} - {{ $d->kecamatan }})@endif
                    </option>
                @endforeach
            </select>
            @error('perpustakaan_id') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="form-row">
            <label for="kategori">Kategori</label>
            <select id="kategori" name="kategori" required>
                <option value="">-- Pilih kategori --</option>
                @foreach (\App\Support\Opsi::KATEGORI_KENDALA as $k)
                    <option value="{{ $k }}" @selected(old('kategori') === $k)>{{ $k }}</option>
                @endforeach
            </select>
            @error('kategori') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="form-row">
            <label for="judul">Judul singkat</label>
            <input type="text" id="judul" name="judul" maxlength="120" value="{{ old('judul') }}" placeholder="Contoh: Belum ada komputer untuk mengolah buku">
            @error('judul') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="form-row">
            <label for="deskripsi">Penjelasan kendala / kebutuhan</label>
            <textarea id="deskripsi" name="deskripsi" placeholder="Ceritakan kendala yang dihadapi atau pembinaan yang dibutuhkan...">{{ old('deskripsi') }}</textarea>
            @error('deskripsi') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="form-row">
            <label for="kontak">No. HP / WhatsApp</label>
            <input type="text" id="kontak" name="kontak" value="{{ old('kontak') }}" placeholder="08xx-xxxx-xxxx" required>
            @error('kontak') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <button class="btn btn-green" type="submit">Kirim</button>
    </form>
</div>
@endsection
