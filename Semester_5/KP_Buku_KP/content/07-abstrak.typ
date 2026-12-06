// ============================================================
// WAJIB EDIT — Abstrak laporan (sekitar 150–250 kata) + kata kunci.
// ============================================================

#import "../template/lib.typ": *

// ISI ABSTRAK — EDIT DI SINI
// Ringkas: latar belakang, tujuan, metode, hasil, kesimpulan.
#let isi-abstrak = [
  _Pengujian keamanan aplikasi web dengan alat pemindai sering dijalankan terpisah dari
  pengelolaan proyek pengujian, sehingga batas cakupan pemindaian tidak ditegakkan, hasil
  temuan tersebar dalam berkas dengan format berbeda dan dapat memuat kredensial, serta
  laporan harus disusun ulang secara manual. ADVISE DAST dikembangkan sebagai control plane
  yang mengelola target, orkestrasi pemindaian, penyimpanan temuan, dan laporan, sedangkan
  pemindaian dijalankan oleh scan engine terpisah. Kerja praktik ini berfokus pada
  pengembangan fitur penentuan scope pemindaian, penyimpanan hasil scanner, detail
  kerentanan, pembuatan laporan berdasarkan templat, logout, serta tab berbasis URL.
  Sistem dibangun dengan Laravel 10 berarsitektur Onion, Inertia.js, React 19,
  TypeScript, Tailwind CSS 4, dan MySQL, dengan proses kerja Scrum dalam tiga sprint.
  Scope domain diterjemahkan menjadi pola RE2 bagi scan engine. Hasil scanner yang
  dikirim melalui callback disimpan dalam satu transaksi dengan pencatatan batch dan upsert
  berdasarkan fingerprint sehingga pengiriman ulang tidak menggandakan data, sedangkan
  kredensial dan token pada bukti HTTP diredaksi sebelum disimpan. Detail kerentanan
  ditampilkan dalam panel samping, dan laporan PDF dihasilkan dari templat Mustache dan
  snapshot data menggunakan Dompdf. Pengujian disusun dari feature test PHPUnit dan
  pengujian black box yang mencakup 33 skenario, dan seluruh skenario berhasil dengan 192
  feature test lulus tanpa kegagalan. Fitur yang
  dikembangkan membantu tim membatasi pemindaian sesuai cakupan, menyimpan temuan secara
  aman dan terstruktur, serta mempercepat penyusunan laporan._
]

// KATA KUNCI — EDIT DI SINI (3–5 kata, boleh pakai _miring_)
#let kata-kunci = ([keamanan aplikasi web], [pemindaian kerentanan], [_scope_ pemindaian], [Laravel], [laporan otomatis])

// ============================================================
// Tata letak — tidak perlu diedit
// ============================================================

#let halaman-abstrak(data) = {
  // Penanda untuk DAFTAR ISI — tidak tampil di halaman
  {
    show heading: none
    heading(level: 1, outlined: true, numbering: none)[ABSTRAK]
  }

  set par(first-line-indent: 0pt, justify: false)

  align(center, text(size: 12pt, weight: "bold")[#data.judul])
  v(0.7cm)

  entry-fields(
    (
      ([Nama Mahasiswa], [#data.mahasiswa.nama]),
      ([NRP], [#data.mahasiswa.nrp]),
      ([Departemen], [#data.institusi.departemen]),
      ([Pembimbing Departemen], [#data.pembimbing-departemen.nama]),
      ([Pembimbing Lapangan], [#data.pembimbing-lapangan.nama]),
    ),
    col-widths: (4cm, 0.3cm, 1fr),
  )

  v(0.8cm)
  align(center, text(size: 12pt, weight: "bold")[ABSTRAK])
  v(0.5cm)

  set par(justify: true, first-line-indent: 1.25cm)
  isi-abstrak

  v(0.6cm)
  set par(first-line-indent: 0pt, justify: false)
  text(weight: "bold", style: "italic")[Kata Kunci: #kata-kunci.join(", ")]
}
