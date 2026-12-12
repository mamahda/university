"""
Siapkan tekstur scan CC0 (Poly Haven / ambientCG / sumber lain) untuk Rumah A.

Pemakaian:
    python siapkan_tekstur_scan.py <sumber: folder atau .zip> <KunciMaterial> <lebar_m> \
        [--sumber "Poly Haven: beige_wall_001"] [--url URL] [--detail] [--res 1024]

Contoh:
    python siapkan_tekstur_scan.py beige_wall_001_1k.zip Cat_Dinding_Dalam 3.0 --detail \
        --sumber "Poly Haven: beige_wall_001" --url https://polyhaven.com/a/beige_wall_001

Hasil: textures_pbr/<KunciMaterial>/{albedo,normal,rough,ao}.jpg + info.json
build_rumahA.py otomatis memakai folder ini menggantikan tekstur prosedural.

Nama file dikenali otomatis:
    warna    : *diff*, *Color*, *albedo*, *basecolor*, *col_*
    normal   : *nor_gl*, *NormalGL*, *normal* (format OpenGL; *nor_dx*/*NormalDX* dibalik kanal G)
    roughness: *rough*
    AO       : *_ao*, *AmbientOcclusion*
    ARM      : *arm* (R = AO, G = roughness, B = metal) -> dipecah otomatis
Peta yang tidak ada dibuat dari warna (normal & AO dari luminans).

--detail : untuk dinding cat. Warna dijadikan abu netral di sekitar putih sehingga
           warna cat diatur dari material (fitur ganti warna dinding tetap jalan).
"""
import argparse
import io
import json
import os
import re
import sys
import zipfile

import numpy as np
from PIL import Image
from scipy.ndimage import gaussian_filter

ap = argparse.ArgumentParser()
ap.add_argument("src")
ap.add_argument("key")
ap.add_argument("lebar_m", type=float)
ap.add_argument("--sumber", default="")
ap.add_argument("--url", default="")
ap.add_argument("--lisensi", default="CC0 1.0")
ap.add_argument("--detail", action="store_true")
ap.add_argument("--res", type=int, default=1024)
ap.add_argument("--rotate", type=int, default=0, choices=[0, 90], help="putar 90 derajat (mis. arah serat kayu)")
ap.add_argument("--out", default=os.path.join(os.path.dirname(os.path.abspath(__file__)), "textures_pbr"))
a = ap.parse_args()

# ------------------------------------------------------------ kumpulkan file gambar
files = {}
if a.src.lower().endswith(".zip"):
    z = zipfile.ZipFile(a.src)
    for n in z.namelist():
        if re.search(r"\.(jpe?g|png)$", n, re.I) and not n.startswith("__MACOSX"):
            files[os.path.basename(n)] = lambda n=n: Image.open(io.BytesIO(z.read(n)))
else:
    for root, _, fs in os.walk(a.src):
        for f in fs:
            if re.search(r"\.(jpe?g|png)$", f, re.I):
                files[f] = lambda p=os.path.join(root, f): Image.open(p)


def find(*pats, exclude=()):
    for pat in pats:
        for f in sorted(files):
            fl = f.lower()
            if re.search(pat, fl) and not any(re.search(e, fl) for e in exclude):
                return f
    return None


f_col = find(r"diff", r"_color", r"albedo", r"basecolor", r"_col_", r"_col\.")
f_nrm = find(r"nor_gl", r"normalgl", r"normal(?!dx)", exclude=(r"dx",))
f_ndx = None if f_nrm else find(r"nor_dx", r"normaldx")
f_rgh = find(r"rough")
f_ao = find(r"_ao[_.]", r"ambientocclusion", r"occlusion", exclude=(r"arm",))
f_arm = find(r"_arm[_.]")
if not f_col:
    sys.exit(f"Tidak menemukan peta warna di {a.src}: {sorted(files)}")
print("warna :", f_col, "\nnormal:", f_nrm or f_ndx, "\nrough :", f_rgh, "\nAO    :", f_ao, "\nARM   :", f_arm)

R = a.res


def load(f, mode):
    im = files[f]().convert(mode)
    if im.size != (R, R):
        im = im.resize((R, R), Image.LANCZOS)
    return np.asarray(im).astype(np.float32) / 255.0


col = load(f_col, "RGB")
lum = col @ np.array([0.2126, 0.7152, 0.0722], np.float32)

if f_nrm:
    nrm = load(f_nrm, "RGB")
elif f_ndx:
    nrm = load(f_ndx, "RGB")
    nrm[..., 1] = 1 - nrm[..., 1]          # DirectX -> OpenGL
else:
    # normal dari detail luminans (high-pass), seamless karena mode wrap
    hp = lum - gaussian_filter(lum, 8, mode="wrap")
    h = gaussian_filter(hp, 0.7, mode="wrap")
    gx = (np.roll(h, -1, 1) - np.roll(h, 1, 1)) * 3.0
    gy = (np.roll(h, -1, 0) - np.roll(h, 1, 0)) * 3.0
    n = np.stack([-gx, gy, np.ones_like(h)], -1)
    nrm = n / np.linalg.norm(n, axis=-1, keepdims=True) * 0.5 + 0.5
    print("normal dibuat dari luminans")

arm = load(f_arm, "RGB") if f_arm else None
if f_rgh:
    rgh = load(f_rgh, "L")
elif arm is not None:
    rgh = arm[..., 1]
else:
    rgh = np.clip(0.75 + (lum.mean() - lum) * 0.5, 0, 1)
    print("roughness diperkirakan dari luminans")
if f_ao:
    ao = load(f_ao, "L")
elif arm is not None:
    ao = arm[..., 0]
else:
    ao = np.clip(1 - np.clip(gaussian_filter(lum, 6, mode="wrap") - lum, 0, 1) * 3, 0.6, 1)
    print("AO diperkirakan dari luminans")

if a.rotate == 90:
    # putar 90 derajat berlawanan jarum jam; vektor normal (x, y) ikut diputar -> (-y, x)
    col, rgh, ao = (np.rot90(m) for m in (col, rgh, ao))
    nrm = np.rot90(nrm).copy()
    nx, ny = nrm[..., 0] * 2 - 1, nrm[..., 1] * 2 - 1
    nrm[..., 0], nrm[..., 1] = (-ny + 1) / 2, (nx + 1) / 2

if a.detail:
    # jadikan peta detail netral: tanpa warna, rata-rata ~0.93 (warna cat dari material)
    g = lum / max(lum.mean(), 1e-3) * 0.93
    g = 0.93 + (g - 0.93) * 0.6                   # kurangi kontras noda
    col = np.repeat(np.clip(g, 0, 1)[..., None], 3, -1)

out = os.path.join(a.out, a.key)
os.makedirs(out, exist_ok=True)
for name, arr in (("albedo", col), ("normal", nrm), ("rough", rgh), ("ao", ao)):
    Image.fromarray((np.clip(arr, 0, 1) * 255 + 0.5).astype(np.uint8)).save(os.path.join(out, name + ".jpg"), quality=90)
info = {"kunci": a.key, "sumber": a.sumber or os.path.basename(a.src), "url": a.url, "lisensi": a.lisensi,
        "lebar_m": a.lebar_m, "detail": a.detail, "putar": a.rotate, "resolusi": R,
        "peta_asli": {"warna": f_col, "normal": f_nrm or f_ndx, "rough": f_rgh, "ao": f_ao, "arm": f_arm}}
json.dump(info, open(os.path.join(out, "info.json"), "w"), indent=2, ensure_ascii=False)
print("->", out)
