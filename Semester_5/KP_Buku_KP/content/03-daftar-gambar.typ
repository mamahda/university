// ============================================================
// AUTO — Daftar gambar, terisi otomatis dari setiap #gambar()
// ============================================================

#import "../template/lib.typ": headz
#headz[DAFTAR GAMBAR]
#v(0.8cm)
#show outline.entry: it => {
  set text(size: 11pt, weight: "regular")
  set par(hanging-indent: 5.5em)
  // Jarak antar-entri seragam di semua daftar; baris lanjutan entri tetap rapat.
  set block(above: 0.75em, below: 0.75em)
  it
}
#outline(title: none, target: figure.where(kind: image))
