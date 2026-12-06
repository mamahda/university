// ============================================================
// WAJIB EDIT — BAB V IMPLEMENTASI SISTEM
// Tiap potongan kode dibungkus #kode-sumber() agar masuk
// DAFTAR KODE SUMBER secara otomatis.
// ============================================================

#import "../../template/lib.typ": *
#let data = yaml("../../data.yaml")
#show table: set par(justify: false)

#show raw.where(block: true): set text(size: 7pt)

= IMPLEMENTASI SISTEM

== Implementasi Sistem

Rancangan pada BAB IV diimplementasikan pada repositori `its-advise/advise-web`. Bab ini
membahas implementasi fitur yang menjadi tanggung jawab penulis, yaitu _logout_ (WEB-002),
penentuan _scope_ pemindaian (WEB-006), penyimpanan hasil _scanner_ (WEB-015), detail
kerentanan (WEB-016), pembuatan laporan berdasarkan templat (WEB-019), serta perbaikan tata
letak dan _design system_. Fitur laporan AI (WEB-017 dan WEB-018) masih dalam tahap
pengembangan sehingga dibahas singkat.

== Lingkungan Implementasi

Perangkat lunak yang digunakan dalam implementasi ditunjukkan pada @tabel-lingkungan.

#figure(
  caption: [Lingkungan Implementasi],
  table(
    columns: (3.4cm, 1fr),
    align: (left, left),
    table.header([*Komponen*], [*Spesifikasi*]),
    [Bahasa Pemrograman], [PHP 8.1+ (CI menggunakan PHP 8.2), TypeScript 7],
    [_Framework_ Server], [Laravel 10, Laravel Sanctum 3, Inertia Laravel 2],
    [_Framework_ Klien], [React 19, Inertia React 3, Tailwind CSS 4, Vite 8],
    [Basis Data], [MySQL (pengembangan), SQLite _in-memory_ (pengujian)],
    [Pustaka PHP], [barryvdh/laravel-dompdf 3.1, mustache/mustache 3.2, Guzzle 7],
    [Pustaka JavaScript], [lucide-react, recharts 3, axios],
    [Pengujian dan Kualitas], [PHPUnit 10, PHPStan 1.10 + Larastan (level 5), Laravel Pint],
    [Alur Kerja], [Git, GitHub Actions, Husky, commitlint (Conventional Commits), lint-staged],
  ),
) <tabel-lingkungan>

== Implementasi Fitur Sistem

=== Implementasi _Logout_

_Logout_ diproses oleh _endpoint_ `POST /api/logout` yang dilindungi _middleware_ `auth`.
Karena grup API memakai _middleware_ Sanctum untuk permintaan dari _frontend_, _endpoint_ ini
bekerja dengan sesi peramban yang sama dengan halaman Inertia. Metode `logout` pada
`UserController` mengakhiri autentikasi, membatalkan sesi, dan membuat ulang _token_ CSRF
agar sesi lama tidak dapat digunakan kembali, seperti ditunjukkan pada @kode-logout. Pada
antarmuka, menu "_Sign out_" di komponen `Shell` memanggil _endpoint_ tersebut.

#kode-sumber(caption: [Metode _logout_ pada UserController], ```php
public function logout(Request $request)
{
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
}
```) <kode-logout>

=== Implementasi Penentuan _Scope_ Pemindaian

_Scope_ disimpan per domain pada tabel `domain_settings` dalam kolom `allowed_hosts`,
`allowed_paths`, `excluded_paths`, dan `limit_to_subdirs`. Pengguna mengisinya pada kartu
"_Crawling options & scope rules_" di halaman pengaturan domain. Data divalidasi oleh
`DomainApiController::updateSettings` lalu disimpan oleh `DomainSettingsService`, yang juga
mengenkripsi kredensial autentikasi.

Saat pemindaian dimulai, kelas `EngineScope` menerjemahkan pengaturan tersebut menjadi
daftar _host_ dan pola _regular expression_ dengan sintaks RE2 yang dipahami _scan engine_.
Aturan yang diterapkan adalah sebagai berikut.

- _Host_ target selalu termasuk _scope_, dan _allowed hosts_ menambahkan _host_ lain.
- _Allowed path_ "/" berarti tidak ada batasan _path_.
- Jika _path_ dibatasi, hanya pola _include_ yang dikirim dan halaman awal selalu disertakan.
- Opsi _limit to sub-directories_ membatasi pemindaian pada folder URL awal.
- _Excluded paths_ diterjemahkan menjadi pola _exclude_ bagi _crawler_.

Pembentukan pola _path_ ditunjukkan pada @kode-scope. Awalan `/app` cocok dengan `/app`,
`/app/...`, dan `/app?x=1`, tetapi tidak cocok dengan `/application`, sehingga _scope_ tidak
melebar secara tidak sengaja.

#kode-sumber(caption: [Penerjemahan _scope_ menjadi pola RE2 pada EngineScope], ```php
// The target itself is always in scope;
// Allowed Hosts adds to it.
$hosts = array_values(array_unique([$host,
    ...array_filter(array_map(self::host(...),
        self::strings($settings->getAllowedHosts())))]));

