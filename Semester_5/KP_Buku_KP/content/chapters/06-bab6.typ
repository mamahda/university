// ============================================================
// WAJIB EDIT — BAB VI PENGUJIAN DAN EVALUASI
// ============================================================

#import "../../template/lib.typ": *
#show table: set par(justify: false)

= PENGUJIAN DAN EVALUASI

Bab ini menjelaskan pengujian terhadap fitur ADVISE DAST yang dikerjakan penulis, yaitu
_logout_, penentuan _scope_ pemindaian, penyimpanan hasil _scanner_, detail kerentanan, dan
pembuatan laporan berdasarkan templat.

== Tujuan Pengujian

Pengujian bertujuan memastikan kebutuhan fungsional F02, F05, F07, F08, dan F10 berjalan
sesuai rancangan. Pengujian juga memastikan aturan pengamanan berjalan, yaitu _callback_
tanpa _token_ ditolak, _batch_ yang dikirim ulang tidak menggandakan data, data sensitif
diredaksi, dan nilai dari _scanner_ tidak dapat menyisipkan HTML ke dalam laporan.

== Kriteria Pengujian

Pengujian dilakukan dengan dua cara. Pertama, _feature test_ PHPUnit yang mengirim permintaan
HTTP ke aplikasi dan memeriksa respons serta isi basis data. Pengujian ini dijalankan dengan
perintah `make test` (`php artisan test -c phpunit.xml`) pada basis data SQLite
_in-memory_. Kedua, pengujian _black box_ secara manual melalui peramban untuk fitur yang
belum memiliki _feature test_, yaitu _logout_.

Sebuah skenario dinyatakan berhasil apabila keluaran sistem, berupa kode status HTTP, data
yang tersimpan, atau tampilan halaman, sama dengan hasil yang diharapkan.

== Skenario Pengujian

Skenario pengujian ditunjukkan pada @tabel-skenario. Kolom Sumber menunjukkan berkas
_feature test_ yang menguji skenario tersebut.

#allow-table-break[#figure(
  caption: [Skenario Pengujian Fungsional],
  table(
    columns: (0.8cm, 1fr, 1fr, 2.8cm),
    align: (center, left, left, left),
    table.header([*No*], [*Skenario*], [*Hasil yang Diharapkan*], [*Sumber*]),
    table.cell(colspan: 4)[*_Logout_ (F02)*],
    [1], [Pengguna menekan _Sign out_], [Sesi diakhiri dan diarahkan ke halaman _login_], [Manual],
    [2], [Membuka halaman proyek setelah _logout_], [Diarahkan ke halaman _login_], [Manual],
    table.cell(colspan: 4)[*_Scope_ Pemindaian (F05)*],
    [3], [Memulai _scan_ domain tanpa pengaturan _scope_], [_Host_ target dan batas profil dikirim ke _engine_], [`Start​Request​Test`],
    [4], [Menambahkan _allowed hosts_], [_Host_ dibersihkan dan ditambahkan ke _host_ target], [`Start​Request​Test`],
    [5], [Membatasi _allowed paths_], [Batas dikirim hanya sebagai pola _include_], [`Start​Request​Test`],
    [6], [Mengaktifkan _limit to sub-directories_], [_Scan_ dibatasi pada folder URL awal], [`Start​Request​Test`],
    [7], [Mengisi _excluded paths_], [Menjadi pola _exclude_ bagi _crawler_], [`Start​Request​Test`],
    [8], [Domain dengan alamat yang bukan URL], [Permintaan _start_ ditolak], [`Start​Request​Test`],
    [9], [Memilih parameter _endpoint_], [Parameter terpilih dikirim pada _scan_ berikutnya], [`Parameter​Override​Test`],
    [10], [Lokasi parameter selain _query_, _form_, _json_], [Ditolak validasi], [`Parameter​Override​Test`],
    [11], [_Crawling_ baru setelah parameter dipilih], [Pilihan parameter tidak terhapus], [`Parameter​Override​Test`],
    [12], [Mengubah parameter tanpa _permission_ _endpoint_], [Ditolak], [`Parameter​Override​Test`],
    [13], [Mengisi `max_relogins` di luar 0–20], [Ditolak validasi], [`Domain​Settings​Test`],
    table.cell(colspan: 4)[*Penyimpanan Hasil _Scanner_ (F07)*],
    [14], [_Callback_ tanpa _token engine_], [Ditolak], [`Engine​Callback​Test`],
    [15], [_Callback_ dengan sesi pengguna yang _login_], [Ditolak, pengguna bukan _engine_], [`Engine​Callback​Test`],
    [16], [Isi tidak valid atau _scan_ tidak dikenal], [Dijawab dengan format galat kontrak], [`Engine​Callback​Test`],
    [17], [Mengirim _batch_ yang sama dua kali], [Data tersimpan satu kali], [`Engine​Callback​Test`],
    [18], [Mengirim temuan], [Temuan tersimpan beserta detailnya dan tampil di _scan_], [`Engine​Callback​Test`],
    [19], [Temuan yang sama terlihat lagi], [Hasil diperbarui dan status analis dipertahankan], [`Engine​Callback​Test`],
    [20], [Temuan datang sebelum laporan _crawling_], [Keduanya berbagi satu _endpoint_], [`Engine​Callback​Test`],
    [21], [Teks panjang dan waktu yang lebih maju], [Teks dipotong, waktu disimpan sebagai sekarang], [`Engine​Callback​Test`],
    [22], [_Proof_ berisi kredensial masuk], [Nilai kredensial diredaksi], [`Engine​Callback​Test`],
    [23], [_Batch_ penuh berisi 100 temuan], [Tersimpan dan tidak terkena _rate limit_ API], [`Engine​Callback​Test`],
    table.cell(colspan: 4)[*Detail Kerentanan (F08)*],
    [24], [Membuka temuan dari _engine_], [Detail tampil sebagai teks], [`Vulnerability​Detail​Test`],
    [25], [Membuka temuan simulasi], [Kolom detail yang tidak ada dihilangkan], [`Vulnerability​Detail​Test`],
    table.cell(colspan: 4)[*Laporan Berdasarkan Templat (F10)*],
    [26], [Admin membuat laporan], [Laporan dan PDF terbentuk], [`Report​Test`],
    [27], [Status temuan diubah setelah laporan dibuat], [Isi laporan tidak berubah (_snapshot_)], [`Report​Test`],
    [28], [Laporan untuk _run_ tertentu], [Hanya berisi temuan _run_ tersebut], [`Report​Test`],
    [29], [Bukti temuan berisi HTML], [HTML di-_escape_ pada _snapshot_], [`Report​Test`],
    [30], [Membuat laporan tanpa temuan], [Laporan tetap berhasil dibuat], [`Report​Test`],
    [31], [Membuat atau menghapus laporan tanpa _permission_], [Ditolak], [`Report​Test`],
    [32], [Mengunduh laporan tanpa akses proyek], [Ditolak], [`Report​Test`],
    [33], [Temuan dengan beberapa jenis], [Dikelompokkan per jenis, paling parah lebih dulu], [`Report​Test`],
  ),
) <tabel-skenario>]

