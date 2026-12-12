<script>
// Hitung mundur batas bayar. Saat habis, halaman dimuat ulang agar status Expired dari server terlihat.
(() => {
  const els = document.querySelectorAll('[data-deadline]');
  if (!els.length) return;
  const tick = () => els.forEach((el) => {
    const s = Math.max(0, Math.floor((Number(el.dataset.deadline) - Date.now()) / 1000));
    el.textContent = `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
    if (s === 0 && !el.dataset.done) { el.dataset.done = 1; setTimeout(() => location.reload(), 1500); }
  });
  tick(); setInterval(tick, 1000);
})();
</script>
