// ============================================================
// WAJIB EDIT — BAB III TINJAUAN PUSTAKA
// ============================================================

#import "../../template/lib.typ": *

= TINJAUAN PUSTAKA

== Pemindaian Keamanan Aplikasi Web

Pengujian keamanan aplikasi web bertujuan menemukan kelemahan yang dapat dimanfaatkan
penyerang sebelum aplikasi digunakan secara luas. OWASP Web Security Testing Guide membagi
pengujian ke dalam beberapa kategori, antara lain pengumpulan informasi, pengujian
autentikasi, manajemen sesi, validasi masukan, dan penanganan kesalahan @owasp-wstg.

Salah satu pendekatan yang umum digunakan adalah _Dynamic Application Security Testing_
(DAST), yaitu pengujian terhadap aplikasi yang sedang berjalan tanpa melihat kode sumbernya.
Pemindai DAST bekerja dalam dua tahap. Tahap pertama adalah _crawling_, yaitu menjelajahi
halaman untuk menemukan _endpoint_ beserta parameternya. Tahap kedua adalah _scanning_,
yaitu mengirimkan _payload_ uji ke setiap parameter lalu menganalisis respons untuk mendeteksi
kerentanan seperti SQL _injection_, _cross-site scripting_ (XSS), dan _server-side request
forgery_ (SSRF).

Karena pemindai DAST mengirimkan permintaan nyata ke aplikasi target, cakupan (_scope_)
pemindaian harus dibatasi dengan jelas. Pemindaian yang keluar dari _scope_ dapat menguji
sistem milik pihak lain tanpa izin atau mengganggu bagian aplikasi yang sengaja dikecualikan,
seperti halaman _logout_ atau fitur penghapusan data. Oleh karena itu, _scope_ biasanya
dinyatakan sebagai daftar _host_ yang diizinkan, awalan _path_ yang boleh diuji, dan _path_
yang dikecualikan.

== Klasifikasi Kerentanan

Setiap temuan pemindaian perlu diklasifikasikan agar dapat diprioritaskan. Common Weakness
Enumeration (CWE) adalah katalog jenis kelemahan perangkat lunak yang dikelola MITRE, misalnya
CWE-79 untuk XSS dan CWE-89 untuk SQL _injection_ @mitre-cwe. OWASP Top 10 mengelompokkan
risiko keamanan aplikasi web yang paling kritis dan sering dijadikan acuan kategori temuan
@owasp-top10.

Tingkat keparahan (_severity_) menggambarkan besarnya dampak suatu kerentanan. Common
Vulnerability Scoring System (CVSS) menetapkan skala kualitatif _critical_, _high_, _medium_,
_low_, dan _none_ @first-cvss. ADVISE DAST menggunakan lima tingkat, yaitu _critical_,
_high_, _medium_, _low_, dan _info_, dan selalu menampilkan temuan dari tingkat paling parah.

== Laravel dan Onion Architecture

Laravel adalah _framework_ PHP untuk aplikasi web yang menyediakan _routing_, _middleware_,
validasi permintaan, _query builder_, migrasi basis data, antrean, dan _scheduler_
@laravel-docs. ADVISE DAST menggunakan Laravel 10 dengan PHP 8.1 atau lebih baru.

Kode ADVISE DAST disusun dengan Onion Architecture. Pola ini menempatkan model domain di
lapisan terdalam, dikelilingi lapisan layanan aplikasi, lalu lapisan infrastruktur dan
antarmuka di bagian terluar @palermo2008. Ketergantungan hanya boleh mengarah ke dalam:
lapisan domain tidak mengetahui basis data maupun HTTP, sedangkan akses data dilakukan
melalui _interface repository_ yang diimplementasikan di lapisan infrastruktur. Pemisahan
ini membuat logika bisnis mudah diuji dan implementasi infrastruktur mudah diganti,
misalnya mengganti _scan engine_ tiruan dengan _scan engine_ sungguhan.

== Inertia.js, React, dan TypeScript