== Evaluasi Pengujian

_Feature test_ dijalankan dengan PHPUnit pada basis data SQLite _in-memory_. Seluruh 192
_feature test_ pada repositori ADVISE DAST, dengan total 2.886 asersi, lulus tanpa kegagalan.
Berkas tes yang menjadi sumber skenario pada @tabel-skenario juga lulus seluruhnya. Pengujian
_logout_ dilakukan secara manual terhadap aplikasi yang dijalankan di lingkungan lokal.
Sebelum _logout_, halaman proyek dapat dibuka. Setelah _logout_, sesi diakhiri dan permintaan
ke halaman proyek diarahkan kembali ke halaman _login_. Hasil pengujian dirangkum pada
@tabel-evaluasi.

#figure(
  caption: [Hasil Evaluasi Pengujian],
  table(
    columns: (1.6cm, 1fr, 2cm, 1.7cm),
    align: (center, left, center, center),
    table.header([*No*], [*Keterangan*], [*Tes Lulus*], [*Hasil*]),
    [1–2], [_Logout_ mengakhiri sesi], [Manual], [Berhasil],
    [3–13], [_Scope_ pemindaian dan pilihan parameter diterapkan], [24 dari 24], [Berhasil],
    [14–23], [Penyimpanan hasil _scanner_ aman dan idempoten], [19 dari 19], [Berhasil],
    [24–25], [Detail kerentanan tampil sesuai data], [2 dari 2], [Berhasil],
    [26–33], [Laporan berdasarkan templat dan hak aksesnya], [14 dari 14], [Berhasil],
  ),
) <tabel-evaluasi>

Kolom Tes Lulus menunjukkan jumlah _feature test_ yang lulus pada berkas sumber skenario,
yaitu:

#[
#set par(justify: false)
- _scope_: `StartRequestTest`, `ParameterOverrideTest`, dan `DomainSettingsTest`;
- penyimpanan hasil _scanner_: `EngineCallbackTest`;
- detail kerentanan: `VulnerabilityDetailTest`;
- laporan: `ReportTest` dan `ReportTemplateMigrationTest`.
]

== Analisis Perbandingan Sistem

Perbandingan proses pengujian keamanan sebelum dan sesudah menggunakan ADVISE DAST
ditunjukkan pada @tabel-perbandingan.

#figure(
  caption: [Perbandingan Proses Manual dan ADVISE DAST],
  table(
    columns: (2.6cm, 1fr, 1fr),
    align: (left, left, left),
    table.header([*Aspek*], [*Proses Manual*], [*ADVISE DAST*]),
    [_Scope_ pemindaian], [Dicatat terpisah, tidak ditegakkan], [Diterjemahkan otomatis menjadi pola _include_/_exclude_ bagi _engine_],
    [Penyimpanan temuan], [Berkas keluaran alat yang terpisah], [Satu basis data dengan _fingerprint_ unik per _run_],
    [Pengiriman ulang], [Berpotensi menggandakan data], [_Batch_ tercatat sehingga disimpan satu kali],
    [Data sensitif], [Kredensial dapat ikut tersimpan], [Diredaksi menjadi `••••` sebelum disimpan],
    [Status temuan], [Dicatat manual], [Dipertahankan antarpemindaian],
    [Penelaahan bukti], [Membuka berkas mentah], [Panel samping dengan tab _Advisory_ dan _Proofs_],
    [Laporan], [Disusun ulang secara manual], [PDF otomatis dari templat dan _snapshot_],
  ),
) <tabel-perbandingan>

Perbandingan ini disusun berdasarkan rancangan sistem dan skenario pengujian. Pengukuran
waktu proses secara kuantitatif belum dilakukan.
