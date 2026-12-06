// ============================================================
// AUTO — Daftar isi, dibangun otomatis dari heading dokumen.
// Tidak perlu diketik manual: tambah bab/sub-bab, daftar ikut berubah.
// ============================================================

#import "../template/lib.typ": headz
#headz[DAFTAR ISI]
#v(0.8cm)
#show outline.entry: it => {
  show linebreak: [ ]
  set text(size: 11pt, weight: "regular")
  // Jarak antar-entri seragam di semua daftar; baris lanjutan entri tetap rapat.
  set block(above: 0.75em, below: 0.75em)
  it
}

#outline(
  title: none,
  depth: 3,
  indent: level => level * 1em,
)
