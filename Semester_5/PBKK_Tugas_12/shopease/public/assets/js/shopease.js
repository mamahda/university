// Momen word-highlight: kata berubah dari abu-abu ke tinta saat melewati tengah layar.
(function () {
    var teks = document.querySelector('[data-highlight]');
    if (!teks) return;

    // Bungkus setiap kata dalam <span class="w">, termasuk kata di dalam <strong>.
    (function bungkus(node) {
        Array.prototype.slice.call(node.childNodes).forEach(function (anak) {
            if (anak.nodeType === 3) {
                var frag = document.createDocumentFragment();
                anak.textContent.split(/(\s+)/).forEach(function (bagian) {
                    if (bagian.trim() === '') { frag.appendChild(document.createTextNode(bagian)); return; }
                    var s = document.createElement('span');
                    s.className = 'w';
                    s.textContent = bagian;
                    frag.appendChild(s);
                });
                anak.replaceWith(frag);
            } else if (anak.nodeType === 1) {
                bungkus(anak);
            }
        });
    })(teks);

    var kata = teks.querySelectorAll('.w');
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        kata.forEach(function (k) { k.classList.add('on'); });
        return;
    }

    var tunggu = false;
    function perbarui() {
        tunggu = false;
        var tengah = window.innerHeight * 0.55;
        var kotak = teks.getBoundingClientRect();
        var jalan = (tengah - kotak.top) / Math.max(kotak.height, 1);
        var nyala = Math.round(Math.min(Math.max(jalan, 0), 1) * kata.length);
        kata.forEach(function (k, i) { k.classList.toggle('on', i < nyala); });
    }
    window.addEventListener('scroll', function () {
        if (!tunggu) { tunggu = true; requestAnimationFrame(perbarui); }
    }, { passive: true });
    window.addEventListener('resize', perbarui);
    perbarui();
})();

// Tombol menu: label mengikuti keadaan menu.
(function () {
    var menu = document.getElementById('menuUtama');
    var tombol = document.querySelector('.se-toggler');
    if (!menu || !tombol) return;
    menu.addEventListener('shown.bs.collapse', function () { tombol.setAttribute('aria-label', 'Tutup menu'); tombol.querySelector('i').className = 'bi bi-x-lg'; });
    menu.addEventListener('hidden.bs.collapse', function () { tombol.setAttribute('aria-label', 'Buka menu'); tombol.querySelector('i').className = 'bi bi-list'; });
})();

// Konfirmasi sebelum menghapus: form dengan data-confirm.
document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.dataset && f.dataset.confirm && !window.confirm(f.dataset.confirm)) e.preventDefault();
});

// Pratinjau gambar sebelum disimpan: nama, ukuran, dan gambar sementara dari URL.createObjectURL().
(function () {
    var input = document.querySelector('input[type=file][data-preview]');
    if (!input) return;
    var daftar = document.querySelector(input.dataset.preview);
    var zona = document.querySelector('label[for="' + input.id + '"]');
    var BOLEH = ['image/jpeg', 'image/png', 'image/webp'], MAKS = 2 * 1024 * 1024;

    function ukuran(b) { return b >= 1048576 ? (b / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(b / 1024)) + ' KB'; }

    function tampilkan() {
        daftar.innerHTML = '';
        Array.prototype.forEach.call(input.files, function (f, i) {
            var li = document.createElement('li');
            var img = document.createElement('img');
            img.alt = '';
            var info = document.createElement('div');
            var nama = document.createElement('div');
            nama.className = 'se-preview__name';
            nama.textContent = f.name;
            var besar = document.createElement('div');
            besar.className = 'se-preview__size';
            var masalah = BOLEH.indexOf(f.type) === -1 ? 'bukan JPG, PNG, atau WEBP' : (f.size > MAKS ? 'lebih dari 2 MB' : (i >= 3 ? 'lebih dari 3 berkas' : ''));
            besar.textContent = ukuran(f.size) + (masalah ? ' · ' + masalah : '') + (i === 0 && !masalah ? ' · calon gambar utama' : '');
            if (masalah) li.classList.add('is-bad');
            if (BOLEH.indexOf(f.type) !== -1) {
                var url = URL.createObjectURL(f);
                img.onload = function () { URL.revokeObjectURL(url); };
                img.src = url;
            }
            info.appendChild(nama);
            info.appendChild(besar);
            li.appendChild(img);
            li.appendChild(info);
            daftar.appendChild(li);
        });
    }
    input.addEventListener('change', tampilkan);

    if (zona) {
        ['dragenter', 'dragover'].forEach(function (n) { zona.addEventListener(n, function (e) { e.preventDefault(); zona.classList.add('is-drag'); }); });
        ['dragleave', 'drop'].forEach(function (n) { zona.addEventListener(n, function () { zona.classList.remove('is-drag'); }); });
        zona.addEventListener('drop', function (e) {
            e.preventDefault();
            if (e.dataTransfer && e.dataTransfer.files.length) { input.files = e.dataTransfer.files; tampilkan(); }
        });
    }
})();

// Galeri detail produk: klik thumbnail untuk mengganti gambar besar.
(function () {
    var galeri = document.querySelector('[data-gallery]');
    if (!galeri) return;
    var besar = galeri.querySelector('[data-gallery-main]');
    galeri.querySelectorAll('.se-gallery__thumb').forEach(function (t) {
        t.addEventListener('click', function () {
            besar.src = t.dataset.src;
            galeri.querySelectorAll('.se-gallery__thumb').forEach(function (x) { x.classList.toggle('active', x === t); x.setAttribute('aria-pressed', x === t ? 'true' : 'false'); });
        });
    });
})();
