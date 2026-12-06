// ============================================================
// WAJIB EDIT — BAB I PENDAHULUAN
// ============================================================

#import "../../template/lib.typ": *
#let data = yaml("../../data.yaml")

= PENDAHULUAN

== Latar Belakang

Aplikasi web menjadi sarana utama bagi organisasi untuk melayani pengguna, sehingga celah
keamanan pada aplikasi web dapat berdampak langsung pada kerahasiaan data dan kelangsungan
layanan. Daftar OWASP Top 10 menunjukkan bahwa kerentanan seperti _broken access control_,
_injection_, dan _server-side request forgery_ masih umum ditemukan pada aplikasi web
@owasp-top10. Oleh karena itu, pengujian keamanan perlu dilakukan secara berkala dan
terdokumentasi dengan baik.

Pengujian keamanan aplikasi web umumnya dilakukan dengan alat pemindai (_scanner_) yang
menjelajahi aplikasi lalu mengirimkan _payload_ uji ke setiap _endpoint_ @owasp-wstg.
Dalam praktiknya, alat pemindai dijalankan secara terpisah dari proses pengelolaan proyek
pengujian. Konfigurasi target, batas cakupan (_scope_) pemindaian, hasil temuan, dan laporan
tersimpan di tempat yang berbeda-beda. Kondisi ini menyulitkan analis keamanan untuk
memastikan pemindaian tidak keluar dari cakupan yang disepakati, menelusuri bukti setiap
temuan, serta menyusun laporan yang konsisten untuk pengembang maupun manajemen.

Untuk menjawab kebutuhan tersebut, tim ADVISE mengembangkan ADVISE DAST, yaitu platform pengujian
keamanan yang aplikasi webnya berperan sebagai _control plane_ dan _system of record_ bagi proses pemindaian keamanan.
Aplikasi web tersebut menangani manajemen pengguna dan hak akses, pengelolaan target, orkestrasi
pemindaian, pemantauan, penyimpanan temuan (_finding_), hingga siklus hidup laporan.
Proses pemindaian itu sendiri dijalankan oleh _scan engine_ terpisah yang berkomunikasi
dengan aplikasi web melalui API.

Pada kerja praktik ini, penulis tergabung dalam tim pengembang ADVISE DAST dan bertanggung
jawab atas kelompok fitur temuan, AI, dan laporan. Fitur yang dikerjakan meliputi penentuan
_scope_ pemindaian, penyimpanan hasil _scanner_, tampilan detail kerentanan, pembuatan laporan
berdasarkan templat, serta konsistensi tata letak antarmuka. Berdasarkan uraian tersebut,
judul yang diangkat dalam kerja praktik ini adalah:

#align(center)[*"#data.judul"*]

== Tujuan

