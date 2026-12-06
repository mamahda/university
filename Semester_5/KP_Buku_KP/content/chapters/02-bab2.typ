// ============================================================
// WAJIB EDIT — BAB II PROFIL PERUSAHAAN
// ============================================================

#import "../../template/lib.typ": *
#show table: set par(justify: false)
#let data = yaml("../../data.yaml")

= PROFIL PERUSAHAAN

== Profil #data.instansi.nama

#data.instansi.nama adalah laboratorium di bawah #data.institusi.departemen,
#data.institusi.nama. Laboratorium ini menawarkan bidang keahlian yang menekankan kemampuan
lulusan untuk membangun berbagai arsitektur jaringan sesuai standar teknologi terkini serta
menerapkan keamanan jaringan. Bidang keahlian laboratorium meliputi:

#[
#set par(justify: false)
- Sistem Operasi (_Operating System_);
- Jaringan Komputer (_Computer Network_);
- Pemrograman Jaringan (_Network Programming_);
- Jaringan Nirkabel (_Wireless Network_);
- Teknologi Antarjaringan (_Inter-Network Technology_);
- Desain Keamanan Sistem dan Jaringan (_System and Network Security Design_);
- Desain dan Audit Jaringan (_Network Design and Audit_);
- Teknologi IoT (_IoT Technology_);
- Topik Khusus Teknologi Jaringan dan Keamanan Siber Cerdas (_Special Topic Networking
  Technology and Intelligent Cybersecurity_).
]

Salah satu kegiatan riset laboratorium adalah ADVISE DAST, yaitu penelitian dan pengembangan
platform pengujian keamanan aplikasi web berbasis _Dynamic Application Security Testing_.
Penelitian ini diketuai oleh #data.pembimbing-lapangan.nama, yang juga menjadi pembimbing
lapangan selama kerja praktik. Penulis melaksanakan kerja praktik di laboratorium ini sebagai
_Full Stack Developer_ pada proyek ADVISE DAST bersama dua mahasiswa lain.

== Proyek ADVISE DAST

ADVISE DAST adalah platform pengujian keamanan aplikasi web yang terdiri atas dua bagian,
yaitu aplikasi web dan _scan engine_. Aplikasi web berperan sebagai _control plane_ dan
_system of record_ yang bertanggung jawab atas manajemen identitas dan akses (IAM),
pengelolaan target, orkestrasi pemindaian, pemantauan, penyimpanan temuan, dan siklus hidup
laporan. Pemindaian dijalankan oleh _scan engine_ terpisah yang menerima perintah dan
mengirimkan hasilnya kembali ke aplikasi web melalui API. Kerja praktik ini berfokus pada
pengembangan aplikasi web ADVISE DAST.

Pengembangan aplikasi web ADVISE DAST dikelola melalui papan proyek "ADVISE - Web Development" pada GitHub.
Kebutuhan sistem dipecah menjadi dua puluh tiket (WEB-001 sampai WEB-020) yang dibagi kepada
tiga mahasiswa kerja praktik. Setiap anggota memegang satu tema, seperti ditunjukkan pada
@tabel-pembagian-tim.

#figure(
  caption: [Pembagian Tema Tiket Tim Kerja Praktik],
  table(
    columns: (3.2cm, 1fr),
    align: (left, left),
    table.header([*Anggota*], [*Tema dan Tiket*]),
    [Shabrina Amalia Safaana], [Konfigurasi dan eksekusi _scan_ (WEB-005, 007, 009, 010, 011, 013, 020)],
    [Paundra Pujo Darmawan], [IAM dan validasi sebelum _scan_ (WEB-001, 003, 004, 008, 012, 014)],
    [Penulis], [_Finding_, AI, dan laporan (WEB-002, 006, 015, 016, 017, 018, 019)],
  ),
) <tabel-pembagian-tim>

Kode sumber disimpan pada repositori `its-advise/advise-web`. Setiap perubahan diajukan
melalui _pull request_, diperiksa oleh analisis statis PHPStan pada GitHub Actions, dan
mengikuti aturan pesan _commit_ Conventional Commits.

== Lokasi

#data.instansi.nama berlokasi di #data.instansi.alamat. Selama kerja praktik, laboratorium ini menjadi
tempat pertemuan luring tim, sedangkan sebagian besar pengerjaan dilakukan secara daring.
