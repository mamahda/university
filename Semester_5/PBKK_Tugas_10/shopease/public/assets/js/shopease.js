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