Tujuan pelaksanaan kerja praktik ini adalah memenuhi kewajiban mata kuliah Kerja Praktik
(#data.kode-mk) sebesar #data.sks sks serta memperoleh pengalaman pengembangan perangkat
lunak dalam tim yang menerapkan proses kerja profesional.

Tujuan khusus kerja praktik ini adalah sebagai berikut.

- Mengembangkan pengaturan _scope_ pemindaian agar _scan engine_ hanya menguji _host_ dan
  _path_ yang diizinkan.
- Mengembangkan mekanisme penyimpanan hasil _scanner_ yang aman terhadap pengiriman ganda
  dan tidak menyimpan kredensial dalam bentuk terbaca.
- Menyediakan tampilan detail kerentanan beserta bukti permintaan dan respons HTTP.
- Menyediakan fitur pembuatan laporan pemindaian dalam format PDF berdasarkan templat.

== Manfaat

Pelaksanaan kerja praktik ini diharapkan memberikan manfaat bagi berbagai pihak sebagai
berikut.

=== Bagi Mahasiswa

Mahasiswa memperoleh pengalaman mengembangkan aplikasi web dalam tim dengan alur kerja
berbasis tiket, _pull request_, dan _code review_. Mahasiswa juga dapat menerapkan ilmu
rekayasa perangkat lunak, basis data, keamanan informasi, dan pengujian perangkat lunak
yang diperoleh selama perkuliahan.

=== Bagi Instansi

Fitur yang dikembangkan membantu tim ADVISE membatasi pemindaian sesuai cakupan yang
disepakati, menyimpan temuan secara terstruktur, serta menghasilkan laporan secara otomatis
sehingga proses pengujian keamanan menjadi lebih cepat dan dapat ditelusuri.

=== Bagi Perguruan Tinggi

Kerja praktik menjadi sarana penerapan ilmu mahasiswa di lingkungan industri serta bahan
evaluasi kesesuaian kurikulum dengan kebutuhan dunia kerja.

== Rumusan Masalah

Berdasarkan latar belakang yang telah diuraikan, rumusan masalah dalam kerja praktik ini
adalah sebagai berikut.

- Bagaimana menerapkan batas _scope_ pemindaian agar _scan engine_ tidak menguji alamat di
  luar cakupan yang diizinkan?
- Bagaimana menyimpan hasil _scanner_ yang dikirim secara bertahap tanpa duplikasi dan tanpa
  menyimpan data rahasia?
- Bagaimana menyajikan detail kerentanan beserta buktinya agar mudah ditelaah oleh analis?
- Bagaimana menghasilkan laporan pemindaian secara otomatis berdasarkan templat?

== Batasan Masalah

Batasan masalah dalam kerja praktik ini adalah sebagai berikut.

- Pengembangan dilakukan pada aplikasi web ADVISE DAST (Laravel dan React). _Scan engine_
  dikembangkan oleh pihak lain dan hanya dibahas sebatas kontrak API-nya.
- Pembahasan implementasi difokuskan pada tiket yang menjadi tanggung jawab penulis, yaitu
  WEB-002, WEB-006, WEB-015, WEB-016, dan WEB-019, serta perbaikan tata letak antarmuka.
  Fitur lain dibahas sebagai konteks sistem yang dikerjakan tim.
- Laporan berbasis AI (WEB-017 dan WEB-018) masih dalam tahap pengembangan dan belum dapat
  digunakan di lingkungan produksi, sehingga hanya dibahas sebatas rancangan dan implementasi
  awalnya.
- Pengujian dilakukan menggunakan _feature test_ PHPUnit dan pengujian _black box_ pada
  lingkungan lokal.

== Lokasi dan Waktu Kerja Praktik

Kerja Praktik dilaksanakan di #data.instansi.nama, berlokasi di #data.instansi.alamat.
Pelaksanaan kerja praktik bersifat hibrida. Sebagian besar pekerjaan dilakukan secara daring,
dengan setiap anggota tim mengerjakan tiketnya masing-masing secara paralel dan berkoordinasi
melalui papan proyek serta _pull request_ di GitHub. Pertemuan luring di laboratorium diadakan
sesekali untuk diskusi dan koordinasi bersama pembimbing lapangan.
Pelaksanaan berlangsung sejak #data.periode.mulai hingga #data.periode.selesai, terbagi
menjadi satu fase persiapan dan tiga _sprint_ pengembangan. _Sprint_ keempat dijadwalkan
setelah periode kerja praktik berakhir.

== Metodologi Kerja Praktik

Kerja praktik dilaksanakan dengan pendekatan Scrum @scrumguide2020. Pekerjaan dipecah menjadi
tiket pada papan proyek GitHub, lalu dikerjakan dalam _sprint_ berdurasi satu hingga empat minggu.
Setiap tiket diselesaikan melalui _pull request_ yang ditinjau anggota tim sebelum digabung.
Tahapan kerja praktik adalah sebagai berikut.

=== Perumusan Masalah

Perumusan masalah dilakukan pada fase persiapan (Juli–Agustus 2026) melalui _onboarding_,
diskusi dengan pembimbing lapangan, dan pembagian tiket kepada setiap anggota tim.

=== Studi Literatur

Studi literatur dilakukan dengan mempelajari dokumentasi Laravel, Inertia.js, React, panduan
pengujian keamanan OWASP, klasifikasi kelemahan CWE, serta dokumen kontrak API antara
ADVISE DAST dan _scan engine_.

=== Analisis dan Perancangan Sistem

Analisis dan perancangan mencakup identifikasi kebutuhan fungsional, peran pengguna,
struktur basis data, alur pemindaian, serta rancangan antarmuka yang mengikuti _design system_
ADVISE.

=== Implementasi Sistem

Implementasi dilakukan per tiket dalam _sprint_ 1 sampai 3 menggunakan Laravel 10, Inertia.js,
React 19, TypeScript, Tailwind CSS 4, dan MySQL.

=== Pengujian dan Evaluasi

Setiap fitur dilengkapi _feature test_ PHPUnit yang dijalankan sebelum _pull request_
digabung. Hasil pengujian dievaluasi terhadap kebutuhan fungsional.

=== Kesimpulan dan Saran

Tahap akhir adalah menyusun kesimpulan dari hasil kerja praktik dan saran untuk tiket yang
belum selesai pada _sprint_ berikutnya.

== Sistematika Laporan

=== Bab I Pendahuluan

Bab ini berisi latar belakang, tujuan, manfaat, rumusan masalah, batasan masalah, lokasi dan
waktu kerja praktik, metodologi, serta sistematika laporan.

=== Bab II Profil Perusahaan

Bab ini berisi gambaran umum instansi tempat kerja praktik dan tim proyek ADVISE.

=== Bab III Tinjauan Pustaka

Bab ini berisi dasar teori dan teknologi yang digunakan dalam proyek kerja praktik.

=== Bab IV Analisis dan Perancangan Sistem

Bab ini berisi analisis kebutuhan serta perancangan arsitektur, basis data, antarmuka, dan
alur sistem ADVISE DAST.

=== Bab V Implementasi Sistem

Bab ini berisi uraian implementasi fitur yang dikerjakan penulis.

=== Bab VI Pengujian dan Evaluasi

Bab ini berisi skenario pengujian dan evaluasi hasil pengujian fitur.

=== Bab VII Kesimpulan dan Saran

Bab ini berisi kesimpulan dan saran dari pelaksanaan kerja praktik.