private static function pathPattern(string $prefix): string
{
    return self::quote($prefix)
        .(str_ends_with($prefix, '/') ? '' : '(/|\?|#|$)');
}
```) <kode-scope>

Selain _scope_ domain, pengguna dapat memilih parameter yang diuji pada setiap _endpoint_
melalui `ParametersModal`. Pilihan disimpan di kolom `endpoints.parameters_override` dengan
lokasi parameter dibatasi pada `query`, `form`, atau `json` dan paling banyak 100 parameter.
Ketika _scan_ dibuat, `CreateScanService` hanya mengambil batas kedalaman, _timeout_,
konkurensi, jeda, dan percobaan ulang dari profil _scan_, lalu menyimpannya di
`scans.scope_snapshot`. Nilai _scope_ tidak pernah diambil langsung dari permintaan pengguna,
sehingga _scope_ tidak dapat dilebihkan melalui API.

=== Implementasi Penyimpanan Hasil _Scanner_

_Scan engine_ mengirimkan hasil pemindaian ke tiga _endpoint callback_, yaitu
`POST /api/engine/v1/scans/{scanId}/status`, `/endpoints`, dan `/findings`. Ketiganya
dilindungi _middleware_ `EngineToken` yang membandingkan _token Bearer_ dengan
`ENGINE_CALLBACK_TOKEN` menggunakan `hash_equals`. Jika _token_ belum dikonfigurasi, seluruh
permintaan ditolak.

`EngineCallbackController` menolak isi permintaan yang lebih besar dari 1 MB dan memvalidasi
setiap temuan, seperti ditunjukkan pada @kode-validasi-finding. Hanya kolom yang wajib untuk
menyimpan hasil yang diwajibkan, sedangkan kolom lain bersifat opsional. Kolom yang tidak
dikenal diabaikan agar satu kolom yang salah tidak menyebabkan seluruh _batch_ hilang.
Permintaan dengan `scan_id` yang tidak sama dengan URL ditolak dengan kode 400, _scan_ yang
tidak dikenal dijawab 404, dan _run_ yang lebih baru dari _run_ aktif dijawab 503 dengan
_header_ `Retry-After`.

#kode-sumber(caption: [Aturan validasi _batch_ temuan], ```php
private const FINDINGS = [
    'batch_id' => ['required', 'string', 'max:100'],
    'findings' => ['present', 'array', 'max:100'],
    'findings.*.id' => ['required', 'string', 'max:64'],
    'findings.*.rule' => ['required', 'string'],
    'findings.*.title' => ['required', 'string'],
    'findings.*.severity' =>
        ['required', 'in:critical,high,medium,low,info'],
    'findings.*.method' => ['required', 'string', 'max:20'],
    'findings.*.url' => ['required', 'string'],
    'findings.*.detected_at' => ['required', 'date'],
    'findings.*.cwe' => ['nullable', 'string'],
    'findings.*.evidence' => ['nullable', 'string'],
    'findings.*.proofs' => ['nullable', 'array'],
    // ...
];
```) <kode-validasi-finding>

Temuan yang lolos validasi diproses oleh `EngineCallbackService::findings` di dalam satu
transaksi basis data, seperti ditunjukkan pada @kode-simpan-finding. Langkah pertama adalah
mencatat `batch_id` dengan `insertOrIgnore`. Jika _batch_ yang sama sudah pernah diterima,
proses berhenti sehingga pengiriman ulang tidak menggandakan data. Temuan yang datang lebih
dulu dari _endpoint_-nya tetap disimpan dengan membuat _endpoint_ tersebut dari data temuan.
Waktu deteksi yang lebih maju dari waktu server disimpan sebagai waktu sekarang.

#kode-sumber(caption: [Penyimpanan _batch_ temuan dalam satu transaksi], ```php
DB::transaction(function () use ($scan, $batch) {
    $run = (int) $batch['run_number'];
    if (!$this->batch_repository->record(
        $scan->getScanId(), $batch['batch_id'],
        'findings', $run)) {
        return; // batch already stored
    }
    $redactor = HttpMessageRedactor::forDomain(...);
    // ... endpoints created from findings if missing
    foreach ($findings as $finding) {
        $rows[] = [
            'fingerprint' => strtolower($finding['id']),
            'endpoint_id' =>
                $ids[$this->key($finding['endpoint'])],
            'severity' => $finding['severity'],
            'response_data' => FindingDetails::encode(
                FindingDetails::fields($finding, $redactor)),
            'scanned_at' => min(
                $this->time($finding['detected_at']), $now
            )->format('Y-m-d H:i:s'),
        ];
    }
    $this->result_repository->saveFindings(
        $scan->getScanId(), $run, $rows);
});
```) <kode-simpan-finding>

Penyimpanan akhir dilakukan oleh `SqlResultRepository::saveFindings` menggunakan _upsert_
pada kunci (`fingerprint`, `scan_id`, `run_number`), seperti ditunjukkan pada
@kode-upsert. Kolom `status` sengaja tidak diperbarui, sehingga temuan baru mendapat status
bawaan _open_, sedangkan temuan yang terlihat lagi tetap mempertahankan status yang sudah
ditetapkan analis, misalnya _false positive_.

#kode-sumber(caption: [_Upsert_ temuan berdasarkan _fingerprint_], ```php
// status is left out: a new finding takes the
// column's default (open), a known one keeps what it has.
foreach (array_chunk(array_values($rows), 50) as $chunk) {
    DB::table('results')->upsert($chunk,
        ['fingerprint', 'scan_id', 'run_number'],
        ['endpoint_id', 'severity',
         'response_data', 'scanned_at']);
}
```) <kode-upsert>

Sebelum disimpan, detail temuan melewati dua tahap pengamanan. Kelas `FindingDetails`
membatasi ukuran data: bukti 2 KB, deskripsi dan rekomendasi 4 KB, paling banyak 10 _proof_,
isi permintaan 4 KB, dan isi respons 8 KB. Kelas `HttpMessageRedactor` mengganti nilai
sensitif dengan penanda `••••`, meliputi kredensial domain, nilai _header_ `Authorization`,
`Cookie`, dan `Set-Cookie`, serta isian formulir atau JSON yang namanya mengandung `pass`,
`pwd`, `secret`, `token`, atau `api_key`. Dengan demikian, bukti HTTP tetap dapat ditelaah
tanpa menyimpan kredensial akun uji.

_Endpoint callback_ `endpoints` menyimpan _endpoint_ hasil _crawling_ sekaligus mencatat
hasil bersih (tidak rentan) untuk _endpoint_ tersebut. _Endpoint callback_ `status`
memperbarui status, progres, dan ringkasan pemindaian. Sebagai pengaman, perintah terjadwal
`scans:watchdog` dijalankan setiap menit untuk menandai pemindaian yang tidak lagi
mengirimkan kabar.

=== Implementasi Detail Kerentanan

Daftar kerentanan ditampilkan pada tab _Vulnerabilities_ di halaman pemindaian. Data diambil
oleh `GetScanFindingsService` melalui `SqlResultRepository::getFindingsByScanId`, yang
melewati hasil bersih dan hanya menyertakan kolom detail yang benar-benar dimiliki temuan,
yaitu _rule_, _confidence_, URL, parameter, lokasi, status HTTP, bukti, deskripsi,
rekomendasi, dan _proof_.

Komponen `Vulnerabilities.tsx` menampilkan tabel temuan dengan pencarian serta filter
_severity_, status, dan kategori. Temuan diurutkan dari _critical_ ke _info_, lalu dari waktu
deteksi paling awal. Temuan yang sedang dibuka disimpan berdasarkan identitasnya sehingga
panel tetap terbuka walaupun data diperbarui selama pemindaian berjalan.

Detail temuan dibuka pada komponen `VulnerabilityPeek.tsx` berupa panel samping (_side
peek_) berbasis komponen `Drawer`. Panel ini memiliki tab _Advisory_ yang berisi deskripsi,
bukti, dan rekomendasi perbaikan, serta tab _Proofs_ yang menampilkan permintaan dan respons
HTTP mentah melalui komponen `HttpMessage.tsx`. Seluruh nilai dirender sebagai teks, bukan
HTML, sehingga _payload_ XSS di dalam bukti tidak tereksekusi di peramban analis. Nilai yang
diredaksi ditandai secara jelas.

=== Implementasi Pembuatan Laporan Berdasarkan Templat

Laporan dibuat melalui _endpoint_ `POST /api/projects/{projectId}/reports` yang memerlukan
_permission_ `reports.create`. `ReportApiController` memeriksa keanggotaan proyek, memvalidasi
`scan_id`, `run_number`, dan `reporttemplate_id`, lalu memanggil `GenerateReportService`.
Alur layanan tersebut ditunjukkan pada @kode-laporan.

#kode-sumber(caption: [Pembuatan laporan pada GenerateReportService], ```php
$template = $this->templates
    ->find($request->reporttemplate_id);
