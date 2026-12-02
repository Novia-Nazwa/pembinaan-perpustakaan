// Skrip umum: konfirmasi tombol berbahaya, kirim otomatis form berpenanda, tutup menu samping di HP
(function () {
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (ev) {
            if (!confirm(el.getAttribute('data-confirm'))) ev.preventDefault();
        });
    });

    // Centang / ubah pilihan langsung menyimpan (dipakai di daftar tugas)
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () { el.form.submit(); });
    });

    // Pilihan grafik di halaman publik
    document.querySelectorAll('[data-grafik]').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            var no = tombol.getAttribute('data-grafik');
            document.querySelectorAll('[data-grafik]').forEach(function (b) { b.classList.toggle('on', b === tombol); });
            document.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== no; });
        });
    });

    document.addEventListener('click', function (ev) {
        var side = document.getElementById('side');
        if (side && side.classList.contains('open') && !side.contains(ev.target) && !ev.target.closest('.mobilebar')) {
            side.classList.remove('open');
        }
    });
})();
