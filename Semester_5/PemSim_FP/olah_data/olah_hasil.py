"""Mengolah file .dat hasil JaamSim (tugas Simulasi Lini Perakitan Gizmo).

Cara pakai (dari folder olah_data):  python olah_hasil.py
Butuh: Python 3 + matplotlib  (pip install matplotlib)
Membaca file .dat di folder induk, mencetak tabel ringkas, dan menyimpan grafik ke folder ini.
"""
import math, os, statistics as st

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)
T95_9 = 2.2622            # nilai t(0,975; 9) untuk 10 replikasi
BASE = [2, 2, 2, 1, 2]    # kapasitas rak 2..6 pada desain awal
TARGET = 390


def angka(x):
    try:
        return float(x)
    except ValueError:
        return float("nan")


def baca_dat(nama):
    """Mengembalikan (nama kolom, data per replikasi, baris rata-rata per skenario)."""
    baris = [l.rstrip("\r\n").split("\t") for l in open(os.path.join(ROOT, nama), encoding="utf-8", errors="replace")]
    header = baris[0]
    kolom = [i for i, h in enumerate(header) if i >= 2 and h]
    nama_kolom = [header[i] for i in kolom]
    rep, rata = [], []
    for r in baris[1:]:
        if len(r) < 3 or not r[0].strip():
            continue
        if r[1].strip():
            rep.append((int(r[0]), int(r[1]), [angka(r[i]) for i in kolom]))
        else:
            rata.append((int(r[0]), [angka(r[i]) for i in kolom], [angka(r[i + 1]) for i in kolom]))
    return nama_kolom, rep, rata


def tabel_skenario(nama):
    _, rep, _ = baca_dat(nama)
    per = {}
    for s, r, v in rep:
        per.setdefault(s, {})[r] = v
    base_tp = {r: per[1][r][6] for r in per[1]}           # skenario 1 = desain awal
    hasil = []
    for s in sorted(per):
        idx = [int(x) for x in per[s][1][:6]]
        kap = [BASE[i] + idx[i] - 1 for i in range(5)]
        tp = [per[s][r][6] for r in sorted(per[s])]
        m = st.mean(tp)
        hw = T95_9 * st.stdev(tp) / math.sqrt(len(tp))
        d = [per[s][r][6] - base_tp[r] for r in sorted(per[s])]   # selisih berpasangan (CRN)
        dm = st.mean(d)
        dhw = T95_9 * (st.stdev(d) if len(set(d)) > 1 else 0) / math.sqrt(len(d))
        hasil.append(dict(skenario=s, kap=kap, operator=idx[5], total=sum(kap), mean=m, lo=m - hw, hi=m + hw,
                          dmean=dm, dlo=dm - dhw, dhi=dm + dhw))
    return hasil


def cetak(hasil, judul):
    print(f"\n=== {judul} ===")
    print(f"Desain awal: {hasil[0]['mean']:.1f} ({hasil[0]['lo']:.1f} - {hasil[0]['hi']:.1f}) gizmo/shift")
    print("10 konfigurasi terbaik:")
    for x in sorted(hasil, key=lambda x: -x["mean"])[:10]:
        print(f"  rak {x['kap']}  operator {x['operator']}  total {x['total']:2d}  "
              f"{x['mean']:.1f} ({x['lo']:.1f}-{x['hi']:.1f})  naik {x['dmean']:.1f} ({x['dlo']:.1f}-{x['dhi']:.1f})")
    lolos = sorted([x for x in hasil if x["lo"] >= TARGET], key=lambda x: (x["total"], x["operator"], -x["mean"]))
    print(f"Konfigurasi dengan batas bawah CI >= {TARGET}: {len(lolos)}")
    if lolos:
        x = lolos[0]
        print(f"  Paling hemat: rak {x['kap']}, operator {x['operator']}, {x['mean']:.1f} ({x['lo']:.1f}-{x['hi']:.1f})")


def grafik(hasil, file_png):
    import matplotlib
    matplotlib.use("Agg")
    import matplotlib.pyplot as plt
    t = sorted(hasil, key=lambda x: x["mean"])
    fig, ax = plt.subplots(figsize=(8, 3), dpi=150)
    for op, warna in ((1, "#2a78d6"), (2, "#eb6834")):
        xs = [i for i, x in enumerate(t) if x["operator"] == op]
        ax.errorbar(xs, [t[i]["mean"] for i in xs], yerr=[t[i]["mean"] - t[i]["lo"] for i in xs],
                    fmt="o", ms=3, color=warna, label=f"{op} operator di St 4&5")
    ax.axhline(TARGET, color="black", ls="--", lw=1)
    ax.set_xticks([])
    ax.set_xlabel("64 konfigurasi (urut dari terendah)")
    ax.set_ylabel("gizmo / shift")
    ax.legend(frameon=False, loc="lower right")
    plt.tight_layout()
    plt.savefig(os.path.join(HERE, file_png))
    plt.close()


if __name__ == "__main__":
    for dat, judul, png in (("3_ModelUtama_64Skenario_10rep.dat", "Model utama", "grafik_64skenario_utama.png"),
                            ("5_ModelAlternatif_TTFProses_64Skenario_10rep.dat", "Model alternatif", "grafik_64skenario_alternatif.png")):
        if os.path.exists(os.path.join(ROOT, dat)):
            h = tabel_skenario(dat)
            cetak(h, judul)
            grafik(h, png)
    print("\nGrafik disimpan di folder olah_data.")