$data = $this->snapshot->execute(
    new BuildReportSnapshotRequest(
        $request->scan_id, $request->run_number));
$context = $this->prepareContext($data);
if ($template->isAi()) {
    [$data, $context, $aiModel] = $this->writeWithAi(
        $template->getKind(), $request, $data);
}
$mustache = new Mustache_Engine(
    ['escape' => fn ($value) => $value]);
$html = $mustache->render(
    $template->getTemplateContent(), $context);
if (strlen($html) > self::MAX_HTML_BYTES) {
    UserException::throw(
        'Report content is too large ...', 422, 422);
}
$pdf = Pdf::loadHTML($html)->setPaper('a4')
    ->setOption('isFontSubsettingEnabled', true);
```) <kode-laporan>

`BuildReportSnapshotService` mengumpulkan data proyek, domain, pemindaian, dan temuan dari
satu putaran tertentu. Setiap nilai yang berasal dari _scanner_ di-_escape_ dengan
`htmlspecialchars` pada tahap ini, sehingga _escaping_ bawaan Mustache dimatikan agar nilai
tidak di-_escape_ dua kali. Temuan dikelompokkan berdasarkan _rule_ dan nama oleh kelas
`FindingGroups`, lalu diurutkan berdasarkan peringkat _severity_ (_critical_ = 0 sampai
_info_ = 4). HTML hasil render dibatasi 5 MB, lalu diubah menjadi PDF A4 oleh Dompdf.
_Snapshot_ data disimpan di kolom `reports.output_content`, dan berkas PDF disimpan di
`storage/app/reports/{id}.pdf`.

Templat bawaan "OWASP Testing Guide" memakai penanda seperti `{{project.name}}`,
`{{summary.critical}}`, dan bagian berulang `{{#findings}}...{{/findings}}`. Pengguna
memilih templat, membuat, mengunduh, dan menghapus laporan pada tab _Reports_ di halaman
pemindaian.

=== Implementasi Header dan Tab Berbasis URL

Sebelumnya, perpindahan tab pada halaman pemindaian hanya mengubah keadaan komponen,
sehingga tombol kembali pada peramban tidak mengembalikan pengguna ke tab sebelumnya dan
tautan ke tab tertentu tidak dapat dibagikan. Penulis mengubah setiap tab menjadi segmen URL
tersendiri, seperti ditunjukkan pada @kode-tab. Tab _Dashboard_ memakai URL dasar pemindaian,
tab lain menambahkan nama tab, dan putaran sebelumnya dibuka dengan parameter `?run=N`.

#kode-sumber(caption: [Pembentukan URL tab pemindaian], ```tsx
export const scanTabUrl = (
  projectId: number | string, scanId: number | string,
  label: string, run?: number,
) =>
  `/projects/${projectId}/scans/${scanId}${
    label === 'Dashboard' ? '' : `/${label.toLowerCase()}`
  }${run === undefined ? '' : `?run=${run}`}`

// Tabs are separate URLs so the browser Back button
// returns to the previous tab.
const openTab = (label: string) =>
  router.visit(
    scanTabUrl(project.id, scan.id, label, earlierRun), {
    only: ['tab'], preserveState: true, preserveScroll: true,
  })
```) <kode-tab>

Opsi `only: ['tab']` membuat Inertia hanya memuat ulang data tab, sedangkan
`preserveState` dan `preserveScroll` mempertahankan keadaan halaman. Pola yang sama
diterapkan pada halaman proyek (`/projects/{id}/{tab}`) dan langkah _wizard_ pembuatan
pemindaian (`/create/{step}`). Rute Laravel membatasi nilai tab yang diizinkan dengan
`whereIn`. Tata letak setiap halaman disatukan menjadi _Shell_, `PageHeader`, dan `Tabs`
sesuai `DESIGN.md`, dengan sekitar 30 komponen antarmuka bersama di
`resources/js/Components/ui`.

=== Laporan Berbasis AI

Laporan berbasis AI (WEB-017 dan WEB-018) masih dalam tahap pengembangan. Rancangannya
menyediakan dua templat laporan berbasis AI, yaitu laporan untuk pengembang dan laporan
eksekutif. Jika templat yang dipilih berjenis AI, `GenerateReportService` memanggil
penulis laporan AI melalui `AiReportWriterInterface`. Masukan untuk AI disusun oleh
`AiReportInputBuilder` tanpa menyertakan bukti, _payload_, isi permintaan dan respons, serta
nilai _header_ dan _cookie_, dengan paling banyak 20 URL per jenis temuan. Jawaban AI
divalidasi terhadap skema JSON sebelum dirender menjadi laporan, dan model yang digunakan
dicatat pada kolom `reports.ai_model`.

Implementasi awal tersebut sudah tersedia di repositori, tetapi fitur laporan AI belum dapat
digunakan di lingkungan produksi. Penyelesaiannya dijadwalkan pada _sprint_ 4 sebagai
pekerjaan lanjutan setelah periode kerja praktik.

== Implementasi Antarmuka

Antarmuka diimplementasikan sebagai halaman Inertia berbasis React dengan Tailwind CSS dan
mengikuti _design system_ ADVISE. Setiap halaman tersusun atas navigasi utama di bagian atas,
judul halaman beserta tombol aksi, dan tab yang masing-masing memiliki URL sendiri. Menu dan
tombol aksi yang tampil menyesuaikan _permission_ pengguna.

Pengguna terlebih dahulu masuk melalui halaman _login_ (@gambar-login). Halaman ini juga
menjadi tujuan setelah pengguna menekan menu _Sign out_. Setelah masuk, pengguna membuka
proyek lalu memilih domain target.

#gambar("../assets/figures/ss-login.png", width: 100%,
  caption: [Halaman _Login_ ADVISE DAST]) <gambar-login>

Pada halaman domain, tab _Settings_ memuat kartu "_Crawling options & scope rules_" untuk
mengatur _allowed paths_, _excluded paths_, dan opsi _limit to sub-directories_
(@gambar-pengaturan-scope). Tab _Endpoints_ menampilkan _endpoint_ hasil _crawling_ yang
dikelompokkan berdasarkan awalan _path_ (@gambar-endpoint). Tombol pada kolom _Params_ membuka
modal untuk memilih parameter yang diuji pada pemindaian berikutnya (@gambar-parameter).

#gambar("../assets/figures/ss-scope-domain.png", width: 100%,
  caption: [Halaman Pengaturan _Scope_ Domain]) <gambar-pengaturan-scope>

#gambar("../assets/figures/ss-endpoint-domain.png", width: 100%,
  caption: [Halaman Daftar _Endpoint_ Domain]) <gambar-endpoint>

#gambar("../assets/figures/ss-parameter-endpoint.png", width: 100%,
  caption: [Modal Pemilihan Parameter _Endpoint_]) <gambar-parameter>

Hasil pemindaian ditelaah pada tab _Vulnerabilities_ di halaman _scan_
(@gambar-kerentanan). Temuan diurutkan dari _severity_ tertinggi dan dapat difilter
berdasarkan _severity_, status, dan kategori. Mengklik sebuah baris membuka panel samping
dengan tab _Advisory_ yang berisi ringkasan, CWE, kategori OWASP, deskripsi, dan rekomendasi
perbaikan (@gambar-advisory), serta tab _Proofs_ yang menampilkan permintaan dan respons HTTP
dengan nilai sensitif yang sudah diredaksi (@gambar-proofs).

#gambar("../assets/figures/ss-daftar-kerentanan.png", width: 100%,
  caption: [Halaman Daftar Kerentanan]) <gambar-kerentanan>

#gambar("../assets/figures/ss-peek-advisory.png", width: 100%,
  caption: [Panel Detail Kerentanan Tab _Advisory_]) <gambar-advisory>

#gambar("../assets/figures/ss-peek-proofs.png", width: 100%,
  caption: [Panel Detail Kerentanan Tab _Proofs_]) <gambar-proofs>

Laporan dikelola pada tab _Reports_ (@gambar-laporan). Tombol _Generate report_ membuka modal
pemilihan templat yang menampilkan dua templat AI, yaitu _Developer report (AI)_ dan
_Executive summary (AI)_, bersama templat bawaan _OWASP Testing Guide_
(@gambar-pilih-templat). Kedua templat AI sudah tampil pada daftar, tetapi masih dalam tahap
pengembangan dan belum dapat digunakan di lingkungan produksi.

#gambar("../assets/figures/ss-laporan.png", width: 100%,
  caption: [Halaman Pembuatan Laporan]) <gambar-laporan>

#gambar("../assets/figures/ss-pilih-templat-ai.png", width: 100%,
  caption: [Pemilihan Templat Laporan]) <gambar-pilih-templat>

== Hasil Implementasi

Hasil implementasi adalah fitur ADVISE DAST yang memenuhi kebutuhan F02, F05, F07, F08, dan
F10 pada @tabel-kebutuhan. Data pemindaian, mulai dari _scope_, _endpoint_, temuan, hingga
laporan, tersimpan dalam satu basis data dan dapat ditelusuri kembali ke putaran pemindaian
asalnya. Laporan yang dihasilkan dapat diunduh dalam format PDF. @gambar-hasil-pdf
menunjukkan halaman ringkasan laporan templat OWASP Testing Guide yang memuat informasi
dokumen, ringkasan eksekutif berupa jumlah temuan per tingkat _severity_, serta cakupan dan
metode pengujian.

#gambar("../assets/figures/ss-laporan-pdf.png", width: 75%,
  caption: [Hasil Laporan PDF Templat OWASP Testing Guide]) <gambar-hasil-pdf>

Rangkuman tiket penulis per _sprint_ ditunjukkan pada @tabel-tiket-sprint.

#figure(
  caption: [Tiket Penulis per _Sprint_],
  table(
    columns: (2.6cm, 1fr, 2cm),
    align: (left, left, center),
    table.header([*Sprint*], [*Tiket*], [*Status*]),
    [Persiapan\ Jul–Agu], [_Onboarding_, analisis, dan desain sistem], [Selesai],
    [Sprint 1\ 7–28 Sep], [WEB-002 _Logout_; WEB-006 Menentukan _scope scan_], [_Done_],
    [Sprint 2\ 29 Sep–26 Okt], [WEB-015 Menyimpan hasil _scanner_; WEB-019 _Generate report by template_], [_Done_\*],
    [Sprint 3\ 27 Okt–9 Nov], [WEB-016 Melihat detail _vulnerability_], [_Done_],
    [Sprint 4\ setelah KP], [WEB-017 Mengirim hasil _scan_ ke AI; WEB-018 Menampilkan laporan AI], [_Backlog_],
  ),
) <tabel-tiket-sprint>

_Sprint_ 4 dijadwalkan pada 24–30 November 2026, setelah periode kerja praktik berakhir pada
#data.periode.selesai, sehingga tiketnya ditulis sebagai rencana lanjutan.

\* _Issue_ WEB-015 sudah ditutup di repositori, tetapi kartunya di papan proyek masih
berstatus _In Progress_. Selain tiket tersebut, penulis mengerjakan perbaikan konfigurasi
_scan_, _header_ dan tata letak dengan tab berbasis URL, serta _side peek_ kerentanan dan
_design system_ melalui _pull request_ \#64, \#65, dan \#68.
