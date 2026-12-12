"""Gambar denah 2D Rumah A dari layout_rumahA.py -> denah_rumahA.png"""
import sys
import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
from matplotlib.patches import Rectangle, Arc
sys.path.insert(0, sys.argv[1] if len(sys.argv) > 1 else ".")
import layout_rumahA as L

out = sys.argv[2] if len(sys.argv) > 2 else "denah_rumahA.png"
T = L.TEBAL_DINDING

fig, ax = plt.subplots(figsize=(8, 15.5), dpi=150)
# Denah digambar dengan jalan di BAWAH (y kecil di bawah)
FILL = {"dalam": "#f6f1e7", "terbuka": "#dcebd2"}
LUARFILL = {"Carport": "#e3e3e3", "Teras": "#efe6d6", "TamanDepan": "#d4e8c7"}

ax.add_patch(Rectangle((0, 0), 7, 15, fill=False, ls="--", lw=1, ec="#999"))
for kode, nama, x0, x1, y0, y1 in L.LUAR:
    ax.add_patch(Rectangle((x0, y0), x1 - x0, y1 - y0, fc=LUARFILL[kode], ec="none"))
    ax.text((x0 + x1) / 2, (y0 + y1) / 2, f"{nama}\n{(x1-x0)*(y1-y0):.1f} m²",
            ha="center", va="center", fontsize=8, color="#555")
for r in L.RUANG:
    kode, nama, x0, x1, y0, y1, jenis = r
    ax.add_patch(Rectangle((x0, y0), x1 - x0, y1 - y0, fc=FILL[jenis], ec="none"))
    kecil = (x1 - x0) < 1.8
    label = nama.replace(" & ", " &\n").replace("Kamar Mandi", "Kamar\nMandi") if kecil else nama
    ax.text((x0 + x1) / 2, (y0 + y1) / 2,
            f"{label}\n{x1-x0:.1f} × {y1-y0:.1f} m\n{L.luas(r):.1f} m²",
            ha="center", va="center", fontsize=6.3 if kecil else 8.5, weight="bold", color="#333")


def seg_bukaan(a0, a1, bukaan):
    """potong dinding [a0,a1] menjadi bagian solid (di luar bukaan)"""
    pts = [a0]
    for b in sorted(bukaan, key=lambda b: b[1]):
        if b[0] in ("jendela", "partisi_kaca", "ventilasi"):
            continue  # jendela digambar sebagai garis tipis, dinding tetap
        pts += [b[1], b[2]]
    pts.append(a1)
    return [(pts[i], pts[i + 1]) for i in range(0, len(pts), 2)]


for nama, ori, pos, a0, a1, bukaan in L.DINDING:
    for s0, s1 in seg_bukaan(a0, a1, bukaan):
        if ori == "x":
            ax.add_patch(Rectangle((s0, pos - T / 2), s1 - s0, T, fc="#333", ec="none"))
        else:
            ax.add_patch(Rectangle((pos - T / 2, s0), T, s1 - s0, fc="#333", ec="none"))
    for jenis, b0, b1, amb, kep in bukaan:
        w = b1 - b0
        if jenis in ("jendela", "partisi_kaca", "ventilasi"):
            col = "#4a90c2"
            if ori == "x":
                ax.add_patch(Rectangle((b0, pos - T / 2), w, T, fc="white", ec="#333", lw=.6))
                ax.plot([b0, b1], [pos, pos], color=col, lw=1.6)
            else:
                ax.add_patch(Rectangle((pos - T / 2, b0), T, w, fc="white", ec="#333", lw=.6))
                ax.plot([pos, pos], [b0, b1], color=col, lw=1.6)
        elif jenis == "pintu_kayu":
            if ori == "x":
                ax.add_patch(Arc((b0, pos), 2 * w, 2 * w, theta1=0, theta2=90, lw=.7, color="#a0522d"))
                ax.plot([b0, b0], [pos, pos + w], color="#a0522d", lw=1.2)
            else:
                # pintu pada dinding arah Y membuka ke dalam kamar (sisi -X)
                ax.add_patch(Arc((pos, b0), 2 * w, 2 * w, theta1=90, theta2=180, lw=.7, color="#a0522d"))
                ax.plot([pos, pos - w], [b0, b0], color="#a0522d", lw=1.2)
        elif jenis == "pintu_geser_kaca":
            if ori == "x":
                ax.plot([b0, b0 + w * .55], [pos - .03, pos - .03], color="#4a90c2", lw=1.6)
                ax.plot([b0 + w * .45, b1], [pos + .03, pos + .03], color="#4a90c2", lw=1.6)
            else:
                ax.plot([pos - .03, pos - .03], [b0, b0 + w * .55], color="#4a90c2", lw=1.6)
                ax.plot([pos + .03, pos + .03], [b0 + w * .45, b1], color="#4a90c2", lw=1.6)

# dimensi utama
ax.annotate("", (0, -0.6), (7, -0.6), arrowprops=dict(arrowstyle="<->", lw=.8))
ax.text(3.5, -0.85, "7.00 m", ha="center", fontsize=8)
ax.annotate("", (-0.6, 0), (-0.6, 15), arrowprops=dict(arrowstyle="<->", lw=.8))
ax.text(-0.85, 7.5, "15.00 m", rotation=90, va="center", fontsize=8)
ax.annotate("", (7.5, 3.5), (7.5, 15), arrowprops=dict(arrowstyle="<->", lw=.8))
ax.text(7.75, 9.25, "11.50 m (bangunan)", rotation=90, va="center", fontsize=8)
ax.annotate("", (7.5, 0), (7.5, 3.5), arrowprops=dict(arrowstyle="<->", lw=.8))
ax.text(7.75, 1.75, "3.50 m", rotation=90, va="center", fontsize=8)
ax.add_patch(Rectangle((-1, -2.2), 9, 1.0, fc="#bbb", ec="none"))
ax.text(3.5, -1.7, "JALAN PERUMAHAN", ha="center", va="center", fontsize=9, color="white", weight="bold")
ax.set_xlim(-1.3, 8.3)
ax.set_ylim(-2.4, 16.6)
ax.set_aspect("equal")
ax.axis("off")
ax.set_title("Denah Rumah A — DATA DUMMY (ilustrasi)\nLT 105 m² (7×15) · LB ±80 m² · KT 2+1 kaca · KM 1 · Gudang 1",
             fontsize=10.5, loc="left")
ax.text(-1.2, 16.25, "Skala 1 unit = 1 m · Origin (0,0) = pojok depan-kiri kavling", fontsize=7, color="#777")
plt.savefig(out, bbox_inches="tight", facecolor="white")
print("saved", out)
