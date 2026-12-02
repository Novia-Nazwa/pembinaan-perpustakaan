<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Pembinaan Perpustakaan Binaan') | Pembinaan Perpustakaan Binaan Kota Samarinda</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('assets/css/style.css') }}">
    @stack('head')
</head>
<body class="{{ auth()->check() ? '' : 'publik' }}">

{{-- Kumpulan ikon (dipakai lewat <svg class="ic"><use href="#i-nama"/></svg>) --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></symbol>
    <symbol id="i-map" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></symbol>
    <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></symbol>
    <symbol id="i-alert" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></symbol>
    <symbol id="i-upload" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></symbol>
    <symbol id="i-book" viewBox="0 0 24 24"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></symbol>
    <symbol id="i-out" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></symbol>
    <symbol id="i-help" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></symbol>
    <symbol id="i-flow" viewBox="0 0 24 24"><circle cx="12" cy="5" r="2.5"/><circle cx="5" cy="19" r="2.5"/><circle cx="19" cy="19" r="2.5"/><path d="M12 7.5v5M12 12.5H5v4M12 12.5h7v4"/></symbol>
</svg>

@auth
@php
    $kendalaBaru = \App\Models\Kendala::where('status', 'Baru')->count();
    $menu = [
        ['admin.perpustakaan.index', 'i-map', 'Pembinaan', ['admin.perpustakaan.*', 'admin.tugas.*', 'admin.riwayat.*', 'admin.dashboard']],
        ['admin.kendala.index', 'i-alert', 'Laporan dari Perpustakaan', ['admin.kendala.*']],
        ['admin.impor.form', 'i-upload', 'Unggah Data', ['admin.impor.*']],
        ['admin.panduan', 'i-help', 'Arti Istilah', ['admin.panduan']],
    ];
@endphp
<div class="shell">
    <aside class="side" id="side">
        <div class="side-brand">
            <div class="logo">PB</div>
            <div><strong>Pembinaan Perpustakaan</strong><span>Dinas Perpustakaan dan Kearsipan Kota Samarinda</span></div>
        </div>

        <div class="side-group">Menu</div>
        @foreach ($menu as [$rute, $ikon, $nama, $pola])
            <a class="item {{ request()->routeIs(...$pola) ? 'on' : '' }}" href="{{ route($rute) }}">
                <svg class="ic"><use href="#{{ $ikon }}"/></svg>{{ $nama }}
                @if ($rute === 'admin.kendala.index' && $kendalaBaru > 0)<span class="count">{{ $kendalaBaru }}</span>@endif
            </a>
        @endforeach

        <div class="side-group">Lainnya</div>
        <a class="item" href="{{ route('beranda') }}"><svg class="ic"><use href="#i-book"/></svg>Lihat Halaman Publik</a>

        <div class="side-user">
            <div class="avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
            <div><div class="nm">{{ auth()->user()->name }}</div><div class="rl">Petugas Pembinaan</div></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-light btn-sm" title="Keluar dari aplikasi">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="main">
        <div class="mobilebar">
            <button type="button" aria-label="Buka menu" onclick="document.getElementById('side').classList.toggle('open')"><svg class="ic"><use href="#i-menu"/></svg></button>
            <strong>Pembinaan Perpustakaan</strong>
        </div>
        <main class="content">
            @include('partials.pesan')
            @yield('content')
        </main>
        <footer class="footer">&copy; {{ date('Y') }} Dinas Perpustakaan dan Kearsipan Kota Samarinda &middot; Capstone Project Politeknik Negeri Samarinda</footer>
    </div>
</div>
@else
<header class="pubbar">
    <div class="in">
        <a class="brand" href="{{ route('beranda') }}">
            <span class="logo">PB</span>
            <span>Pembinaan Perpustakaan Binaan<small>Dinas Perpustakaan dan Kearsipan Kota Samarinda</small></span>
        </a>
        <a class="l {{ request()->routeIs('beranda') ? 'on' : '' }}" href="{{ route('beranda') }}">Peta Perpustakaan</a>
        <a class="l {{ request()->routeIs('lapor') ? 'on' : '' }}" href="{{ route('lapor') }}">Sampaikan Kendala</a>
        <a class="btn btn-sm" href="{{ route('login') }}">Masuk Petugas</a>
    </div>
</header>
<main class="content">
    @include('partials.pesan')
    @yield('content')
</main>
<footer class="footer">&copy; {{ date('Y') }} Dinas Perpustakaan dan Kearsipan Kota Samarinda &middot; Capstone Project Politeknik Negeri Samarinda</footer>
@endauth

<script src="{{ asset('assets/js/main.js') }}"></script>
@stack('scripts')
</body>
</html>
