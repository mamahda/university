# Rumah A — Model 3D (Victoria Dream Home)

Model 3D Rumah A, dibuat dengan script Blender (bpy) sehingga bisa dibangun ulang
kapan saja setelah data denah diubah.

> **Status data:** ukuran ruang, letak bukaan, dan material adalah **DATA DUMMY**
> yang disusun dari foto dan standar rumah deret. Ganti dengan data asli dari mitra
> (denah/ukur ulang) di `layout_rumahA.py`, lalu jalankan ulang build.

## Isi folder

| File | Fungsi |
|---|---|
| `rumahA_v01.glb` | Model siap pakai untuk Three.js (`GLTFLoader`) |
| `lingkungan.glb` | **Lingkungan perumahan** (jalan, tetangga, taman, PJU, pohon) — file terpisah, bisa dipakai Rumah B/C |
| `lingkungan_perumahan.py` | Generator lingkungan perumahan (dipanggil dari `build_rumahA.py`) |
| `tekstur_daun.py` | Tekstur kartu daun RGBA (ketapang kencana, mangga, tabebuya, pucuk merah, bugenvil, kamboja, palem) |
| `rumahA_v01.blend` | File Blender (tekstur sudah di-pack), untuk diedit manual |
| `layout_rumahA.py` | **Sumber data**: kavling, ruang, dinding, pintu, jendela |
| `build_rumahA.py` | Membangun model dari layout → .blend + .glb |
| `tekstur_rumahA.py` | Membuat tekstur prosedural cadangan (warna, normal, roughness, AO) |
| `siapkan_tekstur_scan.py` | Memasang tekstur scan CC0 (ZIP Poly Haven/ambientCG) ke `textures_pbr/<Material>/` |
| `textures_pbr/` | Tekstur hasil scan foto asli yang dipakai model (prioritas di atas prosedural) |
| `glb2json.py` | Mengubah `.glb` jadi glTF JSON untuk halaman artifact |
| `denah_rumahA.py` | Menggambar denah 2D → `denah_rumahA.png` |
| `render_preview.py` | Render pratinjau (Cycles) untuk dokumentasi |
| `viewer/` | Halaman uji Three.js: mode Orbit / Dollhouse / Jalan, paket ruangan, buka atap, matahari, ganti warna & lantai |
| `viewer/lingkungan.js` | Memuat lingkungan, daun bergoyang ditiup angin, PJU & jendela tetangga menyala malam hari |
| `viewer/kehidupan.js` | Warga berjalan, anak bermain, tukang sayur, motor & mobil lewat, kucing, burung, suara sekitar |
| `renders/` | Gambar pratinjau |

## Data Rumah A

Dari mitra: LT 105 m², LB ±80 m², KT 2 + 1 (kaca), KM 1, gudang 1, SHM, listrik 2200 W, air PAM.

Asumsi (dummy):

- Kavling 7 × 15 m, garis sempadan 3,5 m (carport + taman depan), bangunan 7 × 11,5 m.
- 1 lantai, rumah deret: dinding kiri, kanan, belakang = dinding batas (tanpa jendela).
- Taman dalam (inner court) 3 × 2 m sebagai sumber cahaya untuk kamar tengah.
- Tinggi plafon 3,0 m, peil lantai +15 cm, dinding 15 cm, atap pelana genteng 25°.
- Pintu utama 90 cm, pintu kamar 80 cm, pintu KM 70 cm, ambang jendela 90 cm.
- Fasad menghadap utara (untuk simulasi matahari).

| Ruang | Ukuran | Luas |
|---|---|---|
| Ruang Tamu | 4,0 × 3,5 m | 14,0 m² |
| Ruang Keluarga | 4,0 × 3,5 m | 14,0 m² |
| Ruang Makan & Dapur | 4,0 × 2,5 m | 10,0 m² |
| Kamar Tidur Utama | 3,0 × 3,7 m | 11,1 m² |
| Kamar Tidur 2 | 3,0 × 3,3 m | 9,9 m² |
| Kamar Tidur 3 (Kaca) | 3,0 × 2,5 m | 7,5 m² |
| Kamar Mandi | 1,6 × 2,0 m | 3,2 m² |
| Gudang | 1,2 × 2,0 m | 2,4 m² |
| Taman Dalam (terbuka) | 3,0 × 2,0 m | 6,0 m² |
| Area Cuci & Jemur (terbuka) | 1,2 × 2,0 m | 2,4 m² |