Inertia.js menghubungkan _controller_ sisi server dengan komponen antarmuka sisi klien tanpa
perlu membangun REST API terpisah untuk setiap halaman @inertia-docs. _Controller_ Laravel
mengembalikan nama halaman beserta datanya, lalu Inertia merender komponen React yang sesuai
dan menangani navigasi tanpa memuat ulang seluruh halaman.

React adalah pustaka JavaScript untuk membangun antarmuka berbasis komponen @react-docs.
TypeScript menambahkan sistem tipe statis pada JavaScript sehingga kesalahan tipe data dapat
ditemukan saat kompilasi @typescript-docs. ADVISE DAST menggunakan React 19 dan TypeScript.

== Tailwind CSS dan Design System

Tailwind CSS adalah _framework_ CSS berbasis kelas utilitas @tailwind-docs. Pada versi 4,
nilai desain seperti warna, ukuran huruf, dan jarak dapat didefinisikan sebagai _token_ di
dalam blok `@theme` pada berkas CSS. ADVISE DAST mendefinisikan _token_ warna untuk tema
terang dan gelap, termasuk warna khusus untuk setiap tingkat _severity_.

_Design system_ adalah kumpulan prinsip, _token_, dan komponen yang dipakai bersama agar
antarmuka konsisten. Dokumen `DESIGN.md` pada repositori ADVISE DAST menetapkan prinsip seperti
"_colour is meaning_" dan "_severity first_", jenis huruf IBM Plex Sans dan IBM Plex Mono,
serta pola tata letak _Shell_, _PageHeader_, dan _Tabs_.

== Basis Data Relasional MySQL

Basis data relasional menyimpan data dalam tabel yang saling terhubung melalui kunci primer
dan kunci asing @elmasri2016. MySQL adalah sistem manajemen basis data relasional yang
mendukung transaksi dan kolom bertipe JSON @mysql-docs. ADVISE DAST menggunakan MySQL sebagai
basis data utama, serta SQLite _in-memory_ saat pengujian.

== Idempotensi dan Redaksi Data Sensitif

Komunikasi antara _scan engine_ dan ADVISE DAST melalui jaringan dapat mengalami pengiriman
ulang, misalnya ketika _engine_ tidak menerima balasan lalu mencoba lagi. Operasi yang
idempoten menghasilkan keadaan akhir yang sama walaupun dijalankan lebih dari sekali. Pada
ADVISE DAST, idempotensi dicapai dengan mencatat identitas setiap _batch_ dan menyimpan temuan
berdasarkan _fingerprint_ uniknya.

Bukti kerentanan berupa permintaan dan respons HTTP dapat memuat data sensitif seperti
kata sandi, _token_, dan _cookie_ sesi. Redaksi adalah proses mengganti nilai sensitif
tersebut dengan penanda tetap sebelum data disimpan atau ditampilkan, sehingga bukti tetap
berguna tanpa membocorkan kredensial.

== Mustache dan Dompdf

Mustache adalah bahasa templat tanpa logika (_logic-less_) yang hanya mengenal penanda
variabel `{{nama}}` dan bagian berulang `{{#daftar}}...{{/daftar}}` @mustache-spec. Karena
templat tidak dapat menjalankan kode, templat aman disimpan di basis data dan diubah tanpa
mengubah aplikasi. Dompdf adalah pustaka PHP yang mengubah dokumen HTML dan CSS menjadi PDF
@dompdf. ADVISE DAST merender templat Mustache menjadi HTML, lalu mengubahnya menjadi PDF
dengan Dompdf.

== Pengujian Perangkat Lunak

Pengujian _black box_ berfokus pada masukan dan keluaran sistem tanpa memeriksa struktur
kodenya @sommerville2016 @pressman2020. Penguji memberikan masukan sesuai skenario, lalu
membandingkan keluaran dengan hasil yang diharapkan.

PHPUnit adalah kerangka pengujian untuk PHP @phpunit-docs. Laravel menyediakan _feature test_
di atas PHPUnit untuk mengirim permintaan HTTP ke aplikasi dan memeriksa respons serta isi
basis data. Pada ADVISE DAST, _feature test_ dijalankan dengan basis data SQLite
_in-memory_ sehingga setiap pengujian dimulai dari keadaan bersih.
