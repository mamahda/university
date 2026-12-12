// TIKETIN situs publik: menu ponsel, kemunculan per bagian, penjelasan fitur, dan pemilih tiket.
(() => {
  // Menu di ponsel
  document.querySelectorAll('.menu-btn').forEach((btn) => {
    const menu = document.getElementById(btn.getAttribute('aria-controls'));
    btn.addEventListener('click', () => {
      const open = menu.classList.toggle('open');
      btn.setAttribute('aria-expanded', String(open));
    });
  });

  // Kemunculan: elemen .rv naik dan muncul saat masuk layar, bertingkat per bagian
  const items = [...document.querySelectorAll('.rv')];
  if ('IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        const sibs = [...en.target.parentElement.querySelectorAll(':scope > .rv')];
        en.target.style.transitionDelay = `${Math.min(sibs.indexOf(en.target), 6) * 75}ms`;
        en.target.classList.add('in');
        io.unobserve(en.target);
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    items.forEach((el) => io.observe(el));
    // jaga-jaga: konten tidak boleh tetap tersembunyi
    setTimeout(() => items.forEach((el) => el.classList.add('in')), 4000);
  } else {
    items.forEach((el) => el.classList.add('in'));
  }

  // Fitur: penjelasan satu baris di kolom kanan
  const explain = document.querySelector('.features .explain');
  if (explain) {
    document.querySelectorAll('.features li[data-x]').forEach((li) => {
      const show = () => { explain.textContent = li.dataset.x; };
      li.addEventListener('mouseenter', show);
      li.addEventListener('focus', show);
    });
  }

  // Pemilih tiket di halaman acara: jumlah per kategori, subtotal, biaya layanan, total
  const picker = document.querySelector('[data-picker]');
  if (picker) {
    const fee = Number(picker.dataset.fee);
    const rp = (n) => 'Rp' + new Intl.NumberFormat('id-ID').format(n);
    const go = picker.querySelector('[data-go]');
    const update = () => {
      let sub = 0, qty = 0;
      const params = new URLSearchParams();
      picker.querySelectorAll('[data-tc]').forEach((row) => {
        const q = Number(row.querySelector('output').value);
        sub += q * Number(row.dataset.price);
        qty += q;
        if (q) params.set(`qty[${row.dataset.tc}]`, q);
        row.querySelector('[data-dec]').disabled = q <= 0;
        row.querySelector('[data-inc]').disabled = q >= Number(row.dataset.max);
      });
      picker.querySelector('[data-sub]').textContent = rp(sub);
      picker.querySelector('[data-fee]').textContent = qty ? rp(fee) : rp(0);
      picker.querySelector('[data-total]').textContent = rp(qty ? sub + fee : 0);
      picker.querySelector('[data-count]').textContent = qty ? `${qty} tiket` : 'Belum ada tiket';
      if (go) {
        go.href = go.dataset.base + (qty ? '?' + params.toString() : '');
        go.setAttribute('aria-disabled', String(!qty));
        go.classList.toggle('quiet', !qty);
      }
    };
    picker.querySelectorAll('[data-tc]').forEach((row) => {
      const out = row.querySelector('output');
      row.querySelector('[data-inc]').addEventListener('click', () => { out.value = Math.min(Number(out.value) + 1, Number(row.dataset.max)); update(); });
      row.querySelector('[data-dec]').addEventListener('click', () => { out.value = Math.max(Number(out.value) - 1, 0); update(); });
    });
    if (go) go.addEventListener('click', (ev) => { if (go.getAttribute('aria-disabled') === 'true') ev.preventDefault(); });
    update();
  }
})();