## Konvensi tim (wajib sama untuk Rumah B dan C)

- **Skala:** 1 unit = 1 meter.
- **Origin:** pojok depan-kiri kavling, setinggi tanah.
- **Arah:** di Blender fasad menghadap **-Y** (tampak depan = Numpad 1).
  Setelah ekspor glTF (+Y up), fasad menghadap **+Z** dan rumah memanjang ke **-Z**.
- **Lampu tidak diekspor.** Semua pencahayaan diatur di Three.js.

### Penamaan objek

| Awalan | Arti | Dipakai di Three.js untuk |
|---|---|---|
| `GRP_*` | Grup: Struktur, Lantai, Plafon, Atap, Bukaan, Fixture, Furnitur, Luar, Lingkungan, Penanda | `getObjectByName('GRP_Atap').visible = false` (mode dollhouse) |
| `SWAP_Lantai_<Ruang>` | Lantai per ruang, material sendiri | ganti tekstur lantai |
| `SWAP_Dinding_<Ruang>` | Sisi dinding yang menghadap ruang itu, material sendiri | ganti warna cat per ruang |
| `SWAP_Dinding_Luar` | Cat fasad / dinding luar | ganti warna fasad |
| `PLAFON_<Ruang>` | Plafon satu sisi (menghadap bawah) | otomatis tak terlihat dari atas |
| `ATAP_*` | Genteng, kanopi, dinding gevel | disembunyikan saat "buka atap" |
| `PINTU_<Dinding>_<n>` | Daun pintu, **origin di engsel** | animasi buka/tutup: `rotation.y` |
| `FIX_*` | Perabot tetap: kitchen set, sanitair, AC, rak | — |
| `FURN_*` | Furnitur lepas (meja makan, kursi, mesin cuci) | diganti preset gaya |
| `HOTSPOT_<Ruang>` | Titik info ruang; `userData`: `judul`, `luas_m2`, `deskripsi` | label/pop-up ruang |
| `CAM_<Nama>` + `CAM_<Nama>_Target` | Posisi kamera & titik bidik | tombol kamera / fly-to |
| `LUAR_*`, `LINGKUNGAN_*` | Taman, carport, jalan, rumah tetangga | konteks, bisa disembunyikan |

Custom property Blender ikut terekspor sebagai `userData` (glTF *extras*).
Contoh: `SWAP_Lantai_RuangTamu.userData = { ruang: "Ruang Tamu", luas_m2: 14, ... }`.

### Contoh pemakaian di Three.js

```js
const gltf = await new GLTFLoader().loadAsync('rumahA_v01.glb');
scene.add(gltf.scene);

// mode dollhouse
gltf.scene.getObjectByName('GRP_Atap').visible = false;

// ganti warna dinding ruang tamu
gltf.scene.getObjectByName('SWAP_Dinding_RuangTamu').material.color.set('#C3CCB6');

// buka/tutup pintu (origin di engsel)
const pintu = gltf.scene.getObjectByName('PINTU_As3_2');
pintu.rotation.y -= THREE.MathUtils.degToRad(pintu.userData.sudut_buka_deg); // tutup

// kamera ke spot santai
const p = gltf.scene.getObjectByName('CAM_SpotSantai').getWorldPosition(new THREE.Vector3());
const t = gltf.scene.getObjectByName('CAM_SpotSantai_Target').getWorldPosition(new THREE.Vector3());
camera.position.copy(p); controls.target.copy(t);
```

## Mode kamera di viewer

| Mode | Cara kerja |
|---|---|
| **Orbit** | `OrbitControls` + tombol kamera dari penanda `CAM_*` |
| **Dollhouse** | Atap & plafon disembunyikan, lalu `renderer.clippingPlanes` memotong semua benda setinggi ±1,2 m dari lantai ("walls down" ala The Sims). Sisi dalam yang terpotong diwarnai gelap lewat `onBeforeCompile` (`gl_FrontFacing`). |
| **Jalan** | First person setinggi mata 1,6 m. Laptop: WASD/panah + seret mouse, Shift untuk lari. Ponsel: joystick virtual + geser layar. |

Tabrakan di mode Jalan **tidak memakai angka khusus Rumah A**, tapi membaca nama objek,
jadi otomatis bekerja di Rumah B dan C selama penamaannya sama:

