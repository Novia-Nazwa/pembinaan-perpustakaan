// Peta perpustakaan binaan (Leaflet + OpenStreetMap)
// Data dari Blade:
//   window.PERPUS     = array data perpustakaan
//   window.PETA_ID    = id elemen peta
//   window.DETAIL_URL = URL detail dengan penanda __ID__ (null = tanpa tautan detail)
(function () {
    var WARNA = { 'Baik': '#43a047', 'Sedang': '#e0a21b', 'Kurang': '#f08a24', 'Perlu Perhatian': '#d9503f' };
    var data = window.PERPUS || [];
    var el = document.getElementById(window.PETA_ID || 'peta');
    if (!el || typeof L === 'undefined') return;

    var map = L.map(el).setView([-0.5022, 117.1536], 12); // pusat Kota Samarinda
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    var markers = {};
    var titik = [];

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    data.forEach(function (p) {
        if (p.lat == null || p.lng == null) return;
        var m = L.circleMarker([p.lat, p.lng], {
            radius: 9, color: '#fff', weight: 2,
            fillColor: p.kondisi === undefined ? '#0f3d9e' : (WARNA[p.kondisi] || '#6b7280'), fillOpacity: 0.95
        }).addTo(map);

        var isi = '<strong>' + esc(p.nama) + '</strong><br>' +
            esc(p.jenis) + ' &middot; ' + esc(p.kecamatan) + '<br>' +
            esc(p.alamat) +
            (p.kondisi !== undefined ? '<br>Kondisi: <strong>' + esc(p.kondisi) + '</strong>' : '') +
            (p.status ? '<br>Status pembinaan: <strong>' + esc(p.status) + '</strong>' : '');
        if (window.DETAIL_URL) {
            isi += '<br><a href="' + window.DETAIL_URL.replace('__ID__', p.id) + '">Lihat detail</a>';
        }
        if (window.DINAS) {
            // Halaman petugas: tanpa kotak keterangan (tanpa tanda X). Klik titik = langsung tampil rute.
            m.bindTooltip(esc(p.nama), { direction: 'top', offset: [0, -8] });
        } else {
            m.bindPopup(isi);
        }
        m.on('click', function () { sorotBaris(p.id); if (window.PERPUS_DIPILIH) window.PERPUS_DIPILIH(p); });
        markers[p.id] = m;
        titik.push([p.lat, p.lng]);
    });

    if (titik.length > 1) map.fitBounds(titik, { padding: [30, 30] });
    else if (titik.length === 1) map.setView(titik[0], 16);

    // Kantor Dinas + lingkaran jarak (bila data Dinas dikirim dari Blade)
    var D = window.DINAS;
    var dinasLatLng = null;
    if (D && D.lat != null && D.lng != null) {
        dinasLatLng = [D.lat, D.lng];
        var banyak = data.length > 1;
        L.circleMarker(dinasLatLng, { radius: 12, color: '#fff', weight: 3, fillColor: '#0b2f86', fillOpacity: 1 })
            .addTo(map).bindTooltip('Dinas Perpustakaan', { permanent: true, direction: 'right', offset: [10, 0], className: 'label-dinas' });
        if (banyak) {
            (D.radius || []).forEach(function (km) {
                L.circle(dinasLatLng, { radius: km * 1000, color: '#0b2f86', weight: 1, dashArray: '4 4', fill: false, opacity: 0.6 })
                    .addTo(map).bindTooltip(km + ' km', { permanent: true, direction: 'top', className: 'lingkar-km' });
            });
        }
    }

    // Rute jalan dari Dinas ke perpustakaan yang dipilih (layanan OSRM publik). Hanya jarak yang ditampilkan.
    var garis = null, tujuan = null;
    var info = document.getElementById('rute-info');
    function redupkan(on) {
        Object.keys(markers).forEach(function (id) {
            markers[id].setStyle({ fillOpacity: on ? 0.3 : 0.95, opacity: on ? 0.5 : 1 });
        });
    }
    function hapusRute() {
        if (garis) { map.removeLayer(garis); garis = null; }
        if (tujuan) { map.removeLayer(tujuan); tujuan = null; }
    }
    function tampilRute(p) {
        if (!dinasLatLng || !info || p.lat == null) return;
        info.innerHTML = 'Mencari rute dari Dinas ke <b>' + esc(p.nama) + '</b>...';
        var url = 'https://router.project-osrm.org/route/v1/driving/' + D.lng + ',' + D.lat + ';' + p.lng + ',' + p.lat +
            '?overview=full&geometries=geojson';
        fetch(url).then(function (r) { return r.json(); }).then(function (j) {
            if (!j.routes || !j.routes.length) throw new Error('kosong');
            var r = j.routes[0];
            hapusRute();
            // Garis rute mencolok: tepi biru tua tebal + isi biru terang, seperti aplikasi peta
            garis = L.layerGroup([
                L.geoJSON(r.geometry, { style: { color: '#0a2a73', weight: 12, opacity: 0.95, lineCap: 'round', lineJoin: 'round' } }),
                L.geoJSON(r.geometry, { style: { color: '#2f7bff', weight: 7, opacity: 1, lineCap: 'round', lineJoin: 'round' } })
            ]).addTo(map);
            // Titik tujuan: penanda merah besar + nama
            tujuan = L.circleMarker([p.lat, p.lng], { radius: 13, color: '#fff', weight: 4, fillColor: '#e53935', fillOpacity: 1 })
                .addTo(map).bindTooltip(esc(p.nama), { permanent: true, direction: 'top', offset: [0, -12], className: 'label-tujuan' });
            tujuan.bringToFront();
            redupkan(true);
            map.fitBounds(L.geoJSON(r.geometry).getBounds(), { padding: [50, 50] });
            var km = (r.distance / 1000).toFixed(1).replace('.', ',');
            info.innerHTML = 'Dari Dinas ke <b>' + esc(p.nama) + '</b>: <b class="km">' + km + ' km</b> lewat jalan. <span class="hint">Klik nama di daftar untuk melihat selengkapnya.</span>';
        }).catch(function () {
            info.innerHTML = 'Rute belum bisa ditampilkan (butuh internet). Jarak garis lurus: <b>' + esc(p.jarak || '-') + '</b>';
        });
    }
    function pilih(p) { tampilRute(p); }
    window.PERPUS_DIPILIH = pilih;
    if (window.RUTE_OTOMATIS && data.length === 1) pilih(data[0]);

    // Klik baris tabel -> terbang ke titik di peta
    function sorotBaris(id) {
        document.querySelectorAll('tr[data-id]').forEach(function (tr) {
            tr.classList.toggle('aktif', Number(tr.getAttribute('data-id')) === id);
        });
    }

    document.querySelectorAll('tr[data-id]').forEach(function (tr) {
        tr.addEventListener('click', function (ev) {
            if (ev.target.closest('a,button')) return;
            var id = Number(tr.getAttribute('data-id'));
            var m = markers[id];
            if (m) {
                if (!window.DINAS) { map.flyTo(m.getLatLng(), 16, { duration: 0.8 }); m.openPopup(); }
                sorotBaris(id);
                var dp = data.filter(function (x) { return x.id === id; })[0];
                if (dp && window.PERPUS_DIPILIH) window.PERPUS_DIPILIH(dp);
            }
        });
    });
})();
