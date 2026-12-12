"""
Generator tekstur prosedural Rumah A — versi 2 (PBR lengkap).

Setiap tekstur berisi tepat satu "periode" yang bisa diulang (seamless) dan
sekarang menghasilkan 4 peta seperti tekstur scan:
    textures/<nama>_albedo.jpg   warna dasar (sRGB)
    textures/<nama>_normal.jpg   normal map OpenGL (relief nat, serat, butiran)
    textures/<nama>_rough.jpg    roughness (kilap per piksel: ubin mengilap, nat kasar)
    textures/<nama>_ao.jpg       ambient occlusion (celah/nat lebih gelap)

Tekstur ini dipakai sebagai cadangan. Bila folder textures_pbr/<kunci>/ berisi
tekstur scan CC0 (Poly Haven / ambientCG), build_rumahA.py memakai tekstur scan.
"""
import os
import sys

import numpy as np
from PIL import Image
from scipy.ndimage import distance_transform_edt, gaussian_filter, map_coordinates

OUT = sys.argv[1] if len(sys.argv) > 1 else "textures"
os.makedirs(OUT, exist_ok=True)


# ----------------------------------------------------------------- dasar noise
def noise(n, scale, octaves=4, seed=0, persistence=0.5):
    """noise fraktal seamless (white noise difilter di domain frekuensi), 0..1"""
    r = np.random.default_rng(seed)
    fy = np.fft.fftfreq(n)[:, None]
    fx = np.fft.fftfreq(n)[None, :]
    acc, amp = np.zeros((n, n)), 1.0
    for o in range(octaves):
        f = np.fft.fft2(r.standard_normal((n, n)))
        c = scale * (2 ** o) / n
        layer = np.real(np.fft.ifft2(f * np.exp(-(fx ** 2 + fy ** 2) / (2 * c * c))))
        acc += amp * (layer - layer.mean()) / (layer.std() + 1e-9)
        amp *= persistence
    return (acc - acc.min()) / (acc.max() - acc.min())


def warp(img, dx, dy):
    """domain warping seamless (sampling dengan wrap)"""
    n = img.shape[0]
    y, x = np.mgrid[0:n, 0:n].astype(float)
    return map_coordinates(img, [(y + dy) % n, (x + dx) % n], order=1, mode="wrap")


def blur_wrap(a, s):
    return gaussian_filter(a, s, mode="wrap")


def normal_from_height(h, strength):
    gx = (np.roll(h, -1, 1) - np.roll(h, 1, 1)) / 2
    gy = (np.roll(h, -1, 0) - np.roll(h, 1, 0)) / 2
    nx, ny, nz = -gx * strength, gy * strength, np.ones_like(h)
    l = np.sqrt(nx ** 2 + ny ** 2 + nz ** 2)
    return np.stack([nx / l, ny / l, nz / l], -1) * 0.5 + 0.5


def ao_from_height(h, radius=6, amount=1.0):
    """AO kasar: titik yang lebih rendah dari sekitarnya menjadi gelap"""
    local = blur_wrap(h, radius)
    occ = np.clip((local - h) * 4 * amount, 0, 1)
    return np.clip(1 - occ, 0, 1)


def to8(a):
    return (np.clip(a, 0, 1) * 255 + 0.5).astype(np.uint8)


def save(name, albedo, height, strength, rough, ao=None):
    Image.fromarray(to8(albedo)).save(f"{OUT}/{name}_albedo.jpg", quality=92)
    Image.fromarray(to8(normal_from_height(height, strength))).save(f"{OUT}/{name}_normal.jpg", quality=93)
    Image.fromarray(to8(rough)).save(f"{OUT}/{name}_rough.jpg", quality=92)
    if ao is None:
        ao = ao_from_height(height)
    Image.fromarray(to8(ao)).save(f"{OUT}/{name}_ao.jpg", quality=92)
    print("ok", name, albedo.shape[:2])


