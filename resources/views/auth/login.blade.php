@extends('layouts.app')

@section('judul', 'Login Petugas')

@section('content')
<div class="card login-box">
    <h2>Masuk sebagai Petugas Pembinaan</h2>
    <p class="sub">Halaman ini khusus petugas dinas.</p>
    <form method="POST" action="{{ route('login.proses') }}" autocomplete="off">
        @csrf
        <div class="form-row">
            <label for="email">Email</label>
            <input type="text" id="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <div class="form-row">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
            @error('password') <div class="field-error">{{ $message }}</div> @enderror
        </div>
        <button class="btn" type="submit">Masuk</button>
    </form>
    @if (config('app.debug'))
    <p class="hint" style="margin-top:14px">Akun demo: <strong>admin&#64;pembinaan.test</strong> / <strong>admin123</strong> (ganti sebelum dipakai sungguhan).</p>
    @endif
</div>
@endsection
