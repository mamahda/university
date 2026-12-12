"""Tekstur kartu daun (RGBA) untuk pohon & semak lingkungan perumahan.

Setiap tekstur = satu "ranting berdaun" dilihat dari depan, latar transparan.
Pohon di Blender disusun dari banyak bidang (kartu) bertekstur ini; bagian transparan
dibuang dengan alpha clip (glTF alphaMode MASK), sehingga siluet daun terlihat detail
walau geometrinya hanya beberapa ratus segi empat.

    python tekstur_daun.py textures

Menghasilkan textures/daun_<jenis>.png (512 px, palem 256x512; PNG palet 256 warna + alpha agar ringan).
Digambar 2x lebih besar lalu diperkecil -> tepi daun halus (anti-alias).
"""
import math
import os
import random
import sys

from PIL import Image, ImageDraw, ImageFilter

OUT = sys.argv[1] if len(sys.argv) > 1 else "textures"
SS = 2  # supersampling


def hx(h, j=0, rnd=None):
    h = h.lstrip("#")
    c = [int(h[i:i + 2], 16) for i in (0, 2, 4)]
    if j and rnd:
        k = rnd.uniform(-j, j)
        c = [max(0, min(255, int(v * (1 + k)))) for v in c]
    return tuple(c)


def mix(a, b, t):
    return tuple(int(a[i] + (b[i] - a[i]) * t) for i in range(3))


def leaf_poly(x, y, ang, L, W, shape="ellip", n=14):
    """garis tepi daun dari pangkal (x,y) ke arah ang. shape: ellip | obovate | lance | strap"""
    left, right = [], []
    for i in range(n + 1):
        t = i / n
        if shape == "obovate":
            w = math.sin(math.pi * t ** 0.75) * (0.55 + 0.45 * t)
        elif shape == "lance":
            w = math.sin(math.pi * t) ** 0.9 * (1.15 - 0.55 * t)
        elif shape == "strap":
            w = min(1.0, t * 6) * (1 - t ** 4)
        else:
            w = math.sin(math.pi * t) ** 0.85
        px, py = t * L, w * W / 2
        ca, sa = math.cos(ang), math.sin(ang)
        left.append((x + px * ca - py * sa, y + px * sa + py * ca))
        right.append((x + px * ca + py * sa, y + px * sa - py * ca))
    return left + right[::-1], right