# ----------------------------------------------------------------- ubin keramik
def ceramic(n, tiles, grout_mm, period_m, base, grout_col, gloss=0.08, var=0.012, veins=0.0, seed=1):
    """ubin keramik glazur: tepi tumpul (bevel), nat cekung berpasir, kilap tidak rata"""
    px_per_m = n / period_m
    cell = n // tiles
    y, x = np.mgrid[0:n, 0:n]
    gpx = max(2, grout_mm / 1000 * px_per_m)
    lx, ly = x % cell, y % cell
    # jarak ke tepi ubin (seamless karena tiap sel identik)
    d = np.minimum(np.minimum(lx, cell - 1 - lx), np.minimum(ly, cell - 1 - ly)).astype(float)
    grout = d < gpx / 2
    bevel_px = 1.6 / 1000 * px_per_m + 1.5
    t = np.clip((d - gpx / 2) / bevel_px, 0, 1)
    h_tile = 0.55 + 0.45 * np.sin(t * np.pi / 2)                  # tepi membulat
    sand = noise(n, 120, 2, seed + 7)
    h = np.where(grout, 0.15 + 0.12 * sand, h_tile)
    # sedikit gelombang permukaan glazur (keramik asli tidak 100% rata)
    h = h + (noise(n, 3, 3, seed + 3) - 0.5) * 0.04 * ~grout

    r = np.random.default_rng(seed)
    tile_id = (y // cell) * tiles + (x // cell)
    tone = r.normal(0, var, tiles * tiles)[tile_id]
    col = np.array(base, float)[None, None, :] + tone[..., None]
    speck = noise(n, 200, 1, seed + 5)
    col += ((speck - 0.5) * 0.015)[..., None]
    if veins > 0:
        # motif marmer: noise yang dibengkokkan (domain warping) -> urat halus
        base_n = noise(n, 2.5, 5, seed + 11)
        wx = (noise(n, 2, 4, seed + 12) - 0.5) * n * 0.35
        wy = (noise(n, 2, 4, seed + 13) - 0.5) * n * 0.35
        m = warp(base_n, wx, wy)
        v = np.exp(-((m - 0.5) / 0.012) ** 2) + 0.5 * np.exp(-((m - 0.32) / 0.008) ** 2)
        v = blur_wrap(v, 0.8)
        col -= (v * veins)[..., None] * np.array([1.0, 1.0, 0.95])
        col += ((noise(n, 6, 4, seed + 14) - 0.5) * 0.03)[..., None]  # awan halus
    gcol = np.array(grout_col, float)[None, None, :] * (0.92 + 0.16 * sand[..., None])
    gcol -= (noise(n, 30, 3, seed + 9)[..., None] - 0.5) * 0.06    # kotoran nat
    col = np.where(grout[..., None], gcol, col)
    # roughness: glazur mengilap dengan noda/bekas lap, nat kasar
    smudge = noise(n, 4, 4, seed + 21)
    rough = gloss + 0.07 * smudge + 0.02 * speck
    edge = 1 - t
    rough = np.where(grout, 0.85 + 0.1 * sand, rough + 0.12 * edge)
    ao = ao_from_height(h, radius=gpx * 1.2 + 2, amount=1.1)
    ao = np.where(grout, ao * 0.82, ao)
    return col, h, rough, ao


N = 1024

col, h, rg, ao = ceramic(N, 2, 3, 0.8, (0.925, 0.918, 0.902), (0.80, 0.79, 0.76), gloss=0.07, veins=0.10, seed=1)
save("keramik40_putih", col, h, 10, rg, ao)

col, h, rg, ao = ceramic(512, 2, 3, 0.4, (0.60, 0.61, 0.62), (0.42, 0.42, 0.41), gloss=0.28, var=0.025, seed=2)
save("keramik20_abu", col, h, 8, rg, ao)

col, h, rg, ao = ceramic(512, 2, 2, 0.5, (0.95, 0.955, 0.96), (0.83, 0.83, 0.82), gloss=0.05, var=0.006, seed=3)
save("keramik_dinding_km", col, h, 8, rg, ao)

# ----------------------------------------------------------------- paving carport
n = 768
y, x = np.mgrid[0:n, 0:n]
cell = 256
r = np.random.default_rng(4)
pal = np.array([[0.56, 0.51, 0.45], [0.63, 0.57, 0.49], [0.49, 0.45, 0.41], [0.67, 0.61, 0.53]])
idx = (y // cell) * 3 + (x // cell)
col = pal[r.integers(0, 4, 9)][idx].astype(float)
lx, ly = x % cell, y % cell
d = np.minimum(np.minimum(lx, cell - 1 - lx), np.minimum(ly, cell - 1 - ly)).astype(float)
joint = d < 4
cx, cy = lx - cell / 2, ly - cell / 2
ringd = np.abs(np.sqrt(cx ** 2 + cy ** 2) - 70)
grain = noise(n, 160, 2, 41)
blot = noise(n, 8, 4, 42)
col *= (0.9 + 0.2 * blot)[..., None]
col += ((grain - 0.5) * 0.12)[..., None]
col[ringd < 5] *= 0.86
col[joint] = (0.33, 0.31, 0.29)
h = np.clip(d / 10, 0, 1) * 0.8 + grain * 0.2 - (ringd < 5) * 0.15
rough = np.clip(0.78 + 0.15 * grain - 0.1 * blot, 0, 1)
rough[joint] = 0.95
save("paving_carport", col, h, 6, rough)

# ----------------------------------------------------------------- rumput (helai)
n = N
base = noise(n, 40, 5, 51)
blades = noise(n, 300, 2, 52)
clump = noise(n, 10, 4, 53)
dry = noise(n, 5, 3, 54)
col = np.stack([0.17 + 0.10 * blades + 0.10 * dry, 0.36 + 0.20 * blades + 0.06 * clump, 0.09 + 0.05 * blades], -1)
col *= (0.75 + 0.35 * clump)[..., None]
h = blades * 0.7 + clump * 0.3
save("rumput", col, h, 4, 0.82 + 0.15 * (1 - blades))

# ----------------------------------------------------------------- tanah
n = 512
a = noise(n, 30, 5, 61)
pebble = (noise(n, 90, 1, 62) > 0.78).astype(float)
col = np.stack([0.30 + 0.12 * a, 0.22 + 0.09 * a, 0.15 + 0.06 * a], -1) + pebble[..., None] * 0.08
save("tanah", col, a * 0.7 + blur_wrap(pebble, 1) * 0.5, 4, 0.9 + 0.08 * a)

# ----------------------------------------------------------------- kayu pintu (veneer)
n = N
y, x = np.mgrid[0:n, 0:n].astype(float)
w1 = (noise(n, 3, 3, 71) - 0.5) * 60
w2 = (noise(n, 12, 2, 72) - 0.5) * 6
rings = np.sin((x + w1 + w2) / n * 2 * np.pi * 22) * 0.5 + 0.5
fibers = noise(n, 500, 1, 73)
fib = warp(fibers, np.zeros((n, n)), np.zeros((n, n)))
pores = blur_wrap((noise(n, 400, 1, 74) > 0.82).astype(float), 0.6)
tone = rings ** 1.6 * 0.6 + 0.4 * noise(n, 6, 3, 75)
col = np.stack([0.36 + 0.16 * tone, 0.21 + 0.10 * tone, 0.11 + 0.05 * tone], -1)
col -= (pores * 0.06)[..., None]
col *= (0.95 + 0.1 * fibers)[..., None]
save("kayu_pintu", col, rings * 0.25 - pores * 0.4 + fibers * 0.1, 3, 0.38 + 0.12 * rings + 0.2 * pores)

# ----------------------------------------------------------------- kayu louver (bilah)
bil = (y % (n // 8)) < 9
grain = np.sin((y + w1) / n * 2 * np.pi * 34) * 0.5 + 0.5
col = np.stack([0.32 + 0.09 * grain, 0.21 + 0.06 * grain, 0.14 + 0.03 * grain], -1)
col *= (0.92 + 0.15 * noise(n, 5, 3, 76))[..., None]
col[bil] *= 0.35
save("kayu_louver", col, np.where(bil, 0.0, 1.0) * 0.9 + grain * 0.1, 8, np.where(bil, 0.9, 0.5 + 0.15 * grain))

# ----------------------------------------------------------------- genteng beton
n = 768
y, x = np.mgrid[0:n, 0:n]
row = 256
shift = ((y // row) % 2) * 128
cellx = (x + shift) % 256
v = (y % row) / row
lip = np.clip((v - 0.85) / 0.15, 0, 1)
h = v * 0.7 + 0.25 - lip * 0.6
gap = cellx < 5
h[gap] = 0.05
gr = noise(n, 150, 2, 81)
stain = noise(n, 6, 4, 82)
col = np.stack([0.29 + 0.05 * v, 0.30 + 0.05 * v, 0.32 + 0.05 * v], -1)
col *= (0.85 + 0.25 * stain)[..., None]
col += ((gr - 0.5) * 0.08)[..., None]
col[gap] *= 0.5
save("genteng", col, h + gr * 0.08, 8, 0.72 + 0.2 * gr)

# ----------------------------------------------------------------- atap metal gelombang
n = 512
y, x = np.mgrid[0:n, 0:n]
wave = np.sin(x / n * 2 * np.pi * 6) * 0.5 + 0.5
streak = noise(n, 6, 3, 91)
col = np.stack([0.40 + 0.05 * wave] * 3, -1) * np.array([1.0, 1.02, 1.05]) * (0.9 + 0.15 * streak[..., None])
save("atap_metal", col, wave, 10, 0.35 + 0.25 * streak)

# ----------------------------------------------------------------- aspal
n = 512
a = noise(n, 200, 2, 101)
b = noise(n, 15, 4, 102)
stones = (noise(n, 260, 1, 103) > 0.8).astype(float)
col = np.stack([0.19 + 0.08 * a + 0.05 * b + stones * 0.08] * 3, -1)
save("aspal", col, a * 0.5 + stones * 0.5, 3, 0.85 + 0.1 * a)

# ----------------------------------------------------------------- beton
a = noise(n, 25, 5, 112)
pit = (noise(n, 300, 1, 113) > 0.86).astype(float)
col = np.stack([0.64 + 0.10 * a, 0.63 + 0.10 * a, 0.60 + 0.10 * a], -1) - pit[..., None] * 0.1
save("beton", col, a * 0.5 - pit * 0.5, 3, 0.8 + 0.12 * a)

# ----------------------------------------------------------------- plester cat (peta detail dinding)
# Warna netral di sekitar putih: warna cat sebenarnya diatur dari material
# (sehingga fitur ganti warna dinding di viewer tetap bekerja).
n = 512
stip = noise(n, 140, 2, 121)
roll = noise(n, 3, 3, 122)
blot = noise(n, 10, 3, 123)
g = 0.93 + (stip - 0.5) * 0.03 + (roll - 0.5) * 0.025 + (blot - 0.5) * 0.02
save("plester", np.repeat(g[..., None], 3, -1), stip * 0.6 + roll * 0.2, 2.5,
     0.86 + 0.08 * stip - 0.04 * roll, np.clip(0.97 + (stip - 0.5) * 0.06, 0, 1))

# ----------------------------------------------------------------- kain linen (gorden, jok kursi) — warna dari material
n = 512
y, x = np.mgrid[0:n, 0:n]
warp_t = np.sin(x / n * 2 * np.pi * 96) * 0.5 + 0.5           # benang lungsin
weft = np.sin(y / n * 2 * np.pi * 96) * 0.5 + 0.5             # benang pakan
slub = noise(n, 60, 2, 131)                                    # ketebalan benang tidak rata
weave = np.where(((x // (n // 96)) + (y // (n // 96))) % 2 == 0, warp_t, weft)
g = 0.86 + 0.06 * weave + 0.05 * (slub - 0.5)
save("linen", np.repeat(g[..., None], 3, -1), weave * 0.6 + slub * 0.4, 3, 0.85 + 0.1 * slub,
     np.clip(0.9 + 0.1 * weave, 0, 1))
