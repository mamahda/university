// ============================================================
// WAJIB EDIT — BAB IV ANALISIS DAN PERANCANGAN SISTEM
// ============================================================

#import "../../template/lib.typ": *
#show table: set par(justify: false)

= ANALISIS DAN PERANCANGAN SISTEM

== Analisis Sistem

Tahap analisis sistem bertujuan memahami alur pengujian keamanan sebelum ADVISE DAST
digunakan, mengidentifikasi hambatannya, lalu merumuskan kebutuhan sistem yang diusulkan.

=== Analisis Sistem Berjalan

Sebelum ADVISE DAST dikembangkan, alat pemindai keamanan dijalankan secara terpisah oleh
analis. Target dan batas cakupan pemindaian dicatat secara manual, sehingga tidak ada jaminan
pemindaian berhenti pada _host_ dan _path_ yang telah disepakati. Hasil pemindaian berupa
berkas keluaran alat yang formatnya berbeda-beda dan sering memuat data sensitif seperti
_cookie_ sesi atau kata sandi akun uji. Laporan untuk pengembang dan manajemen kemudian
disusun ulang secara manual dari berkas tersebut.

Kondisi ini menimbulkan beberapa masalah. Pertama, _scope_ pemindaian tidak ditegakkan oleh
sistem. Kedua, temuan dari beberapa kali pemindaian sulit dibandingkan karena tidak memiliki
identitas yang tetap. Ketiga, bukti kerentanan dapat membocorkan kredensial. Keempat,
penyusunan laporan memakan waktu dan formatnya tidak seragam.

=== Analisis Sistem Usulan

Sistem usulan adalah ADVISE DAST, aplikasi web yang menyimpan seluruh data pemindaian dalam
satu basis data. Analis mendaftarkan proyek dan domain target, menetapkan _scope_ pada
pengaturan domain, lalu menjalankan pemindaian dengan profil tertentu. ADVISE DAST mengirim
perintah ke _scan engine_ beserta _scope_ yang sudah diterjemahkan ke pola yang dipahami
_engine_. Selama pemindaian berjalan, _engine_ mengirimkan status, _endpoint_, dan temuan
secara bertahap melalui API _callback_. ADVISE DAST menyimpan temuan tersebut setelah
meredaksi data sensitif, menampilkannya kepada analis, dan menghasilkan laporan PDF
berdasarkan templat.

Kebutuhan fungsional sistem ditunjukkan pada @tabel-kebutuhan. Kebutuhan yang ditandai
dengan tanda bintang (\*) merupakan tanggung jawab penulis.

#figure(
  caption: [Kebutuhan Fungsional Sistem],
  table(
    columns: (1.2cm, 1fr, 1.9cm),
    align: (center, left, center),
    table.header([*Kode*], [*Kebutuhan Fungsional*], [*Tiket*]),
    [F01], [Pengguna dapat masuk ke sistem], [WEB-001],
    [F02\*], [Pengguna dapat keluar dari sistem dan sesinya diakhiri], [WEB-002],
    [F03], [Admin dapat mengatur peran dan hak akses pengguna], [WEB-003, 004],
    [F04], [Pengguna dapat membuat target _scan_ berupa proyek dan domain], [WEB-005],
    [F05\*], [Pengguna dapat menentukan _scope_ pemindaian per domain dan per _endpoint_], [WEB-006],
    [F06],
    [Pengguna dapat mengatur profil autentikasi, profil _scan_, dan berkas konfigurasi domain],
    [WEB-007, 009, 020],

    [F07\*], [Sistem menyimpan status, _endpoint_, dan temuan yang dikirim _scan engine_], [WEB-015],
    [F08\*], [Pengguna dapat melihat daftar dan detail kerentanan beserta buktinya], [WEB-016],
    [F09], [Sistem mengirim ringkasan hasil _scan_ ke AI dan menampilkan laporan AI], [WEB-017, 018],
    [F10\*], [Pengguna dapat membuat, mengunduh, dan menghapus laporan berdasarkan templat], [WEB-019],
  ),
) <tabel-kebutuhan>

Sistem memiliki lima peran bawaan. Hak akses setiap peran ditentukan oleh kumpulan
_permission_ yang dapat diubah oleh admin, kecuali peran admin yang selalu memiliki seluruh
_permission_. Pembagian peran ditunjukkan pada @tabel-peran.

