<nav class="tabs">
    <a class="{{ request()->routeIs('admin.perpustakaan.index') ? 'on' : '' }}" href="{{ route('admin.perpustakaan.index') }}">Daftar &amp; Peta</a>
    <a class="{{ request()->routeIs('admin.tugas.*') ? 'on' : '' }}" href="{{ route('admin.tugas.index') }}">Daftar Tugas</a>
    <a class="{{ request()->routeIs('admin.riwayat.*') ? 'on' : '' }}" href="{{ route('admin.riwayat.index') }}">Catatan Kunjungan</a>
</nav>
