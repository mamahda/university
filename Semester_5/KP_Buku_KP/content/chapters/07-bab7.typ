// ============================================================
// WAJIB EDIT — BAB VII KESIMPULAN DAN SARAN
// ============================================================

#import "../../template/lib.typ": *
#let data = yaml("../../data.yaml")

= KESIMPULAN DAN SARAN

== Kesimpulan

Kesimpulan yang didapat setelah melaksanakan kerja praktik di #data.instansi.nama adalah
sebagai berikut.

+ _Scope_ pemindaian dapat ditegakkan dengan menyimpan _allowed hosts_, _allowed paths_,
  _excluded paths_, dan _limit to sub-directories_ per domain, lalu menerjemahkannya menjadi
  pola RE2 yang dikirim ke _scan engine_. _Host_ target selalu termasuk _scope_, dan pola
  _path_ dibuat agar `/app` tidak ikut mencakup `/application`.
+ Hasil _scanner_ disimpan tanpa duplikasi dengan mencatat setiap `batch_id` dan melakukan
  _upsert_ berdasarkan _fingerprint_, _scan_, dan _run_ dalam satu transaksi. Status temuan
  yang telah ditetapkan analis dipertahankan ketika temuan terlihat lagi.
+ Data sensitif pada bukti HTTP, seperti kredensial, _cookie_, dan _token_, diredaksi
  sebelum disimpan, dan ukuran setiap bagian bukti dibatasi.
+ Detail kerentanan disajikan dalam panel samping dengan tab _Advisory_ dan _Proofs_ yang
  merender seluruh nilai sebagai teks, sehingga analis dapat menelusuri temuan tanpa
  meninggalkan daftar.
+ Laporan PDF dibuat otomatis dari templat Mustache dan _snapshot_ data satu putaran
  pemindaian, dengan nilai dari _scanner_ di-_escape_ sebelum dirender.
+ Skenario pengujian disusun berdasarkan _feature test_ PHPUnit pada repositori dan
  pengujian manual untuk _logout_. Seluruh 33 skenario berhasil, dan 192 _feature test_
  dengan 2.886 asersi lulus tanpa kegagalan.

== Saran

Saran untuk pengembangan lebih lanjut adalah sebagai berikut.

+ Menyelesaikan tiket _Sprint_ 4 yang masih _backlog_, yaitu pengaturan _crawler_ dan
  _scanner_ (WEB-010), _safety policy_ (WEB-011), menjalankan _scan_ (WEB-013), _test
  authentication_ (WEB-008), _preflight_ sebelum _scan_ (WEB-012), dan tampilan progres
  _scan_ (WEB-014).
+ Menyelaraskan status tiket di papan proyek dengan repositori, misalnya WEB-015 yang sudah
  ditutup di repositori tetapi masih _In Progress_ di papan.
+ Menyelesaikan laporan berbasis AI (WEB-017 dan WEB-018) hingga dapat digunakan di
  lingkungan produksi.
+ Menambahkan _feature test_ untuk _logout_ yang saat ini belum memiliki pengujian otomatis.
+ Menambahkan pengukuran kuantitatif, misalnya waktu penyusunan laporan sebelum dan sesudah
  menggunakan ADVISE DAST.