#figure(
  caption: [Peran Pengguna],
  table(
    columns: (3.2cm, 1fr),
    align: (left, left),
    table.header([*Peran*], [*Keterangan*]),
    [Admin],
    [Memiliki seluruh _permission_ dan tidak dapat diubah; mengelola pengguna, peran, organisasi, dan profil _scan_],

    [Security Analyst],
    [Membuat dan menelaah _scan_, memeriksa temuan, serta membuat laporan. Secara bawaan memiliki seluruh _permission_ kelompok Domains, Scans, dan Reports],

    [Project Manager], [Mengoordinasikan proyek dan cakupan pengujiannya],
    [Developer], [Menelaah hasil pengujian aplikasi],
    [Viewer], [Melihat proyek dan hasil _scan_],
  ),
) <tabel-peran>

Selain _permission_ global, akses ke suatu proyek juga dibatasi keanggotaan. Pengguna hanya
dapat mengubah data proyek apabila ia admin atau anggota tim proyek tersebut.

== Perancangan Sistem

Perancangan sistem mencakup arsitektur aplikasi, basis data, antarmuka, alur sistem, dan
keluaran sistem.

=== Arsitektur Aplikasi

ADVISE DAST menggunakan arsitektur _client-server_ dengan Laravel di sisi server dan React
yang dirender melalui Inertia.js di sisi klien. Kode server disusun dengan Onion Architecture
yang terdiri atas empat lapisan.

- *Domain* (`app/Core/Domain/Models`) berisi objek domain seperti `Scan`, `Result`, `Report`,
  dan `DomainSetting` dalam bentuk kelas PHP biasa.
- *Application* (`app/Core/Application/Service`) berisi kasus penggunaan, masing-masing
  terdiri atas kelas _Request_ dan _Service_, misalnya `Scan/CreateScan` dan
  `Report/GenerateReport`.
- *Infrastructure* (`app/Core/Domain/Infrastructure`) berisi _interface repository_ beserta
  implementasi berbasis _query builder_, serta pengikatan _interface_ ke implementasinya.
- *Presentation* (`app/Http`) berisi _controller_ halaman Inertia, _controller_ API JSON, dan
  _middleware_.

Pengikatan _dependency_ juga memilih implementasi _scan engine_ (tiruan atau HTTP) dan
penulis laporan AI (tiruan atau OpenAI) berdasarkan konfigurasi, sehingga pengembangan dan
pengujian dapat berjalan tanpa layanan eksternal. Arsitektur aplikasi ditunjukkan pada
@gambar-arsitektur.

#gambar(
  "../assets/figures/diagram-arsitektur.svg",
  width: 100%,
  caption: [Arsitektur Aplikasi ADVISE DAST],
) <gambar-arsitektur>

=== Perancangan Basis Data

Basis data ADVISE DAST terdiri atas tabel IAM, tabel target, tabel pemindaian, dan tabel
laporan. Tabel utama beserta relasinya ditunjukkan pada @tabel-basis-data.

#figure(
  caption: [Struktur Tabel Basis Data],
  table(
    columns: (3.2cm, 1fr, 3.2cm),
    align: (left, left, left),
    table.header([*Tabel*], [*Fungsi*], [*Relasi Utama*]),
    [users], [Akun pengguna dan _hash_ kata sandi], [Dirujuk user_roles],
    [roles], [Daftar peran], [Dirujuk user_roles],
    [user_roles], [Peran milik pengguna], [user_id, role_id],
    [permissions], [Daftar _permission_], [Dirujuk role_permissions],
    [role_permissions], [_Permission_ milik peran], [role_id, permission_id],
    [organizations], [Organisasi pemilik proyek], [user_id],
    [projects], [Proyek pengujian beserta status dan periode], [organization_id],
    [project_teams], [Anggota proyek dan perannya], [project_id, user_id],
    [domains], [Domain target suatu proyek], [project_id],
    [domain_settings], [_Scope_, autentikasi, dan opsi _crawling_ per domain], [domain_id (unik)],
    [endpoints], [_Endpoint_ hasil _crawling_ dan pilihan parameter], [domain_id],
    [scan_profiles], [Kecepatan, kedalaman, dan jenis pemeriksaan], [Dirujuk scans],
    [scan_profile\_​versions], [Riwayat konfigurasi profil], [scan_profile_id],
    [scans], [Pemindaian, status, _snapshot_ profil dan _scope_], [domain_id, scan_profile_id],
    [scan_runs], [Setiap putaran (_run_) suatu pemindaian], [scan_id],
    [engine_batches], [Identitas _batch_ yang sudah diterima], [scan_id],
    [results], [Temuan dan hasil bersih per _endpoint_], [scan_id, endpoint_id],
    [report_templates], [Templat laporan Mustache], [Dirujuk reports],
    [reports], [Laporan, _snapshot_ data, dan lokasi PDF], [scan_id, reporttemplate\_​id],
  ),
) <tabel-basis-data>

