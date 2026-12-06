// ============================================================
// AUTO — Lembar pengesahan. Nama & NIP diambil dari data.yaml.
// ============================================================

#import "../template/lib.typ": *

#let lembar-pengesahan(data) = {
  headz[LEMBAR PENGESAHAN]
  v(0.3cm)
  set par(first-line-indent: 0pt, justify: false)

  align(center)[
    #text(size: 12pt, weight: "bold")[#data.tipe]
    #v(0.3cm)
    #text(size: 12pt, weight: "bold")[#data.judul]
    #v(0.5cm)
    Oleh:
    #v(0.3cm)
    #grid(
      columns: (1fr, 1fr),
      align: (center, center),
      [#data.mahasiswa.nama], [#data.mahasiswa.nrp],
    )
  ]

  v(0.5cm)
  [Disetujui oleh Pembimbing Kerja Praktik:]
  v(0.3cm)

  let tanda-tangan = (
    (data.pembimbing-departemen, "Pembimbing Departemen"),
    (data.pembimbing-lapangan, "Pembimbing Lapangan"),
  )

  for (i, (orang, jabatan)) in tanda-tangan.enumerate() {
    set text(size: 11pt)
    grid(
      columns: (0.7cm, 1fr, 4.4cm),
      align: (left, left, center),
      [#(i + 1).], [#orang.nama \ NIP. #orang.nip],
      // Ruang tanda tangan di atas jabatan
      [#v(2.4cm) (#jabatan)],
    )
    v(0.4cm)
  }
}