- **Lantai yang bisa diinjak:** `SWAP_Lantai_*`, `LUAR_Carport/Teras/Taman*/AreaCuci/BatuPijak`, `LINGKUNGAN_Tanah/Jalan`.
  Tinggi kamera mengikuti lantai (raycast ke bawah), bisa naik undakan sampai ±45 cm.
- **Penghalang:** semua mesh lain (dinding, kusen, kaca, pintu, furnitur), kecuali `PLAFON_*`, atap, dan daun pohon.
  Dicek dengan 12 raycast (tengah + dua bahu × 4 ketinggian) lalu gerakan digeser sejajar dinding (*wall sliding*).
- Pintu tertutup menghalangi, pintu terbuka bisa dilewati. Pintu utama ikut terbuka dengan tombol "Pintu terbuka".

## Paket ruangan (`viewer/paket.js`)

Pilih ruang dalam → pilih paket (**Ruang Kerja**, **Home Theater**, **Gaming Room**, **Kamar Tidur**) → furnitur
dipasang otomatis beserta alasan penempatannya. Paket tidak memakai koordinat tetap, jadi bisa
dipakai di Rumah B/C selama konvensi nama sama.

Cara kerjanya:

1. **Analisis ruang** (`analyze`): batas bersih dicari dengan raycast setinggi 2,8 m ke 4 arah
   (dibatasi kotak `SWAP_Lantai_<Ruang>`). Tiap dinding disampel per 5 cm dan diklasifikasi:
   `solid`, `window` (kena `KACA`/`KUSEN` di 1,5 m), `door` (kosong di 0,5 m), `glassdoor`, `open` (tanpa dinding).