def draw_leaf(d, x, y, ang, L, W, col, rnd, shape="ellip", vein=True, tip=None):
    poly, right = leaf_poly(x, y, ang, L, W, shape)
    dark = mix(col, (0, 0, 0), 0.28)
    if tip is not None:
        dark = mix(dark, mix(tip, (0, 0, 0), 0.25), 0.7)
    d.polygon(poly, fill=dark)
    # sisi terang (seolah daun sedikit terlipat di tulang daun)
    half = poly[: len(poly) // 2 + 1]
    light = mix(col, (255, 255, 230), 0.12)
    if tip is not None:
        light = mix(light, tip, 0.8)
    d.polygon(half + [(x, y)], fill=light)
    d.polygon(right + [(x, y)], fill=col if tip is None else mix(col, tip, 0.7))
    if vein:
        ex, ey = x + math.cos(ang) * L * 0.92, y + math.sin(ang) * L * 0.92
        d.line([(x, y), (ex, ey)], fill=mix(col, (240, 240, 200), 0.35), width=max(1, int(W * 0.06)))


def twig(d, x, y, ang, L, width, col, rnd, segs=6, bend=0.25):
    """ranting melengkung; kembalikan titik-titik nodus"""
    pts = [(x, y)]
    a = ang
    for _ in range(segs):
        a += rnd.uniform(-bend, bend)
        x += math.cos(a) * L / segs
        y += math.sin(a) * L / segs
        pts.append((x, y))
    for i in range(len(pts) - 1):
        w = max(1, int(width * (1 - i / len(pts)) ))
        d.line([pts[i], pts[i + 1]], fill=col, width=w)
    return pts, a


def canvas(w, h):
    im = Image.new("RGBA", (w * SS, h * SS), (0, 0, 0, 0))
    return im, ImageDraw.Draw(im)


def organic(im, seed):
    """variasi warna halus (bercak cahaya/umur daun) agar tidak terlihat seperti gambar vektor"""
    import numpy as np
    rng = np.random.default_rng(seed)
    a = np.asarray(im).astype(np.float32)
    h, w = a.shape[:2]
    n = rng.normal(0, 1, (h // 16 + 1, w // 16 + 1)).astype(np.float32)
    n = np.asarray(Image.fromarray(n).resize((w, h), Image.BICUBIC))
    f = rng.normal(0, 1, (h, w)).astype(np.float32)
    k = 1 + 0.10 * n + 0.04 * f
    a[..., :3] = np.clip(a[..., :3] * k[..., None], 0, 255)
    return Image.fromarray(a.astype(np.uint8), "RGBA")


def save(im, name, w, h):
    im = organic(im, hash(name) % 1000)
    im = im.resize((w, h), Image.LANCZOS)
    # warna di piksel transparan diisi warna tetangga (tanpa halo gelap saat mipmap)
    a = im.split()[3]
    rgb = im.convert("RGB")
    blur = rgb.filter(ImageFilter.GaussianBlur(6))
    base = Image.composite(rgb, blur, a.point(lambda v: 255 if v > 8 else 0))
    base.putalpha(a)
    os.makedirs(OUT, exist_ok=True)
    p = os.path.join(OUT, f"daun_{name}.png")
    base.quantize(256, method=Image.Quantize.FASTOCTREE, dither=Image.Dither.NONE).save(p, optimize=True)
    print(p, os.path.getsize(p) // 1024, "KB")


S = 1024 * SS


def gen_cluster(name, seed, leaf_cols, shape, nleaf, Lr, Wr, twig_col="#6b5040", flowers=None, tips=None, rosette=False):
    rnd = random.Random(seed)
    im, d = canvas(1024, 1024)
    cols = [hx(c) for c in leaf_cols]
    leaves = []
    # ranting utama dari tengah bawah menyebar ke atas
    n_tw = 7
    for k in range(n_tw):
        a = -math.pi / 2 + (k - (n_tw - 1) / 2) * 0.33 + rnd.uniform(-0.1, 0.1)
        L = S * rnd.uniform(0.55, 0.78)
        pts, aend = twig(d, S * 0.5 + rnd.uniform(-20, 20), S * 0.99, a, L, 9 * SS, hx(twig_col), rnd)
        for i, (px, py) in enumerate(pts[1:], 1):
            if rosette:
                # roset di ujung ranting cabang (khas ketapang kencana)
                if i % 2 == 0 or i == len(pts) - 1:
                    for r in range(rnd.randint(5, 7)):
                        leaves.append((px, py, r / 6 * math.tau + rnd.uniform(-0.2, 0.2)))
            else:
                for side in (-1, 1):
                    leaves.append((px, py, aend + side * rnd.uniform(0.5, 1.1)))
    # daun tambahan acak di area tajuk agar rapat
    for _ in range(nleaf):
        r = rnd.random() ** 0.6
        th = rnd.uniform(math.pi * 1.05, math.pi * 1.95)
        px, py = S * 0.5 + math.cos(th) * r * S * 0.47, S * 0.95 + math.sin(th) * r * S * 0.86
        leaves.append((px, py, rnd.uniform(0, math.tau)))
    rnd.shuffle(leaves)
    for px, py, a in leaves:
        L = S * Lr * rnd.uniform(0.75, 1.2)
        W = L * Wr * rnd.uniform(0.85, 1.15)
        c = hx("#%02x%02x%02x" % rnd.choice(cols), 0.12, rnd)
        tip = None
        if tips and py < S * 0.62 and rnd.random() < tips[1]:
            tip = hx(tips[0], 0.1, rnd)
        draw_leaf(d, px, py, a, L, W, c, rnd, shape, tip=tip)
    if flowers:
        fcol, fn, fr = flowers
        for _ in range(fn):
            r = rnd.random() ** 0.5
            th = rnd.uniform(math.pi * 1.08, math.pi * 1.92)
            cx, cy = S * 0.5 + math.cos(th) * r * S * 0.45, S * 0.93 + math.sin(th) * r * S * 0.84
            for _k in range(rnd.randint(3, 6)):   # satu tandan bunga
                ox, oy = cx + rnd.uniform(-1, 1) * S * 0.03, cy + rnd.uniform(-1, 1) * S * 0.03
                rr = S * fr * rnd.uniform(0.7, 1.2)
                c = hx(rnd.choice(fcol), 0.08, rnd)
                for p in range(5):
                    pa = p / 5 * math.tau + rnd.uniform(-0.2, 0.2)
                    d.ellipse([ox + math.cos(pa) * rr * 0.55 - rr * 0.5, oy + math.sin(pa) * rr * 0.55 - rr * 0.5,
                               ox + math.cos(pa) * rr * 0.55 + rr * 0.5, oy + math.sin(pa) * rr * 0.55 + rr * 0.5], fill=c)
                d.ellipse([ox - rr * 0.22, oy - rr * 0.22, ox + rr * 0.22, oy + rr * 0.22], fill=mix(c, (255, 230, 120), 0.5))
    save(im, name, 512, 512)


def gen_palem(seed=7):
    """satu pelepah palem: pelepah di tengah vertikal, anak daun menyirip"""
    rnd = random.Random(seed)
    W, H = 512 * SS, 1024 * SS
    im = Image.new("RGBA", (W, H), (0, 0, 0, 0))
    d = ImageDraw.Draw(im)
    rach = hx("#7d8a4a")
    d.line([(W / 2, H), (W / 2, H * 0.02)], fill=rach, width=7 * SS)
    for i in range(60):
        t = i / 60
        y = H * (0.95 - t * 0.92)
        L = W * 0.48 * math.sin(math.pi * (0.15 + 0.85 * t)) ** 0.6 * rnd.uniform(0.9, 1.05)
        for side in (-1, 1):
            a = (-math.pi / 2) + side * (math.pi / 2 - 0.45 - 0.25 * t) + rnd.uniform(-0.05, 0.05)
            c = hx(rnd.choice(["#4f7d34", "#5c8a3a", "#456f2e", "#678f3f"]), 0.08, rnd)
            draw_leaf(d, W / 2, y, a, L, L * 0.09, c, rnd, "lance")
    im = im.resize((256, 512), Image.LANCZOS)
    a = im.split()[3]
    rgb = im.convert("RGB").filter(ImageFilter.GaussianBlur(0))
    blur = rgb.filter(ImageFilter.GaussianBlur(6))
    base = Image.composite(rgb, blur, a.point(lambda v: 255 if v > 8 else 0))
    base.putalpha(a)
    p = os.path.join(OUT, "daun_palem.png")
    base.quantize(256, method=Image.Quantize.FASTOCTREE, dither=Image.Dither.NONE).save(p, optimize=True)
    print(p, os.path.getsize(p) // 1024, "KB")


if __name__ == "__main__":
    os.makedirs(OUT, exist_ok=True)
    # ketapang kencana: daun kecil bulat telur sungsang dalam roset, hijau cerah
    gen_cluster("ketapang", 1, ["#5f9a3c", "#6fa845", "#4f8a33", "#7cb24e"], "obovate", 380, 0.066, 0.55, rosette=True)
    # mangga: daun besar memanjang, hijau tua mengilap
    gen_cluster("mangga", 2, ["#2f5a26", "#386b2c", "#2a4f22", "#44753a"], "lance", 190, 0.13, 0.26)
    # tabebuya: tajuk penuh bunga merah muda, sedikit daun
    gen_cluster("tabebuya", 3, ["#6f8f45", "#7c9a4c"], "ellip", 60, 0.07, 0.4,
                flowers=(["#f2a7c8", "#ec8fb8", "#f6bfd6", "#e77fae"], 120, 0.028))
    # pucuk merah (Syzygium oleana): daun kecil lanset, pucuk merah
    gen_cluster("pucukmerah", 4, ["#3f6e2e", "#4b7c34", "#355f28"], "lance", 620, 0.062, 0.34,
                tips=("#d8352a", 0.8))
    # bugenvil: daun hijau + bractea ungu-magenta
    gen_cluster("bugenvil", 5, ["#4a7a32", "#557f38"], "ellip", 90, 0.055, 0.55,
                flowers=(["#c2187c", "#d4268e", "#b0136f", "#e0409f"], 150, 0.03))
    # kamboja (Plumeria): daun besar lonjong di ujung ranting + bunga putih bermata kuning
    gen_cluster("kamboja", 6, ["#3d6b2e", "#467734", "#365f29"], "obovate", 70, 0.16, 0.36,
                flowers=(["#fbf6ea", "#f7f1e1", "#fffaf0"], 16, 0.026))
    gen_palem()
