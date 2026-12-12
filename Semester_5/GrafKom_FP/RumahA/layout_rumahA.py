"""
Data denah Rumah A (Victoria Dream Home) — DATA DUMMY.

Data asli dari mitra : LT 105 m2, LB +-80 m2, KT 2+1 (kaca), KM 1, gudang 1,
                       SHM, listrik 2200 W, air PAM.
Sisanya diasumsikan berdasarkan foto dan standar rumah deret (lihat README).

Koordinat (meter), sesuai konvensi tim:
  - 1 unit = 1 meter
  - origin (0,0,0) = pojok DEPAN-KIRI kavling, setinggi tanah
  - X ke kanan (dilihat dari jalan), Y ke belakang (menjauhi jalan), Z ke atas
  - fasad menghadap -Y di Blender  ==  +Z di glTF/Three.js
"""

KAVLING = dict(lebar=7.0, panjang=15.0)          # 7 x 15 = 105 m2
GARIS_SEMPADAN = 3.5                              # bangunan mulai di y = 3.5
BANGUNAN = dict(x0=0.0, x1=7.0, y0=3.5, y1=15.0)  # 7 x 11.5 = 80.5 m2

PEIL_LANTAI = 0.15     # lantai dalam +15 cm dari halaman
TINGGI_PLAFON = 3.0    # dari lantai jadi
TINGGI_DINDING = 3.40  # dari tanah sampai ring balok (dudukan atap)
TEBAL_DINDING = 0.15
KEMIRINGAN_ATAP = 25   # derajat, genteng beton
TINGGI_PARAPET = 4.40  # dinding fasad depan

# Ruang: (kode, nama tampilan, x0, x1, y0, y1, jenis)
# jenis: 'dalam' = beratap, 'terbuka' = tanpa atap (taman dalam / area jemur)
RUANG = [
    ("KamarTidur2",     "Kamar Tidur 2",          0.0, 3.0,  3.5,  6.8, "dalam"),
    ("KamarKaca",       "Kamar Tidur 3 (Kaca)",   0.0, 3.0,  6.8,  9.3, "dalam"),
    ("TamanDalam",      "Taman Dalam",            0.0, 3.0,  9.3, 11.3, "terbuka"),
    ("KamarUtama",      "Kamar Tidur Utama",      0.0, 3.0, 11.3, 15.0, "dalam"),
    ("RuangTamu",       "Ruang Tamu",             3.0, 7.0,  3.5,  7.0, "dalam"),
    ("RuangKeluarga",   "Ruang Keluarga",         3.0, 7.0,  7.0, 10.5, "dalam"),
    ("RuangMakanDapur", "Ruang Makan & Dapur",    3.0, 7.0, 10.5, 13.0, "dalam"),
    ("KamarMandi",      "Kamar Mandi",            3.0, 4.6, 13.0, 15.0, "dalam"),
    ("AreaCuci",        "Area Cuci & Jemur",      4.6, 5.8, 13.0, 15.0, "terbuka"),
    ("Gudang",          "Gudang",                 5.8, 7.0, 13.0, 15.0, "dalam"),
]

# Area luar bangunan (di depan garis sempadan)
LUAR = [
    ("Carport",     "Carport",     0.0, 3.0, 0.0, 3.5),
    ("Teras",       "Teras",       3.0, 7.0, 2.3, 3.5),
    ("TamanDepan",  "Taman Depan", 3.0, 7.0, 0.0, 2.3),
]

# Bukaan standar
PINTU_UTAMA = dict(lebar=0.90, tinggi=2.10)
PINTU_KAMAR = dict(lebar=0.80, tinggi=2.10)
PINTU_KM = dict(lebar=0.70, tinggi=2.10)
JENDELA = dict(ambang=0.90, kepala=2.25)   # tinggi dari lantai jadi (relatif peil)

# Dinding: (nama, orientasi, posisi_garis, awal, akhir, [bukaan])
#   orientasi 'x' = dinding memanjang sepanjang sumbu X di y = posisi_garis
#   orientasi 'y' = dinding memanjang sepanjang sumbu Y di x = posisi_garis
#   bukaan: (jenis, a, b, ambang, kepala)  -> a..b sepanjang dinding,
#           ambang/kepala relatif lantai jadi (0 = lantai)
#   jenis: pintu_kayu | pintu_geser_kaca | jendela | partisi_kaca | bukaan | ventilasi
T = TEBAL_DINDING
DINDING = [
    # --- dinding luar ---
    ("Depan", "x", 3.5 + T / 2, 0.0, 7.0, [
        ("jendela",          0.70, 2.30, 0.90, 2.25),   # jendela KT2 ke arah carport
        ("pintu_kayu",       3.35, 4.25, 0.00, 2.10),   # pintu utama
        ("pintu_geser_kaca", 4.55, 6.55, 0.00, 2.25),   # pintu geser kaca + teralis
    ]),
    ("Kiri",     "y", T / 2,        3.5, 15.0, []),     # dinding batas tetangga
    ("Kanan",    "y", 7.0 - T / 2,  3.5, 15.0, []),     # dinding batas tetangga
    ("Belakang", "x", 15.0 - T / 2, 0.0, 7.0, []),      # dinding batas belakang
    # --- dinding dalam ---
    ("As3", "y", 3.0, 3.5 + T, 15.0 - T, [
        ("pintu_kayu",       5.90, 6.70, 0.00, 2.10),   # pintu KT2
        ("partisi_kaca",     7.15, 8.25, 0.90, 2.25),   # jendela partisi kamar kaca
        ("pintu_kayu",       8.40, 9.15, 0.00, 2.10),   # pintu kamar kaca
        ("pintu_geser_kaca", 9.55, 11.05, 0.00, 2.25),  # ke taman dalam
        ("pintu_kayu",       11.70, 12.50, 0.00, 2.10), # pintu KT utama
    ]),
    ("KT2_KamarKaca", "x", 6.8, T, 3.0 - T / 2, []),
    ("Tamu_Keluarga", "x", 7.0, 3.0 + T / 2, 7.0 - T, [
        ("bukaan",           3.60, 6.30, 0.00, 2.60),   # bukaan lebar tanpa daun
    ]),
    ("KamarKaca_Taman", "x", 9.3, T, 3.0 - T / 2, [
        ("jendela",          0.80, 2.20, 0.90, 2.25),
    ]),
    ("Taman_KTUtama", "x", 11.3, T, 3.0 - T / 2, [
        ("jendela",          0.60, 2.40, 0.90, 2.25),
    ]),
    ("Dapur_Servis", "x", 13.0, 3.0 + T / 2, 7.0 - T, [
        ("pintu_kayu",       3.40, 4.10, 0.00, 2.10),   # pintu KM
        ("pintu_geser_kaca", 4.75, 5.65, 0.00, 2.10),   # pintu ke area cuci
        ("pintu_kayu",       6.00, 6.70, 0.00, 2.10),   # pintu gudang
    ]),
    ("KM_Cuci", "y", 4.6, 13.0 + T / 2, 15.0 - T, [
        ("ventilasi",        13.60, 14.20, 1.80, 2.25), # jendela boven KM
    ]),
    ("Cuci_Gudang", "y", 5.8, 13.0 + T / 2, 15.0 - T, []),
]


def luas(r):
    return round((r[3] - r[2]) * (r[5] - r[4]), 2)


if __name__ == "__main__":
    tot = 0
    for r in RUANG:
        print(f"{r[1]:24s} {luas(r):6.2f} m2  ({r[6]})")
        tot += luas(r)
    print("Total bangunan (termasuk area terbuka):", round(tot, 2))