Tabel `results` memiliki kunci unik gabungan (`fingerprint`, `scan_id`, `run_number`) sehingga
satu temuan hanya tersimpan sekali dalam satu putaran pemindaian. Kolom `severity` bertipe
_enum_ _critical_, _high_, _medium_, _low_, dan _info_, sedangkan kolom `status` bertipe
_enum_ _open_, _fixed_, _false_positive_, dan _ignored_. Detail temuan seperti bukti,
deskripsi, dan rekomendasi perbaikan disimpan dalam kolom `response_data` berformat JSON.
Diagram relasi entitas ditunjukkan pada @gambar-erd.

#gambar(
  "../assets/figures/diagram-erd.svg",
  width: 100%,
  caption: [_Entity Relationship Diagram_ ADVISE DAST],
) <gambar-erd>

=== Perancangan Antarmuka

Antarmuka mengikuti _design system_ pada `DESIGN.md`. Setiap halaman tersusun atas tiga
bagian: _Shell_ berisi navigasi utama dan menu pengguna, _PageHeader_ berisi judul serta
aksi halaman, dan _Tabs_ untuk berpindah antarbagian. Setiap tab memiliki URL sendiri,
misalnya `/projects/{id}/scans/{scanId}/vulnerabilities`, sehingga tombol kembali pada
peramban mengembalikan pengguna ke tab sebelumnya dan tautan dapat dibagikan.

Warna digunakan untuk menyampaikan makna, bukan hiasan. Setiap tingkat _severity_ memiliki
warna tetap, temuan selalu diurutkan dari yang paling parah, dan nilai yang diredaksi
ditampilkan sebagai `••••`. Detail kerentanan dibuka dalam panel samping (_side peek_)
sehingga analis dapat menelusuri banyak temuan tanpa meninggalkan daftar.

=== Perancangan Alur Sistem

Alur utama sistem dimulai dari pembuatan proyek dan domain, penetapan _scope_, pembuatan dan
penjalanan _scan_, penerimaan _callback_ dari _scan engine_, penelaahan temuan, hingga
pembuatan laporan. Alur ini ditunjukkan pada @gambar-alur.

#gambar("../assets/figures/diagram-alur.svg", width: 100%, caption: [Alur Sistem ADVISE DAST]) <gambar-alur>

Komunikasi antara ADVISE DAST dan _scan engine_ terjadi dua arah. Saat pemindaian dimulai,
ADVISE DAST mengirim permintaan berisi URL target, _scope_, profil, dan data autentikasi.
Selama pemindaian berjalan, _engine_ memanggil tiga _endpoint callback_, yaitu `status`,
`endpoints`, dan `findings`, dengan _token_ rahasia pada _header_ `Authorization`. Setiap
pengiriman membawa `batch_id` dan `run_number` agar ADVISE DAST dapat mengenali pengiriman
ulang dan memisahkan hasil setiap putaran.

=== Perancangan Output Sistem

Keluaran sistem terdiri atas halaman dasbor pemindaian, daftar _endpoint_, daftar dan detail
kerentanan, serta laporan PDF. Laporan dibuat dari templat Mustache yang tersimpan di tabel
`report_templates`. Sistem menyediakan templat bawaan OWASP Testing Guide. Selain itu, dirancang dua templat
berbasis AI, yaitu laporan untuk pengembang dan laporan eksekutif, yang masih dalam tahap
pengembangan. Isi data yang dipakai
untuk laporan disimpan sebagai _snapshot_, sehingga laporan tidak berubah walaupun status
temuan diperbarui setelahnya.
