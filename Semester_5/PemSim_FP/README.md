# PemSim Tugas Project: Simulasi Lini Perakitan Gizmo

Tugas kelompok mata kuliah Pemodelan dan Simulasi. Studi kasus *An Assembly-Line Simulation* dari buku Banks dkk., *Discrete-Event System Simulation* Ed. 5, Bab 13.5 (hlm. 519–526). Model dibuat dengan JaamSim 2026-08.

Laporan sementara: `Laporan_Sementara_Simulasi_AssemblyLine_Gizmo.pdf` / `.docx`. Laporan akhir dikumpulkan 28 November 2026.

## Isi folder

| File / folder | Isi |
|---|---|
| `1_ModelUtama_Animasi.cfg` | Model utama untuk demo/animasi (1 replikasi) |
| `2_ModelUtama_Baseline_10rep.cfg` | Desain awal, 10 replikasi |
| `3_ModelUtama_64Skenario_10rep.cfg` | 64 konfigurasi × 10 replikasi |
| `4_ModelAlternatif_TTFProses_Baseline_10rep.cfg` | Uji sensitivitas: TTF mesin St 4–5 = waktu proses |
| `5_ModelAlternatif_TTFProses_64Skenario_10rep.cfg` | Uji sensitivitas, 64 konfigurasi |
| `*.dat` | Hasil run JaamSim (nama sama dengan file `.cfg`-nya) |
| `Jalankan_JaamSim.bat` | Membuka JaamSim dengan Java 25 dari ekstensi Java VS Code |
| `Jalankan_Semua_Eksperimen.bat` | Menjalankan file 2–5 secara batch (sekitar 10 menit) |
| `olah_data/olah_hasil.py` | Mengolah `.dat` jadi tabel ringkas dan grafik |
| `gambar/` | Gambar 1–4 untuk laporan |
| `arsip_percobaan_awal/` | Percobaan pertama sebelum penamaan file dirapikan (boleh diabaikan) |

## Cara menjalankan

1. JaamSim 2026-08 butuh Java 17 atau lebih baru. Java default di laptop ini Java 8, jadi selalu buka JaamSim lewat `Jalankan_JaamSim.bat`. Di laptop lain, cukup pasang Java 17+ lalu buka `JaamSim2026-08.exe` biasa.
2. File `.bat` mencari `JaamSim2026-08.exe` di folder ini dulu, lalu di `D:\Download`.
3. Untuk demo: buka `1_ModelUtama_Animasi.cfg` lewat File → Open, matikan tombol *Real Time* supaya cepat, lalu tekan Play.
4. Untuk mengulang semua eksperimen: dobel-klik `Jalankan_Semua_Eksperimen.bat`. Hasilnya tersimpan di file `.dat` dengan nama yang sama seperti `.cfg`.
5. Untuk mengolah hasil: buka terminal di folder `olah_data`, lalu jalankan `python olah_hasil.py` (butuh `pip install matplotlib`).

## Membaca file .dat

File `.dat` bisa dibuka di Excel (pemisah = Tab).

- Kolom `ScenarioIndex(1..5)` = kapasitas rak 2..6 (1 = baseline, 2 = baseline + 1).
- Kolom `ScenarioIndex(6)` = jumlah operator stasiun 4 dan 5.
- Kolom `[Finished].NumberAdded/15` = throughput per shift (120 jam = 15 shift).
- Baris tanpa nomor replikasi = rata-rata skenario; kolom di sebelahnya = setengah lebar 95% CI.
- Kolom lain = % waktu Breakdown (down), Stopped (blocked), Idle (starved), Working, dan Maintenance (istirahat) per stasiun.

## Kalau mau berbagi model

Cukup kirim file `.cfg` (satu file sudah berisi seluruh model) ditambah README ini. Jangan kirim file `.bat` karena hanya jalan di laptop ini.