2. **Grid okupansi 5 cm**: zona ayun pintu & jalur masuk = *keepout*, perabot yang sudah ada (`FIX_`/`FURN_`) = *solid*.
3. **Solver**: tiap barang punya kandidat posisi (menempel dinding, atau menghadap barang lain seperti sofa ke TV),
   lalu dinilai dengan aturan:
   - Meja kerja: cahaya dari samping, tidak membelakangi pintu, tidak tepat di depan jendela.
   - TV: dinding tanpa jendela, tidak ada jendela di belakang penonton; ukuran TV (55/43/32") mengikuti jarak pandang.
   - Sofa: jarak pandang ideal ±2,4 m; menempel dinding atau sisakan jalur ≥ 60 cm.
   - Meja gaming: dinding tanpa jendela; rak di belakang kursi (latar video call/streaming).
   - Kamar tidur: kepala kasur di dinding polos; kaki kasur tidak lurus ke pintu; jalur 60 cm di kaki kasur
     dan 55 cm di sisi kasur (kasur queen wajib bisa dinaiki dari dua sisi, kasur single boleh menempel dinding);
     nakas + lampu tidur di kiri/kanan kepala kasur; lemari pakaian di sudut/dekat pintu dengan ruang buka 55 cm;
     meja rias bercermin hanya di dinding polos, idealnya dengan cahaya jendela dari samping.
     Solver mencoba ukuran kasur terbesar (160 → 120 → 90 cm) di **semua** posisi yang sah dan memilih yang
     masih menyisakan tempat untuk lemari, jadi di Kamar Kaca (2,8 × 2,4 m) hasilnya kasur single + lemari.
   - Barang tinggi (lemari, rak) menjaga jarak 15 cm dari jendela karena gorden lebih lebar dari kusennya.
4. **Fallback**: kalau tidak muat, ukuran diturunkan (meja 120 → 100 → 80 cm, sofa 3 → 2 dudukan → loveseat, kasur 160 → 120 → 90 cm, lemari 160 → 80 cm),
   kalau tetap tidak muat dilaporkan "tidak dipasang" beserta alasannya.
5. Lampu per paket (lampu meja, lampu berdiri, lampu tidur, cahaya TV, LED magenta/cyan) dan animasi muncul.
   Furnitur paket ikut jadi penghalang di mode Jalan dan **tidak** ikut terpotong di mode Dollhouse.

Furnitur masih low-poly buatan sendiri (`F.meja`, `F.sofa`, dst.). Untuk mengganti dengan model
Kenney/Quaternius (CC0), ganti isi fungsi builder dengan `GLTFLoader` dan skalakan ke ukuran yang sama.

## Tekstur realistis (revisi setelah masukan dosen)

Masukan dosen: tekstur tidak realistis. Perbaikannya ada di tiga lapis:

1. **Tekstur scan foto asli (CC0).** Material utama sekarang memakai tekstur hasil *photoscan*
   dari Poly Haven / ambientCG, masing-masing lengkap dengan peta warna, normal (OpenGL),
   roughness, dan ambient occlusion. Skala UV mengikuti ukuran fisik asli tiap tekstur.

| Material | Sumber (CC0 1.0) | Ukuran 1 tekstur | Diputar | Catatan |
|---|---|---|---|---|
| `Aspal` | Poly Haven: asphalt_02 (via BabylonJS/Assets) | 3.0 m | – | – |
| `Beton` | Poly Haven: gravel_embedded_concrete | 2.0 m | – | – |
| `Cat_Dinding_Dalam` | Poly Haven: beige_wall_001 | 3.0 m | – | detail netral |
| `Cat_Dinding_Luar` | Poly Haven: beige_wall_001 | 3.0 m | – | detail netral |
| `Genteng` | Poly Haven: grey_roof_01 | 4.0 m | – | – |
| `Kayu_Louver` | Poly Haven: oak_veneer_01 | 1.8 m | ya (90°) | – |
| `Kayu_Pintu` | Poly Haven: dark_wood | 2.0 m | ya (90°) | – |
| `Keramik20_Abu` | Poly Haven: interior_tiles | 1.8 m | – | – |
| `Paving_Carport` | Poly Haven: patterned_paving_02 | 1.8 m | – | – |
| `Plafon` | Poly Haven: beige_wall_001 | 3.0 m | – | detail netral |
| `Rumput` | Poly Haven: leafy_grass | 2.5 m | – | – |

   Dinding memakai `beige_wall_001` sebagai **peta detail netral** (tanpa warna): tekstur plester
   tetap terlihat, tapi warna cat diatur dari material, jadi fitur ganti warna dinding tetap jalan.
   Lantai keramik putih dalam rumah tetap prosedural karena harus sama dengan foto mitra
   (40×40 putih mengilap), tapi kini punya tepi ubin membulat, nat cekung, roughness tidak rata, dan AO.
   Kredit tekstur juga tersimpan di model: `RumahA.userData.kredit_tekstur`.

2. **Material PBR lengkap.** `build_rumahA.py` memasang warna + normal + roughness + AO
   (AO lewat node group `glTF Material Output`), lalu exporter menggabungkan AO+roughness ke satu
   tekstur ORM. Sumber tekstur tiap material tercatat di `material.userData.sumber_tekstur`
   (`scan` / `prosedural` / `warna`).

3. **Pencahayaan realistis di viewer.**
   - Langit HDRI Poly Haven (CC0, lewat paket npm `@pmndrs/assets`): `sky` untuk siang, `sunrise`
     untuk pagi/sore. Piringan matahari di HDRI dipotong (karena sudah diwakili DirectionalLight)
     dan arah HDRI diputar mengikuti slider jam, jadi pantulan cocok dengan bayangan.
   - Di dalam rumah dan di tampilan potongan (buka atap / dollhouse) lingkungan diganti
     `RoomEnvironment` (ruang putih netral) supaya lantai mengilap tidak memantulkan langit biru.
   - Ambient occlusion layar (N8AO, CC0) untuk bayangan halus di sudut dan bawah perabot
     (tombol "Kualitas tinggi (AO)", otomatis aktif di laptop).
   - Tone mapping Khronos PBR Neutral: warna tekstur akurat, putih tetap putih.

Perbandingan sebelum/sesudah: `perbandingan_tekstur_rumahA.jpg`.

### Mengganti / menambah tekstur scan

```bash
# 1 ZIP Poly Haven (1K, JPG: Diffuse, Normal GL, Rough, AO)
python siapkan_tekstur_scan.py dark_wood_1k.zip Kayu_Pintu 2.0 --rotate 90 \
    --sumber "Poly Haven: dark_wood" --url https://polyhaven.com/a/dark_wood
python build_rumahA.py . out          # model dibangun ulang memakai tekstur baru
python glb2json.py out/rumahA_v01.glb viewer/rumahA_v01.gltf.json
```
`<lebar_m>` = ukuran fisik di halaman Poly Haven ("X m wide"). `--rotate 90` memutar arah serat,
`--detail` untuk dinding cat. Nama material yang bisa diisi ada di `MAT_SPEC` dalam `build_rumahA.py`.

## Interior lebih hidup (revisi ke-2: dinding, furnitur, lampu)

**Detail dinding** (dibuat otomatis per ruang dari data denah, di `build_rumahA.py` bagian 9b):
- `DETAIL_Plint`: plint keramik 8 cm di kaki dinding, terpotong di setiap pintu.
- `DETAIL_ListPlafon`: list gypsum bertingkat di pertemuan dinding dan plafon.
- `DETAIL_AmbangJendela`: ambang jendela marmer.
- `FURN_Gorden_*`: gorden kain linen berlipat (dua panel terbuka) + rel, di jendela & pintu geser kamar dan ruang tamu/keluarga.
- `DETAIL_Sakelar`: sakelar dan stopkontak di samping setiap pintu kamar.

**Furnitur:**
- Kitchen set: plint, pintu kabinet berpanel dengan celah, gagang, backsplash keramik, bak cuci, kran, kompor tanam dengan tungku.
- Meja makan: daun meja kayu oak (scan) bertepi tumpul, apron, kaki membulat; kursi berjok kain linen dengan rangka kayu gelap.
- Paket ruangan memakai tekstur scan yang sama (oak, kayu gelap, linen) dan model sofa beludru
  **GlamVelvetSofa** (© 2021 Wayfair LLC, CC BY 4.0, dari Khronos glTF-Sample-Assets) untuk Home Theater.

**Lampu dalam rumah:**
- Armatur `LAMPU_<Ruang>_*` (downlight emisif) di plafon tiap ruang + lampu gantung di atas meja makan.
- Viewer membuat satu `PointLight` putih hangat (±3000 K) per ruang dari posisi armatur, ditambah cahaya pantul
  (HemisphereLight hangat) sebagai pendekatan cahaya tidak langsung.
- Slider jam sekarang 05.30–21.30: setelah matahari terbenam langit menjadi malam dan lampu otomatis lebih terang.
  Tombol "Lampu dalam" untuk menyalakan/mematikan.

**Perbaikan material dinding:** dinding panjang (mis. dinding batas kavling) dulu satu balok utuh, sehingga
sisi dalamnya ikut material ruang di tengah bentangnya (dinding belakang Kamar Utama sempat berkeramik kamar mandi).
Sekarang `wall_pieces` memotong dinding di setiap batas ruang sehingga tiap ruang mendapat cat dindingnya sendiri.

## Lingkungan perumahan lebih hidup (revisi ke-3, masukan dosen)

Sebelumnya rumah hanya dikelilingi tanah beton, satu jalan, dan dua kotak tetangga polos.
Sekarang Rumah A berada di dalam **perumahan rumah deret "Blok A"** (semua data dummy):

**Statis (Blender, `lingkungan_perumahan.py` → `lingkungan.glb`)**
- Jalan lingkungan aspal 6,5 m, saluran tertutup plat beton + kisi besi di kedua sisi, 2 polisi tidur, tutup manhole.
- Fokus ke **satu jalan**: 13 rumah tetangga di dua sisi jalan, satu blok dikelilingi tembok (tanpa baris rumah di belakang, tanpa pohon di luar perumahan). Tiap rumah diacak dengan seed
  tetap: 1/2 lantai (lantai atas bisa menjorok di atas carport), 7 warna cat, aksen batu alam/kayu/warna gelap,
  kusen hitam/putih/kayu, genteng abu/coklat/merah, teralis, luifel beton, kanopi carport, pagar
  (besi / tembok rendah + besi / kisi kayu) dengan pintu geser terbuka, toren air di atap, unit AC luar.
- Isi kavling: mobil kota atau motor di carport, tong sampah, pot tanaman di teras, pagar hidup pucuk merah,
  bugenvil merambat di pagar, pohon depan (ketapang kencana, mangga, palem, tabebuya).
- **Taman bermain** tepat di seberang rumah: jalur paving melingkar, ayunan, perosotan, jungkat-jungkit,
  bak pasir, bangku, lampu taman, papan "TAMAN BLOK A".
- Gerobak tukang sayur berpayung, gapura "BLOK A" + palang, pos satpam, tembok keliling blok.
- PJU 6,5 m berselang-seling tiap 14 m, tiang listrik beton dengan kabel melengkung (catenary).
- **Pohon dari kartu daun**: tiap tajuk tersusun dari puluhan bidang bertekstur RGBA (alpha clip / `alphaMode: MASK`)
  dengan normal yang diarahkan keluar dari pusat tajuk, sehingga siluet daunnya detail tapi geometrinya ringan.
  Pohon kamboja & semak di kavling Rumah A ikut diganti dengan cara yang sama.
- Material lingkungan memakai tekstur scan versi 512 px (dilihat dari jauh) → file ±4,9 MB.

**Dinamis (viewer)**
- Daun bergoyang ditiup angin (vertex shader, fase dari posisi dunia sehingga tiap pohon bergerak berbeda).
- Malam hari: 6 PJU terdekat jadi `SpotLight` nyata (genangan cahaya di aspal), PJU lain & lampu teras/pilar
  bercahaya, ±40% jendela tetangga menyala hangat (tirai tertutup).
- Warga: bapak jalan sore, ibu berhijab bergandengan dengan anak, pelari, anak-anak berlari di taman,
  tukang sayur & pembeli. Sesekali motor (dengan pengendara berhelm) dan mobil lewat di lajur kiri, melambat
  di polisi tidur, lampu menyala malam. Kucing oranye berjalan & duduk di bak tanaman depan Rumah A.
  Kawanan burung berputar di siang hari. Tombol **"Warga & kendaraan"**.
- **Suara sekitar** (tombol, mati secara default): dibuat langsung dengan WebAudio tanpa file —
  kicau burung + angin di siang hari, jangkrik di malam hari, deru motor yang lewat (volume & arah
  kiri-kanan mengikuti jarak), lebih pelan saat kamera di dalam rumah.
- Mode Dollhouse: tetangga sebelah ikut terpotong 1,35 m dan ditampilkan sebagai massa gelap (poché),
  sehingga Rumah A tetap menonjol.
- Tabrakan & lantai mode Jalan memakai **BVH** (`three-mesh-bvh`, MIT) agar tetap ringan dengan ±42 ribu segitiga
  lingkungan; kotak bayangan matahari melebar otomatis saat kamera di luar rumah.

**Untuk Rumah B/C:** pakai `viewer/lingkungan.gltf.json` apa adanya bila kavling juga 7×15 m di titik (0,0),
atau panggil `LP.bangun(API, lebar, panjang)` dari build script masing-masing (nama objek `LINGKUNGAN_*`
sudah mengikuti konvensi tim; `LINGKUNGAN_TetanggaSamping_*` = dua tetangga persis di sebelah kavling).

## Cara build ulang

```bash
pip install bpy          # modul Blender untuk Python (versi Python harus cocok)
python tekstur_rumahA.py textures      # tekstur prosedural cadangan
python tekstur_daun.py textures        # tekstur kartu daun (pohon & semak)
python build_rumahA.py . out           # -> out/rumahA_v01.glb + out/lingkungan.glb
python glb2json.py out/rumahA_v01.glb viewer/rumahA_v01.gltf.json
python glb2json.py out/lingkungan.glb viewer/lingkungan.gltf.json
python denah_rumahA.py . denah_rumahA.png
```

Atau dengan Blender terpasang:
`blender --background --python build_rumahA.py -- . out`

## Statistik model

- Rumah: ±15.600 segitiga, 102 mesh, 6 daun pintu, GLB ±7,3 MB (tekstur JPEG 512–1024 px + PNG kartu daun).
- Lingkungan: ±42.106 segitiga. 130 mesh (digabung per material). GLB ±4.9 MB (tekstur 512 px).
- Material PBR: tekstur scan CC0, tekstur prosedural (keramik putih, linen, dinding KM, kartu daun), warna polos untuk logam/kaca/plastik.

## Yang masih perlu diganti / ditambah

1. Denah asli dari mitra → ubah angka di `layout_rumahA.py`.
2. Keramik putih lantai masih prosedural; kalau dapat scan keramik putih 40×40 yang cocok, pasang ke `Keramik40_Putih`.
3. Furnitur kotak → model low-poly (catat sumber & lisensi di README proyek).
4. Arah fasad asli untuk simulasi matahari.

## Catatan penggunaan AI

Script generator (rumah & lingkungan perumahan), data dummy, tekstur prosedural & kartu daun, animasi warga/kendaraan, suara prosedural, pemrosesan tekstur scan, dan pengaturan
pencahayaan disusun dengan bantuan **Claude (Anthropic)**. Tekstur scan & HDRI dari Poly Haven/ambientCG (CC0). Pustaka `three-mesh-bvh` (MIT, Garrett Johnson) dan N8AO (CC0). Cantumkan ini di laporan sesuai ketentuan FP.
