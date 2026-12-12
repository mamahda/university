"""Lingkungan perumahan untuk Victoria Dream Home (dipakai bersama oleh Rumah A/B/C).

Dipanggil dari build_rumahA.py (bagian 10). Semua geometri dibuat dengan fungsi pembangun yang
sama dengan rumahnya (Bucket, box, cylinder, ...), lalu diekspor ke file terpisah
`lingkungan.glb` sehingga anggota kelompok lain cukup memuat file yang sama di viewer-nya.

Tata letak (koordinat Blender, meter; Three.js: x sama, z = -y):
    - Kavling rumah yang dipamerkan: x 0..LEBAR, y 0..PANJANG (dikosongkan untuk rumahnya).
    - Jalan lingkungan: y -7.0 .. -0.45 (aspal 6,5 m) + saluran tertutup di kedua sisi.
    - Deret selatan (sederet dengan rumah): kavling 7 m ke kiri-kanan; dua tetangga persis di
      sebelah kavling diberi nama `LINGKUNGAN_TetanggaSamping_*` (bisa disembunyikan di viewer).
    - Deret seberang jalan (menghadap rumah) + taman bermain tepat di seberang.
    - Satu blok dikelilingi tembok (tanpa baris rumah belakang) -> fokus ke satu jalan.
    - Gerbang blok + pos satpam di ujung barat.

Semua ukuran, warna, dan variasi rumah adalah DUMMY yang dibuat acak-terkendali (seed tetap)
berdasarkan tipikal perumahan rumah deret di Indonesia.
"""
import math
import random

import bmesh
from mathutils import Matrix, Vector

# ---------------------------------------------------------------- material tambahan
# key: (warna_hex, roughness, metallic, tekstur, periode_uv_m, kuat_normal, alpha)
MAT = {
    "Cat_Tetangga_Putih":   ("#F2F0EA", 0.88, 0.0, "plester", 1.0, 0.5, 1),
    "Cat_Tetangga_Krem":    ("#EADBC2", 0.88, 0.0, "plester", 1.0, 0.5, 1),
    "Cat_Tetangga_Abu":     ("#C8CBCA", 0.88, 0.0, "plester", 1.0, 0.5, 1),
    "Cat_Tetangga_Sage":    ("#B8C4AC", 0.88, 0.0, "plester", 1.0, 0.5, 1),
    "Cat_Tetangga_Terakota": ("#D7B39D", 0.88, 0.0, "plester", 1.0, 0.5, 1),
    "Cat_Tetangga_Biru":    ("#B5C6D2", 0.88, 0.0, "plester", 1.0, 0.5, 1),
    "Cat_Tetangga_Kuning":  ("#E9D59E", 0.88, 0.0, "plester", 1.0, 0.5, 1),
    "Cat_Tetangga_Gelap":   ("#5E6268", 0.85, 0.0, "plester", 1.0, 0.5, 1),
    "Genteng_Abu":          ("#A3A3A3", 0.75, 0.0, "genteng", 1.0, 1.0, 1),
    "Genteng_Coklat":       ("#A2725A", 0.75, 0.0, "genteng", 1.0, 1.0, 1),
    "Genteng_Merah":        ("#B8694E", 0.75, 0.0, "genteng", 1.0, 1.0, 1),
    "Dak_Beton":            ("#BDBAB4", 0.9, 0.0, "beton", 1.0, 0.5, 1),
    "Batu_Alam":            ("#A99D8B", 0.85, 0.0, "paving_carport", 0.6, 1.0, 1),
    "Paving_Tetangga":      ("#D7D2CB", 0.85, 0.0, "paving_carport", 0.9, 1.0, 1),
    "Rumput_Lingkungan":    ("#FFFFFF", 0.95, 0.0, "rumput", 2.0, 0.8, 1),
    "Beton_Lingkungan":     ("#D9D6D0", 0.88, 0.0, "beton", 1.0, 0.5, 1),
    "Aspal_Lingkungan":     ("#FFFFFF", 0.9, 0.0, "aspal", 4.0, 0.5, 1),
    "Kayu_Tetangga":        ("#FFFFFF", 0.6, 0.0, "kayu_louver", 1.0, 0.6, 1),
    "Kayu_Pintu_Tetangga":  ("#FFFFFF", 0.45, 0.0, "kayu_pintu", 1.0, 0.4, 1),
    "Pasir":                ("#D9C7A2", 0.95, 0.0, "tanah", 1.0, 0.6, 1),
    "Kaca_Tetangga":        ("#1E272B", 0.05, 0.35, None, 1.0, 0, 1),
    "Kaca_Tetangga_Lampu":  ("#D8C6A6", 0.7, 0.0, None, 1.0, 0, 1),
    "Kusen_Hitam":          ("#2A2A2A", 0.4, 0.5, None, 1.0, 0, 1),
    "Kusen_Putih":          ("#EDEDEA", 0.4, 0.2, None, 1.0, 0, 1),
    "Pagar_Hijau":          ("#2E5B45", 0.5, 0.5, None, 1.0, 0, 1),
    "Kanopi_Pasir":         ("#4A4947", 0.6, 0.4, None, 1.0, 0, 1),
    "Kanopi_Coklat":        ("#6B4B3A", 0.6, 0.4, None, 1.0, 0, 1),
    "Cat_Mobil_Putih":      ("#E8E9EB", 0.25, 0.5, None, 1.0, 0, 1),
    "Cat_Mobil_Hitam":      ("#141516", 0.2, 0.6, None, 1.0, 0, 1),
    "Cat_Mobil_Merah":      ("#9A1E1E", 0.25, 0.5, None, 1.0, 0, 1),
    "Cat_Mobil_Silver":     ("#A8ACB1", 0.25, 0.85, None, 1.0, 0, 1),
    "Cat_Mobil_Biru":       ("#23405E", 0.25, 0.55, None, 1.0, 0, 1),
    "Kaca_Mobil":           ("#0E1317", 0.05, 0.5, None, 1.0, 0, 1),
    "Karet_Ban":            ("#1A1A1A", 0.9, 0.0, None, 1.0, 0, 1),
    "Velg":                 ("#B7BABD", 0.3, 0.9, None, 1.0, 0, 1),
    "Plastik_Hitam":        ("#232323", 0.6, 0.0, None, 1.0, 0, 1),
    "Lampu_Jalan_Emisi":    ("#FFF6E6", 0.3, 0.0, None, 1.0, 0, 1),
    "Lampu_Teras_Emisi":    ("#FFF1DC", 0.3, 0.0, None, 1.0, 0, 1),
    "Lampu_Mobil_Depan":    ("#F2F2EE", 0.1, 0.0, None, 1.0, 0, 1),
    "Lampu_Mobil_Belakang": ("#A3150F", 0.15, 0.0, None, 1.0, 0, 1),
    "Tiang_Beton":          ("#C9C6BF", 0.85, 0.0, "beton", 1.0, 0.5, 1),
    "Tiang_Besi":           ("#8E9295", 0.45, 0.8, None, 1.0, 0, 1),
    "Kabel":                ("#121212", 0.6, 0.0, None, 1.0, 0, 1),
    "Marka_Kuning":         ("#E0B322", 0.6, 0.0, None, 1.0, 0, 1),
    "Marka_Hitam":          ("#1C1C1C", 0.7, 0.0, None, 1.0, 0, 1),
    "Marka_Merah":          ("#C42A22", 0.5, 0.0, None, 1.0, 0, 1),
    "Marka_Putih":          ("#EDEDE8", 0.5, 0.0, None, 1.0, 0, 1),
    "Air_Saluran":          ("#2B3330", 0.08, 0.0, None, 1.0, 0, 1),
    "Tong_Hijau":           ("#2E7B49", 0.5, 0.0, None, 1.0, 0, 1),
    "Tong_Oranye":          ("#D7762B", 0.5, 0.0, None, 1.0, 0, 1),
    "Pot_Terakota":         ("#A65A3A", 0.85, 0.0, None, 1.0, 0, 1),
    "Main_Merah":           ("#C8382F", 0.4, 0.0, None, 1.0, 0, 1),
    "Main_Kuning":          ("#E7B52C", 0.4, 0.0, None, 1.0, 0, 1),
    "Main_Biru":            ("#2F6EB0", 0.4, 0.0, None, 1.0, 0, 1),
    "Main_Hijau":           ("#3E8E4E", 0.4, 0.0, None, 1.0, 0, 1),
    "Payung_Merah":         ("#C93A2E", 0.7, 0.0, None, 1.0, 0, 1),
    "Payung_Krem":          ("#EFE5CF", 0.7, 0.0, None, 1.0, 0, 1),
    "Sayur_Hijau":          ("#4C8A32", 0.7, 0.0, None, 1.0, 0, 1),
    "Sayur_Oranye":         ("#E07A28", 0.6, 0.0, None, 1.0, 0, 1),
    "Sayur_Merah":          ("#B82B22", 0.5, 0.0, None, 1.0, 0, 1),
    "Toren_Biru":           ("#2C68B6", 0.4, 0.0, None, 1.0, 0, 1),
    "Toren_Oranye":         ("#E2822B", 0.4, 0.0, None, 1.0, 0, 1),
    "Huruf_Emas":           ("#C9A24A", 0.35, 0.8, None, 1.0, 0, 1),
    "Batang_Palem":         ("#9B9489", 0.9, 0.0, None, 1.0, 0, 1),
    "Kartu_Ketapang":       ("#FFFFFF", 0.75, 0.0, "kartu:ketapang", 1.0, 0, 1),
    "Kartu_Mangga":         ("#FFFFFF", 0.6, 0.0, "kartu:mangga", 1.0, 0, 1),
    "Kartu_Tabebuya":       ("#FFFFFF", 0.75, 0.0, "kartu:tabebuya", 1.0, 0, 1),
    "Kartu_PucukMerah":     ("#FFFFFF", 0.7, 0.0, "kartu:pucukmerah", 1.0, 0, 1),
    "Kartu_Bugenvil":       ("#FFFFFF", 0.75, 0.0, "kartu:bugenvil", 1.0, 0, 1),
    "Kartu_Palem":          ("#FFFFFF", 0.7, 0.0, "kartu:palem", 1.0, 0, 1),
    "Kartu_Kamboja":        ("#FFFFFF", 0.7, 0.0, "kartu:kamboja", 1.0, 0, 1),
}
# material yang meminjam tekstur scan (warna di atas dikalikan dengan tekstur scan)
ALIAS = {k: "Cat_Dinding_Luar" for k in MAT if k.startswith("Cat_Tetangga_")}
ALIAS.update({"Genteng_Abu": "Genteng", "Genteng_Coklat": "Genteng", "Genteng_Merah": "Genteng",
              "Dak_Beton": "Beton", "Batu_Alam": "Paving_Carport", "Paving_Tetangga": "Paving_Carport",
              "Rumput_Lingkungan": "Rumput", "Beton_Lingkungan": "Beton", "Aspal_Lingkungan": "Aspal",
              "Kayu_Tetangga": "Kayu_Louver", "Kayu_Pintu_Tetangga": "Kayu_Pintu", "Tiang_Beton": "Beton"})
# material bercahaya: warna emisi, kekuatan (viewer mengatur ulang sesuai jam)
EMISI = {"Kaca_Tetangga_Lampu": ("#FFD39A", 1.0), "Lampu_Jalan_Emisi": ("#FFF1D6", 6.0),
         "Lampu_Teras_Emisi": ("#FFD9A0", 3.0)}

PAINTS = ["Cat_Tetangga_Putih", "Cat_Tetangga_Krem", "Cat_Tetangga_Abu", "Cat_Tetangga_Sage",
          "Cat_Tetangga_Terakota", "Cat_Tetangga_Biru", "Cat_Tetangga_Kuning"]
ROOFS = ["Genteng_Abu", "Genteng_Coklat", "Genteng_Merah"]
CARS = ["Cat_Mobil_Putih", "Cat_Mobil_Hitam", "Cat_Mobil_Merah", "Cat_Mobil_Silver", "Cat_Mobil_Biru"]

Y_JALAN0, Y_JALAN1 = -7.0, -0.45           # aspal
Y_SEBERANG = -7.45                          # garis depan kavling seberang jalan


# ---------------------------------------------------------------- transformasi target
class TT:
    """membungkus Bucket: semua titik ditransformasi matriks M sebelum ditambahkan"""

    def __init__(self, target, M):
        self.t, self.M = target, M

    def add_face(self, pts, uvs=None, nrms=None):
        P = [tuple(self.M @ Vector(p)) for p in pts]
        N = None
        if nrms is not None:
            R = self.M.to_3x3()
            N = [tuple((R @ Vector(n)).normalized()) for n in nrms]
        self.t.add_face(P, uvs, N)


class Ctx:
    """kumpulan bucket per material untuk satu 'jenis' objek (mis. Rumah, TetanggaSamping, Jalan)"""

    def __init__(self, api, kind, M=Matrix.Identity(4)):
        self.api, self.kind, self.M = api, kind, M

    def __call__(self, mat):
        b = self.api.bucket(f"LINGKUNGAN_{self.kind}_{mat}", mat, self.api.G)
        return TT(b, self.M) if self.M is not None else b

    def at(self, M):
        return Ctx(self.api, self.kind, self.M @ M)


def basis(a, b, c, o):
    """matriks dari sumbu-sumbu lokal (kolom) a, b, c dan titik asal o"""
    return Matrix(((a[0], b[0], c[0], o[0]), (a[1], b[1], c[1], o[1]), (a[2], b[2], c[2], o[2]), (0, 0, 0, 1)))


def rot_z(a):
    return Matrix.Rotation(a, 4, "Z")


def tr(x, y, z=0.0):
    return Matrix.Translation((x, y, z))


# ---------------------------------------------------------------- primitif
def tube(api, t, p0, p1, r0, r1=None, seg=8):
    """silinder dari titik p0 ke p1 (arah bebas)"""
    p0, p1 = Vector(p0), Vector(p1)
    d = p1 - p0
    L = d.length
    if L < 1e-6:
        return
    bm = bmesh.new()
    bmesh.ops.create_cone(bm, cap_ends=True, segments=seg, radius1=r0, radius2=r1 if r1 is not None else r0, depth=L)
    q = Vector((0, 0, 1)).rotation_difference(d.normalized())
    M = Matrix.Translation((p0 + p1) / 2) @ q.to_matrix().to_4x4()
    api.bm_into(bm, t, M)


def kartu(t, base, r, u, w, h, center=None, droop=0.0, segs=1):
    """kartu daun: bidang bertekstur RGBA, pangkal ranting di tepi bawah (v=0).
    droop: melengkung ke bawah (pelepah palem). center: normal diarahkan keluar dari pusat tajuk."""
    b, r, u = Vector(base), Vector(r).normalized(), Vector(u).normalized()
    nf = r.cross(u).normalized()
    spine = []
    for i in range(segs + 1):
        s = i / segs
        spine.append(b + u * h * s + Vector((0, 0, -droop * h * s * s)))
    for i in range(segs):
        a, c = spine[i], spine[i + 1]
        P = [a - r * w / 2, a + r * w / 2, c + r * w / 2, c - r * w / 2]
        UV = [(0, i / segs), (1, i / segs), (1, (i + 1) / segs), (0, (i + 1) / segs)]
        if center is not None:
            cen = Vector(center)
            N = [((p - cen).normalized() * 0.75 + nf * 0.25).normalized() for p in P]
        else:
            N = [nf] * 4
        t.add_face([tuple(p) for p in P], UV, [tuple(n) for n in N])


def _perp(v):
    v = Vector(v).normalized()
    a = Vector((0, 0, 1)) if abs(v.z) < 0.9 else Vector((1, 0, 0))
    return v.cross(a).normalized()


# ---------------------------------------------------------------- pohon & semak
def pohon(api, batang, daun, jenis, x, y, h=6.0, seed=0, z0=0.0):
    """batang, daun: target (Bucket/TT). jenis: ketapang | mangga | tabebuya | palem | kamboja"""
    rnd = random.Random(seed)
    o = Vector((x, y, z0))
    if jenis == "ketapang":
        # ketapang kencana: batang lurus, cabang mendatar bertingkat seperti pagoda
        tube(api, batang, o, o + Vector((0, 0, h)), 0.11 * h / 6, 0.035, seg=8)
        n = 5
        Rmax = h * 0.42
        for i in range(n):
            zt = h * (0.38 + 0.6 * i / (n - 1))
            R = Rmax * (1 - 0.62 * i / (n - 1)) * rnd.uniform(0.9, 1.1)
            m = rnd.randint(5, 7)
            a0 = rnd.uniform(0, math.tau)
            cen = o + Vector((0, 0, zt - 0.5))
            for k in range(m):
                a = a0 + k / m * math.tau + rnd.uniform(-0.2, 0.2)
                d = Vector((math.cos(a), math.sin(a), 0.12))
                p0 = o + Vector((0, 0, zt))
                tube(api, batang, p0, p0 + d * R * 0.85, 0.028, 0.01, seg=5)
                side = _perp(d)
                up = Vector((0, 0, 1))
                # kartu mendatar (lapisan daun) + kartu miring untuk volume
                kartu(daun, p0 + d * 0.1, side, (d + up * 0.15), R * 0.95, R * 1.05, center=cen)
                tilt = (side * math.cos(0.9) + up * math.sin(0.9))
                kartu(daun, p0 + d * 0.15, tilt, (d + up * 0.25), R * 0.8, R * 0.95, center=cen)
    elif jenis in ("mangga", "tabebuya"):
        rate = 1.0 if jenis == "mangga" else 0.65
        tz = h * (0.32 if jenis == "mangga" else 0.42)
        tube(api, batang, o, o + Vector((0, 0, tz)), 0.16 * h / 6, 0.11 * h / 6, seg=9)
        cen = o + Vector((0, 0, h * 0.62))
        Rx, Rz = h * (0.4 if jenis == "mangga" else 0.36), h * 0.3
        top = o + Vector((0, 0, tz))
        for k in range(4):
            a = k / 4 * math.tau + rnd.uniform(-0.3, 0.3)
            p1 = cen + Vector((math.cos(a) * Rx * 0.55, math.sin(a) * Rx * 0.55, rnd.uniform(-0.3, 0.6)))
            tube(api, batang, top, p1, 0.08 * h / 6, 0.03, seg=6)
        N = int(80 * rate)
        for _ in range(N):
            # arah acak pada bola, condong ke atas
            zc = rnd.uniform(-0.45, 1.0)
            a = rnd.uniform(0, math.tau)
            rr = math.sqrt(max(0, 1 - zc * zc))
            dirv = Vector((rr * math.cos(a), rr * math.sin(a), zc))
            k = rnd.uniform(0.55, 1.0)
            p = cen + Vector((dirv.x * Rx * k, dirv.y * Rx * k, dirv.z * Rz * k))
            u = (dirv + Vector((0, 0, 0.7))).normalized()
            r = u.cross(Vector((rnd.uniform(-1, 1), rnd.uniform(-1, 1), rnd.uniform(-0.2, 0.2)))).normalized()
            if r.length < 0.1:
                r = _perp(u)
            sz = h * rnd.uniform(0.22, 0.3)
            kartu(daun, p - u * sz * 0.35, r, u, sz, sz, center=cen)
    elif jenis == "palem":
        # palem raja/putri: batang abu bercincin, tajuk pelepah melengkung
        tube(api, batang, o, o + Vector((0, 0, h * 0.82)), 0.16, 0.13, seg=10)
        for i in range(int(h * 2.2)):
            zz = 0.4 + i * 0.45
            if zz > h * 0.8:
                break
            tube(api, batang, o + Vector((0, 0, zz)), o + Vector((0, 0, zz + 0.04)), 0.175, 0.175, seg=10)
        crown = o + Vector((0, 0, h * 0.82))
        tube(api, batang, crown, crown + Vector((0, 0, h * 0.12)), 0.14, 0.11, seg=8)
        top = crown + Vector((0, 0, h * 0.12))
        n = 13
        for k in range(n):
            a = k / n * math.tau + rnd.uniform(-0.15, 0.15)
            lift = rnd.uniform(0.25, 0.9) if k % 3 else 1.6
            d = Vector((math.cos(a), math.sin(a), lift)).normalized()
            L = h * 0.42 * rnd.uniform(0.9, 1.1)
            kartu(daun, top, _perp(d) if abs(d.z) < 0.99 else Vector((1, 0, 0)), d, L * 0.42, L,
                  center=top - Vector((0, 0, 0.6)), droop=0.55 if lift < 1 else 0.2, segs=4)
    elif jenis == "kamboja":
        # kamboja: batang abu bercabang menggarpu, daun & bunga bergerombol di ujung ranting
        tube(api, batang, o, o + Vector((0, 0, h * 0.35)), 0.13, 0.11, seg=8)
        tips = []

        def fork(p, d, L, r, depth):
            q = p + d * L
            tube(api, batang, p, q, r, r * 0.8, seg=7)
            if depth == 0:
                tips.append((q, d))
                return
            for s in (-1, 1):
                a = s * rnd.uniform(0.35, 0.6)
                nd = (Matrix.Rotation(a, 3, _perp(d)) @ d)
                nd = (Matrix.Rotation(rnd.uniform(0, math.tau), 3, d) @ nd).normalized()
                nd.z = abs(nd.z) * 0.8 + 0.3
                fork(q, nd.normalized(), L * 0.78, r * 0.75, depth - 1)

        base = o + Vector((0, 0, h * 0.35))
        for k in range(3):
            a = k / 3 * math.tau + rnd.uniform(-0.3, 0.3)
            fork(base, Vector((math.cos(a) * 0.6, math.sin(a) * 0.6, 1)).normalized(), h * 0.22, 0.08, 2)
        cen = o + Vector((0, 0, h * 0.75))
        for q, d in tips:
            for k in range(3):
                a = k / 3 * math.tau + rnd.uniform(-0.3, 0.3)
                u = (Vector((math.cos(a), math.sin(a), 0)) * 0.7 + Vector((0, 0, 1))).normalized()
                kartu(daun, q - Vector((0, 0, 0.05)), _perp(u), u, h * 0.28, h * 0.28, center=cen)


def semak(t, x0, x1, y, H=0.8, D=0.6, seed=0, M=None):
    """pagar hidup / semak memanjang sepanjang x0..x1 pada garis y"""
    rnd = random.Random(seed)
    L = abs(x1 - x0)
    n = max(2, int(L / 0.3))
    for i in range(n):
        x = min(x0, x1) + (i + 0.5) * L / n
        a = rnd.uniform(-0.6, 0.6)
        r = Vector((math.cos(a), math.sin(a), 0))
        cen = Vector((x, y, H * 0.3))
        kartu(t, (x, y + rnd.uniform(-D / 4, D / 4), 0.0), r, (0, rnd.uniform(-0.15, 0.15), 1), D * 1.4, H * 1.15, center=cen)
    for i in range(max(1, n // 2)):
        x = min(x0, x1) + (i + 0.5) * L / max(1, n // 2)
        kartu(t, (x - 0.35, y, H * 0.85), (0, 1, 0), (1, 0, 0.18), D * 1.3, 0.75, center=(x, y, 0))


def rumpun(t, x, y, r=0.4, H=0.7, seed=0, n=5):
    """semak bulat (kartu bersilang mengelilingi sumbu vertikal)"""
    rnd = random.Random(seed)
    for k in range(n):
        a = k / n * math.pi + rnd.uniform(-0.2, 0.2)
        rr = Vector((math.cos(a), math.sin(a), 0))
        kartu(t, (x, y, 0.0), rr, (rnd.uniform(-0.1, 0.1), rnd.uniform(-0.1, 0.1), 1), r * 2.2, H, center=(x, y, -0.2))


# ---------------------------------------------------------------- kendaraan & benda kecil
def mobil(api, C, M, cat, seed=0):
    """mobil kota generik (±3,9 m), sumbu panjang di +y lokal, roda di z=0"""
    t = lambda m: C.at(M)(m)   # noqa: E731
    body, kaca = t(cat), t("Kaca_Mobil")
    L, W = 3.9, 1.68
    api.rbox(-W / 2, W / 2, -L / 2, L / 2, 0.28, 0.92, body, r=0.12, seg=2)
    api.rbox(-W / 2 + 0.1, W / 2 - 0.1, -L / 2 + 0.55, L / 2 - 1.15, 0.9, 1.5, kaca, r=0.1, seg=2)
    api.rbox(-W / 2 + 0.14, W / 2 - 0.14, -L / 2 + 0.75, L / 2 - 1.35, 1.48, 1.54, body, r=0.04, seg=1)
    for sx in (-1, 1):   # pilar
        api.box(sx * (W / 2 - 0.12) - 0.03, sx * (W / 2 - 0.12) + 0.03, L / 2 - 1.2, L / 2 - 1.12, 0.9, 1.5, body)
    blk = t("Plastik_Hitam")
    api.box(-W / 2 - 0.01, W / 2 + 0.01, L / 2 - 0.08, L / 2 + 0.02, 0.28, 0.48, blk)       # bumper depan
    api.box(-W / 2 - 0.01, W / 2 + 0.01, -L / 2 - 0.02, -L / 2 + 0.08, 0.28, 0.46, blk)
    api.box(-0.35, 0.35, L / 2 + 0.0, L / 2 + 0.03, 0.55, 0.7, blk)                           # gril
    for sx in (-1, 1):
        api.box(sx * 0.62 - 0.17, sx * 0.62 + 0.17, L / 2 - 0.02, L / 2 + 0.02, 0.66, 0.76, t("Lampu_Mobil_Depan"))
        api.box(sx * 0.66 - 0.14, sx * 0.66 + 0.14, -L / 2 - 0.02, -L / 2 + 0.02, 0.66, 0.82, t("Lampu_Mobil_Belakang"))
        api.box(sx * (W / 2 + 0.06) - 0.05, sx * (W / 2 + 0.06) + 0.05, L / 2 - 1.25, L / 2 - 1.1, 0.92, 1.02, blk)  # spion
    ban, velg = t("Karet_Ban"), t("Velg")
    for sx in (-1, 1):
        for sy in (-1, 1):
            cx, cy = sx * (W / 2 - 0.12), sy * (L / 2 - 0.72)
            Mw = Matrix.Translation((cx, cy, 0.31)) @ Matrix.Rotation(math.pi / 2, 4, "Y")
            bm = bmesh.new()
            bmesh.ops.create_cone(bm, cap_ends=True, segments=16, radius1=0.31, radius2=0.31, depth=0.2)
            api.bm_into(bm, ban, Mw)
            bm = bmesh.new()
            bmesh.ops.create_cone(bm, cap_ends=True, segments=12, radius1=0.19, radius2=0.19, depth=0.21)
            api.bm_into(bm, velg, Mw)


def motor(api, C, M, cat):
    """skuter matik generik, sumbu panjang +y lokal"""
    t = lambda m: C.at(M)(m)   # noqa: E731
    body, blk = t(cat), t("Plastik_Hitam")
    api.rbox(-0.17, 0.17, -0.55, 0.35, 0.3, 0.62, body, r=0.07)        # bodi belakang
    api.rbox(-0.15, 0.15, -0.6, 0.15, 0.62, 0.74, blk, r=0.05)          # jok
    api.rbox(-0.12, 0.12, 0.35, 0.62, 0.25, 0.42, body, r=0.04)         # dek kaki
    api.rbox(-0.2, 0.2, 0.55, 0.72, 0.35, 1.0, body, r=0.06)            # perisai depan
    tube(api, blk, (0, 0.65, 0.95), (0, 0.6, 1.1), 0.03)
    api.box(-0.33, 0.33, 0.58, 0.62, 1.06, 1.1, blk)                     # setang
    api.box(-0.08, 0.08, 0.72, 0.75, 0.85, 0.95, t("Lampu_Mobil_Depan"))
    for yy in (-0.5, 0.62):
        Mw = Matrix.Translation((0, yy, 0.2)) @ Matrix.Rotation(math.pi / 2, 4, "Y")
        bm = bmesh.new()
        bmesh.ops.create_cone(bm, cap_ends=True, segments=14, radius1=0.2, radius2=0.2, depth=0.1)
        api.bm_into(bm, t("Karet_Ban"), Mw)


def tong(api, t, x, y, mat):
    api.rbox(x - 0.25, x + 0.25, y - 0.28, y + 0.28, 0.0, 0.95, t(mat), r=0.04)
    api.rbox(x - 0.28, x + 0.28, y - 0.31, y + 0.31, 0.95, 1.02, t(mat), r=0.02)


def pot(api, t, x, y, r=0.2, h=0.35, tanaman=None, seed=0):
    api.cylinder(x, y, 0, h, r, t("Pot_Terakota"), seg=12, r2=r * 1.15)
    if tanaman:
        rumpun(t(tanaman), x, y, r * 1.6, 0.7, seed=seed, n=4)


# ---------------------------------------------------------------- rumah tetangga
def _jendela(api, t, xa, xb, za, zb, y, kusen, lit, teralis=False, panes=2):
    """jendela menempel fasad (y = muka dinding, depan = -y): kaca gelap (atau bertirai menyala), kusen, ambang"""
    api.box(xa, xb, y - 0.035, y - 0.015, za, zb, t("Kaca_Tetangga_Lampu" if lit else "Kaca_Tetangga"))
    f = 0.05
    k = t(kusen)
    api.box(xa - f, xb + f, y - 0.06, y, zb, zb + f, k)
    api.box(xa - f, xb + f, y - 0.06, y, za - f, za, k)
    api.box(xa - f, xa, y - 0.06, y, za, zb, k)
    api.box(xb, xb + f, y - 0.06, y, za, zb, k)
    for i in range(1, panes):
        xm = xa + (xb - xa) * i / panes
        api.box(xm - 0.02, xm + 0.02, y - 0.05, y, za, zb, k)
    if zb - za > 1.0:
        api.box(xa, xb, y - 0.05, y, zb - 0.4, zb - 0.36, k)     # boven (ventilasi atas)
    api.box(xa - 0.1, xb + 0.1, y - 0.1, y, za - f - 0.05, za - f, t("Beton_Lingkungan"))   # ambang
    if teralis:
        b = t("Kusen_Hitam")
        n = int((xb - xa) / 0.12)
        for i in range(1, n):
            xx = xa + (xb - xa) * i / n
            api.box(xx - 0.008, xx + 0.008, y - 0.1, y - 0.084, za, zb, b)
        for zz in (za + 0.05, (za + zb) / 2, zb - 0.05):
            api.box(xa, xb, y - 0.1, y - 0.084, zz - 0.01, zz + 0.01, b)


def _pintu(api, t, xa, xb, z0, y, kayu="Kayu_Pintu_Tetangga", kusen="Kusen_Hitam"):
    zb = z0 + 2.1
    api.box(xa, xb, y - 0.04, y - 0.01, z0, zb, t(kayu))
    k = t(kusen)
    api.box(xa - 0.06, xb + 0.06, y - 0.06, y, zb, zb + 0.06, k)
    api.box(xa - 0.06, xa, y - 0.06, y, z0, zb, k)
    api.box(xb, xb + 0.06, y - 0.06, y, z0, zb, k)
    api.box(xb - 0.12, xb - 0.08, y - 0.08, y - 0.04, z0 + 0.95, z0 + 1.15, t("Velg"))
    api.box(xa - 0.06, xb + 0.06, y - 0.06, y, zb + 0.06, zb + 0.4, t("Kaca_Tetangga"))   # kaca mati di atas pintu


def rumah(api, C, rnd, W=7.0, P=15.0, S=3.5, detail=True, satu_lantai=False, depan_bersih=False):
    """satu rumah di kavling lokal x 0..W, y 0..P, depan di y=0 menghadap -y. C: Ctx dengan matriks kavling.
    satu_lantai: dipaksa 1 lantai (tetangga persis di sebelah, agar tidak menutupi tampilan udara/dollhouse)
    depan_bersih: tanpa kanopi & pagar (kavling tepat di seberang, tempat kamera "Depan" berdiri)"""
    two = rnd.random() < 0.45 and not satu_lantai
    paint = rnd.choice(PAINTS)
    accent = rnd.choice(["Batu_Alam", "Kayu_Tetangga", "Cat_Tetangga_Gelap", "Batu_Alam"])
    kusen = rnd.choice(["Kusen_Hitam", "Kusen_Hitam", "Kusen_Putih", "Kayu_Pintu_Tetangga"])
    roof = rnd.choice(ROOFS)
    cl = rnd.random() < 0.5                      # carport di kiri (x kecil)?
    cx0, cx1 = (0.0, 3.0) if cl else (W - 3.0, W)
    gx0, gx1 = (3.0, W) if cl else (0.0, W - 3.0)
    H1 = 3.4
    wall = C(paint)
    back = P - 2.0
    y2 = S
    # ---- badan rumah
    api.box(0, W, S, back, 0, H1, wall)
    if two:
        ov = rnd.choice([0.0, 0.0, 0.8, 1.2])
        y2 = S - ov
        H2 = 6.6
        api.box(0, W, y2, S + 7.0, H1, H2, wall)
        api.box(0, W, y2, S + 7.0, H2, H2 + 0.6, wall)            # parapet atap dak
        api.box(0.15, W - 0.15, y2 + 0.15, S + 6.85, H2, H2 + 0.05, C("Dak_Beton"))
        api.box(-0.02, W + 0.02, y2 - 0.04, y2 + 0.08, H2 + 0.55, H2 + 0.65, C("Cat_Tetangga_Gelap" if paint != "Cat_Tetangga_Gelap" else "Cat_Tetangga_Putih"))
        if ov > 0:   # kolom penopang lantai atas di atas carport
            api.box(cx0 + 0.1 if cl else cx1 - 0.35, cx0 + 0.35 if cl else cx1 - 0.1, y2 + 0.05, y2 + 0.3, 0, H1, wall)
        # atap genteng bagian belakang lantai bawah
        _atap(api, C(roof), 0, W, S + 7.0, back + 0.4, H1 + 0.05)
        # toren air di atap dak
        if detail and rnd.random() < 0.8:
            tx, ty = rnd.uniform(1.0, W - 1.0), S + 5.5
            api.box(tx - 0.7, tx + 0.7, ty - 0.7, ty + 0.7, H2, H2 + 0.5, C("Tiang_Besi"))
            api.cylinder(tx, ty, H2 + 0.5, H2 + 1.75, 0.55, C(rnd.choice(["Toren_Biru", "Toren_Oranye"])), seg=16)
    else:
        PAR = 4.4
        api.box(0, W, S - 0.05, S + 0.15, H1, PAR, wall)             # dinding parapet fasad
        api.box(-0.02, W + 0.02, S - 0.1, S + 0.2, PAR, PAR + 0.08, C("Cat_Tetangga_Gelap" if paint != "Cat_Tetangga_Gelap" else "Cat_Tetangga_Putih"))
        _atap(api, C(roof), 0, W, S + 0.15, back + 0.4, H1 + 0.2)
        if detail and rnd.random() < 0.4:
            tx, ty = rnd.uniform(1.0, W - 1.0), S + 3.0
            tube(api, C("Tiang_Besi"), (tx - 0.5, ty, 3.6), (tx - 0.5, ty, 5.0), 0.04)
            tube(api, C("Tiang_Besi"), (tx + 0.5, ty, 3.6), (tx + 0.5, ty, 5.0), 0.04)
            api.box(tx - 0.65, tx + 0.65, ty - 0.6, ty + 0.6, 5.0, 5.08, C("Tiang_Besi"))
            api.cylinder(tx, ty, 5.08, 6.2, 0.5, C(rnd.choice(["Toren_Biru", "Toren_Oranye"])), seg=16)
    if not detail:
        # baris belakang (dilihat dari udara): cukup jendela & pintu sederhana
        for xa in (gx0 + 0.6, cx0 + 0.6):
            api.box(xa, xa + 1.4, S - 0.03, S, 1.0, 2.2, C("Kaca_Tetangga"))
        return
    # ---- fasad lantai bawah
    zf = 0.15
    api.box(gx0 if cl else gx0, gx1, S - 1.6, S, 0, zf, C("Beton_Lingkungan"))     # teras
    dx = gx0 + 0.45 if cl else gx1 - 1.35
    _pintu(api, C, dx, dx + 0.9, zf, S, kusen=kusen)
    lit = lambda: rnd.random() < 0.4   # noqa: E731
    wx0 = dx + 1.35 if cl else gx0 + 0.6
    wx1 = min(gx1 - 0.5, wx0 + 1.8) if cl else min(dx - 0.45, wx0 + 1.8)
    if wx1 - wx0 > 0.8:
        _jendela(api, C, wx0, wx1, 0.95, 2.2, S, kusen, lit(), teralis=rnd.random() < 0.35, panes=3)
    # jendela kecil di belakang carport
    api_x = cx0 + 0.8 if cl else cx1 - 1.8
    _jendela(api, C, api_x, api_x + 1.0, 1.0, 2.2, S, kusen, lit(), teralis=rnd.random() < 0.5)
    # lampu dinding teras
    api.box(dx - 0.25, dx - 0.13, S - 0.1, S, 2.0, 2.16, C("Lampu_Teras_Emisi"))
    # luifel beton / kanopi di atas pintu & jendela teras
    api.box(gx0, gx1, S - 0.8, S, 2.75, 2.85, C("Beton_Lingkungan"))
    # aksen fasad: pilar batu alam / kayu / warna gelap
    if two:
        # muka lantai atas (bisa menjorok di atas carport sejauh 'ov')
        ax = W - 1.4 if cl else 0.0
        api.box(ax, ax + 1.4, y2 - 0.05, y2, H1, 6.6, C(accent))
        for i in range(2):
            xa = (0.6 + i * 2.4) if cl else (1.9 + i * 2.4)
            if xa + 1.4 > W - 0.2:
                continue
            _jendela(api, C, xa, xa + 1.4, 4.3, 5.8, y2, kusen, lit(), panes=2)
        if y2 < S:   # plafon bawah bagian yang menjorok
            api.box(0, W, y2, S, H1 - 0.02, H1, C("Cat_Tetangga_Putih"))
        if rnd.random() < 0.7:   # unit AC luar di dinding atas
            axx = rnd.uniform(0.8, W - 1.6)
            api.rbox(axx, axx + 0.75, y2 - 0.3, y2 - 0.02, 3.7, 4.2, C("Kusen_Putih"), r=0.02)
    else:
        ax = gx1 - 1.0 if cl else gx0
        api.box(ax, ax + 1.0, S - 0.08, S - 0.04, 0.15, 4.4, C(accent))
        if accent == "Kayu_Tetangga":
            for i in range(9):   # kisi kayu horizontal
                api.box(ax, ax + 1.0, S - 0.12, S - 0.08, 0.5 + i * 0.42, 0.56 + i * 0.42, C("Kayu_Tetangga"))
    # ---- carport: paving + kanopi (rumah 1 lantai)
    api.box(cx0, cx1, 0.0, S, 0, 0.03, C("Paving_Tetangga"))
    if not two and rnd.random() < 0.75 and not depan_bersih:
        kan = C(rnd.choice(["Kanopi_Pasir", "Kanopi_Coklat"]))
        api.hexa([(cx0, 0.4, 2.7), (cx1, 0.4, 2.7), (cx1, S, 2.95), (cx0, S, 2.95),
                  (cx0, 0.4, 2.73), (cx1, 0.4, 2.73), (cx1, S, 2.98), (cx0, S, 2.98)], kan)
        b = C("Kusen_Hitam")
        api.box(cx0, cx1, 0.4, 0.48, 2.58, 2.7, b)
        for xx in (cx0 + 0.05, cx1 - 0.13):
            api.box(xx, xx + 0.08, 0.42, 0.5, 0.03, 2.6, b)
    # ---- taman depan
    api.box(gx0, gx1, 0.0, S - 1.6, 0, 0.04, C("Rumput_Lingkungan"))
    api.box(gx0, gx1, 0.0, 0.1, 0, 0.25, C("Beton_Lingkungan"))
    if rnd.random() < 0.6:
        semak(C("Kartu_PucukMerah"), gx0 + 0.2, gx1 - 0.2, 0.45, H=rnd.uniform(0.6, 0.9), seed=rnd.randint(0, 999))
    for k in range(rnd.randint(1, 3)):   # pot di teras
        px = gx0 + 0.4 + k * 0.5 if not cl else gx1 - 0.4 - k * 0.5
        pot(api, C, px, S - 0.35, tanaman=rnd.choice(["Kartu_PucukMerah", "Kartu_Bugenvil", "Kartu_Kamboja"]), seed=rnd.randint(0, 999))
    # ---- pagar depan
    fence = rnd.random() < 0.55 and not depan_bersih
    if fence:
        _pagar(api, C, rnd, W, cx0, cx1, gx0, gx1, paint)
    return {"two": two, "cl": cl, "cx": (cx0, cx1), "gx": (gx0, gx1), "fence": fence}


def _atap(api, t, x0, x1, ya, yb, z0, pitch=25):
    """atap pelana genteng, bubungan sejajar jalan"""
    ym = (ya + yb) / 2
    zr = z0 + math.tan(math.radians(pitch)) * (yb - ya) / 2
    TH = 0.06
    for y0, y1, za, zb in ((ya, ym, z0, zr), (ym, yb, zr, z0)):
        pts = [(x0, y0, za), (x1, y0, za), (x1, y1, zb), (x0, y1, zb)]
        api.hexa(pts + [(x, y, z + TH) for x, y, z in pts], t)


def _pagar(api, C, rnd, W, cx0, cx1, gx0, gx1, paint):
    kind = rnd.choice(["besi", "tembok", "kisi"])
    y0, y1 = 0.12, 0.18
    pil = C(rnd.choice([paint, "Batu_Alam"]))
    cl = cx0 == 0
    xb = (cx1 if cl else cx0) - 0.15          # pilar di batas carport-taman
    for xx in (0.0, xb, W - 0.3):
        api.box(xx, xx + 0.3, 0.05, 0.35, 0, 1.75, pil)
        api.box(xx - 0.02, xx + 0.32, 0.03, 0.37, 1.75, 1.82, C("Beton_Lingkungan"))
        if rnd.random() < 0.5:
            api.box(xx + 0.08, xx + 0.22, 0.13, 0.27, 1.82, 1.98, C("Lampu_Teras_Emisi"))
    b = C("Kusen_Hitam")
    # bagian taman
    a0, a1 = (xb + 0.3, W - 0.3) if cl else (0.3, xb)
    if kind == "tembok":
        api.box(a0, a1, y0, y1, 0, 0.7, C(paint))
        hb = 0.7
    else:
        hb = 0.1
        api.box(a0, a1, y0, y1, 0, 0.1, C("Beton_Lingkungan"))
    api.box(a0, a1, y0, y1, 1.48, 1.52, b)
    if kind == "kisi":
        n = int((1.48 - hb) / 0.14)
        for i in range(n):
            z = hb + 0.04 + i * 0.14
            api.box(a0, a1, y0, y1, z, z + 0.09, C("Kayu_Tetangga"))
    else:
        n = int((a1 - a0) / 0.13)
        for i in range(n + 1):
            xx = a0 + (a1 - a0) * i / max(1, n)
            api.box(xx - 0.012, xx + 0.012, y0 + 0.02, y1 - 0.02, hb, 1.5, b)
    # pintu pagar geser carport: dibiarkan terbuka (bertumpuk di depan taman)
    gw = cx1 - cx0 - 0.3
    g0 = a0 + 0.05 if cl else a1 - gw - 0.05
    yy = y0 - 0.12
    api.box(g0, g0 + gw, yy - 0.03, yy + 0.03, 0.1, 0.14, b)
    api.box(g0, g0 + gw, yy - 0.03, yy + 0.03, 1.5, 1.55, b)
    n = int(gw / 0.11)
    for i in range(n + 1):
        xx = g0 + gw * i / max(1, n)
        api.box(xx - 0.012, xx + 0.012, yy - 0.012, yy + 0.012, 0.1, 1.5, b)
    if bugenvil_ok := (rnd.random() < 0.35):
        t = C("Kartu_Bugenvil")
        for i in range(int((a1 - a0) / 0.6)):
            x = a0 + 0.3 + i * 0.6
            kartu(t, (x, 0.2, 1.4), (1, 0, 0), (0, -0.25, 1), 0.9, 0.7, center=(x, 0.5, 0.8))
            kartu(t, (x + 0.3, 0.12, 1.55), (1, 0, 0), (0, -0.6, -0.8), 0.8, 0.8, center=(x, 0.5, 2.2))
    return bugenvil_ok


# ---------------------------------------------------------------- bangunan utama lingkungan
def _teks(api, t, txt, M, size=0.5, depth=0.05):
    """teks 3D (font bawaan Blender) -> mesh"""
    import bpy
    cu = bpy.data.curves.new("txt", "FONT")
    cu.body = txt
    cu.size = size
    cu.extrude = depth
    cu.align_x = "CENTER"
    cu.align_y = "CENTER"
    ob = bpy.data.objects.new("txt", cu)
    bpy.context.scene.collection.objects.link(ob)
    dg = bpy.context.evaluated_depsgraph_get()
    me = ob.evaluated_get(dg).to_mesh()
    bm = bmesh.new()
    bm.from_mesh(me)
    ob.evaluated_get(dg).to_mesh_clear()
    bpy.data.objects.remove(ob)
    bpy.data.curves.remove(cu)
    api.bm_into(bm, t, M)


def _pju(api, C, x, y, side, idx):
    """lampu penerangan jalan umum: tiang besi galvanis 6,5 m, lengan ke arah jalan, kepala LED"""
    t = C("Tiang_Besi")
    tube(api, t, (x, y, 0), (x, y, 6.5), 0.08, 0.05, seg=10)
    api.cylinder(x, y, 0, 0.5, 0.14, C("Beton_Lingkungan"), seg=10)
    d = 1 if side == "S" else -1          # arah ke tengah jalan (-y untuk sisi selatan)
    tube(api, t, (x, y, 6.3), (x, y - d * 1.4, 6.7), 0.035, 0.03, seg=6)
    hx, hy = x, y - d * 1.55
    api.rbox(hx - 0.18, hx + 0.18, hy - 0.32, hy + 0.32, 6.62, 6.76, t, r=0.03)
    b = api.bucket(f"LINGKUNGAN_PJU_Lampu_{idx}", "Lampu_Jalan_Emisi", api.G,
                   props={"jenis": "PJU", "watt": 40})
    api.box(hx - 0.13, hx + 0.13, hy - 0.26, hy + 0.26, 6.6, 6.62, b)


def _tiang_listrik(api, C, xs, y):
    t = C("Tiang_Beton")
    tops = []
    for x in xs:
        tube(api, t, (x, y, 0), (x, y, 9.0), 0.15, 0.1, seg=10)
        api.box(x - 0.06, x + 0.06, y - 0.9, y + 0.9, 8.4, 8.52, C("Tiang_Besi"))     # palang
        for dy in (-0.75, 0.0, 0.75):
            api.cylinder(x, y + dy, 8.52, 8.62, 0.04, C("Plastik_Hitam"), seg=6)       # isolator
        tops.append(x)
    k = C("Kabel")
    xs_ext = [xs[0] - (xs[1] - xs[0])] + list(xs) + [xs[-1] + (xs[-1] - xs[-2])]
    for dy in (-0.75, 0.0, 0.75):
        for a, b in zip(xs_ext, xs_ext[1:]):
            n = 8
            pts = []
            for i in range(n + 1):
                s = i / n
                xx = a + (b - a) * s
                sag = 0.45 * 4 * s * (1 - s)
                pts.append((xx, y + dy, 8.62 - sag))
            for p, q in zip(pts, pts[1:]):
                tube(api, k, p, q, 0.012, seg=4)
    # kabel turun ke rumah-rumah (sambungan rumah)
    return tops


def _taman_bermain(api, x0, x1, ya, yb, seed=11):
    """taman lingkungan (fasum) di seberang jalan: rumput, jalur paving, ayunan, perosotan, jungkat-jungkit, bangku"""
    rnd = random.Random(seed)
    C = Ctx(api, "Taman")
    api.box(x0, x1, ya, yb, 0, 0.04, C("Rumput_Lingkungan"))
    # jalur paving melingkar
    pv = C("Paving_Tetangga")
    xm = (x0 + x1) / 2
    api.box(xm - 0.75, xm + 0.75, yb - 3.0, yb, 0.0, 0.05, pv)
    api.box(x0 + 1.5, x1 - 1.5, yb - 4.2, yb - 3.0, 0.0, 0.05, pv)
    api.box(x0 + 1.5, x0 + 2.7, ya + 1.5, yb - 3.0, 0.0, 0.05, pv)
    api.box(x1 - 2.7, x1 - 1.5, ya + 1.5, yb - 3.0, 0.0, 0.05, pv)
    api.box(x0 + 1.5, x1 - 1.5, ya + 1.5, ya + 2.7, 0.0, 0.05, pv)
    # pagar rendah hijau dengan bukaan di tengah depan
    g = C("Pagar_Hijau")
    for a0, a1 in ((x0, xm - 0.9), (xm + 0.9, x1)):
        api.box(a0, a1, yb - 0.08, yb, 0.85, 0.9, g)
        api.box(a0, a1, yb - 0.08, yb, 0.1, 0.14, g)
        for i in range(int((a1 - a0) / 0.15) + 1):
            xx = a0 + i * 0.15
            api.box(xx, xx + 0.025, yb - 0.065, yb - 0.015, 0.0, 0.9, g)
    for xx in (x0, x1 - 0.08):
        api.box(xx, xx + 0.08, ya, yb, 0.85, 0.9, g)
        api.box(xx, xx + 0.08, ya, yb, 0.1, 0.14, g)
    api.box(x0, x1, ya, ya + 0.08, 0.85, 0.9, g)
    # area bermain berpasir
    px0, px1, py0, py1 = x0 + 3.2, xm - 0.6, ya + 3.2, yb - 4.7
    api.box(px0, px1, py0, py1, 0.0, 0.06, C("Pasir"))
    api.box(px0 - 0.15, px1 + 0.15, py0 - 0.15, py0, 0, 0.18, C("Beton_Lingkungan"))
    api.box(px0 - 0.15, px1 + 0.15, py1, py1 + 0.15, 0, 0.18, C("Beton_Lingkungan"))
    api.box(px0 - 0.15, px0, py0, py1, 0, 0.18, C("Beton_Lingkungan"))
    api.box(px1, px1 + 0.15, py0, py1, 0, 0.18, C("Beton_Lingkungan"))
    # ayunan (rangka A)
    sx0, sx1, sy = px0 + 0.5, px0 + 3.3, (py0 + py1) / 2 + 0.6
    m = C("Main_Biru")
    for xx in (sx0, sx1):
        tube(api, m, (xx, sy - 0.9, 0), (xx, sy, 2.3), 0.05)
        tube(api, m, (xx, sy + 0.9, 0), (xx, sy, 2.3), 0.05)
    tube(api, C("Main_Merah"), (sx0, sy, 2.3), (sx1, sy, 2.3), 0.06)
    for k in range(2):
        xx = sx0 + (sx1 - sx0) * (k + 1) / 3
        for dx in (-0.22, 0.22):
            tube(api, C("Tiang_Besi"), (xx + dx, sy, 2.28), (xx + dx, sy, 0.48), 0.008, seg=4)
        api.box(xx - 0.26, xx + 0.26, sy - 0.12, sy + 0.12, 0.42, 0.48, C("Main_Kuning"))
    # perosotan
    zx, zy = px1 - 1.0, py0 + 0.9
    api.box(zx - 0.45, zx + 0.45, zy - 0.45, zy + 0.45, 1.45, 1.55, C("Main_Merah"))
    for dx in (-0.4, 0.4):
        for dy in (-0.4, 0.4):
            tube(api, C("Main_Kuning"), (zx + dx, zy + dy, 0), (zx + dx, zy + dy, 2.3), 0.04)
    api.hexa([(zx - 0.42, zy + 0.45, 1.5), (zx + 0.42, zy + 0.45, 1.5), (zx + 0.42, zy + 2.9, 0.25), (zx - 0.42, zy + 2.9, 0.25),
              (zx - 0.42, zy + 0.45, 1.55), (zx + 0.42, zy + 0.45, 1.55), (zx + 0.42, zy + 2.9, 0.3), (zx - 0.42, zy + 2.9, 0.3)], C("Main_Hijau"))
    for i in range(6):   # tangga
        api.box(zx - 0.4, zx + 0.4, zy - 0.45 - 0.05, zy - 0.45 + 0.05, 0.25 * i + 0.2, 0.25 * i + 0.24, C("Main_Kuning"))
    tube(api, C("Main_Biru"), (zx - 0.45, zy + 0.45, 2.3), (zx + 0.45, zy + 0.45, 2.3), 0.04)
    api.hexa([(zx - 0.55, zy - 0.55, 2.3), (zx + 0.55, zy - 0.55, 2.3), (zx + 0.55, zy + 0.55, 2.3), (zx - 0.55, zy + 0.55, 2.3),
              (zx, zy, 2.9), (zx, zy, 2.9), (zx, zy, 2.9), (zx, zy, 2.9)], C("Main_Merah"))
    # jungkat-jungkit
    jx, jy = (px0 + px1) / 2 + 0.6, py1 - 0.7
    api.box(jx - 0.12, jx + 0.12, jy - 0.15, jy + 0.15, 0, 0.45, C("Main_Merah"))
    api.hexa([(jx - 1.6, jy - 0.13, 0.25), (jx + 1.6, jy - 0.13, 0.65), (jx + 1.6, jy + 0.13, 0.65), (jx - 1.6, jy + 0.13, 0.25),
              (jx - 1.6, jy - 0.13, 0.31), (jx + 1.6, jy - 0.13, 0.71), (jx + 1.6, jy + 0.13, 0.71), (jx - 1.6, jy + 0.13, 0.31)], C("Main_Kuning"))
    # bangku taman
    for bx, by, rot in ((x1 - 4.0, yb - 5.0, 0), (x1 - 4.0, ya + 3.2, math.pi), (xm + 1.5, (ya + yb) / 2, math.pi / 2)):
        t = Ctx(api, "Taman", tr(bx, by) @ rot_z(rot))
        for dx in (-0.6, 0.6):
            api.box(dx - 0.05, dx + 0.05, -0.2, 0.2, 0, 0.42, t("Beton_Lingkungan"))
        for i in range(3):
            api.box(-0.8, 0.8, -0.22 + i * 0.15, -0.22 + i * 0.15 + 0.12, 0.42, 0.46, t("Kayu_Tetangga"))
        api.box(-0.8, 0.8, 0.22, 0.26, 0.5, 0.85, t("Kayu_Tetangga"))
    # papan nama taman
    t = C("Kusen_Hitam")
    for dx in (-0.9, 0.9):
        api.box(xm + 2.2 + dx - 0.04, xm + 2.2 + dx + 0.04, yb - 0.5, yb - 0.42, 0, 1.6, t)
    api.box(xm + 1.15, xm + 3.25, yb - 0.5, yb - 0.44, 1.05, 1.65, C("Pagar_Hijau"))
    _teks(api, C("Marka_Putih"), "TAMAN BLOK A", basis((-1, 0, 0), (0, 0, 1), (0, 1, 0), (xm + 2.2, yb - 0.425, 1.35)), size=0.26, depth=0.01)
    # pepohonan taman
    for k, (tx, ty, j, hh) in enumerate([(x0 + 3.2, yb - 1.4, "tabebuya", 5.5), (x1 - 1.0, yb - 1.2, "tabebuya", 5.0),
                                          (xm - 0.0, ya + 1.0, "ketapang", 7.0), (x0 + 1.2, ya + 1.2, "mangga", 6.5),
                                          (x1 - 1.2, ya + 1.5, "ketapang", 6.0), (x1 - 1.2, (ya + yb) / 2, "tabebuya", 4.8)]):
        pohon(api, C("Batang"), C("Kartu_" + j.capitalize()), j, tx, ty, hh, seed=seed + k)
    semak(C("Kartu_PucukMerah"), x0 + 0.4, xm - 1.2, yb - 0.5, H=0.7, seed=seed)
    semak(C("Kartu_PucukMerah"), xm + 1.2, x1 - 0.4, yb - 0.5, H=0.7, seed=seed + 1)
    # lampu taman
    for lx, ly in ((x0 + 2.1, yb - 3.6), (x1 - 2.1, ya + 2.1)):
        tube(api, C("Kusen_Hitam"), (lx, ly, 0), (lx, ly, 3.2), 0.05, 0.04)
        b = api.bucket(f"LINGKUNGAN_PJU_Lampu_Taman_{int(lx)}", "Lampu_Jalan_Emisi", api.G, props={"jenis": "lampu taman", "watt": 15})
        bm = bmesh.new()
        bmesh.ops.create_icosphere(bm, subdivisions=2, radius=0.2)
        api.bm_into(bm, b, Matrix.Translation((lx, ly, 3.35)))


def _gerobak_sayur(api, x, y, rot=0.0):
    """gerobak tukang sayur keliling + payung"""
    C = Ctx(api, "Jalan", tr(x, y) @ rot_z(rot))
    k = C("Kayu_Tetangga")
    api.box(-0.9, 0.9, -0.45, 0.45, 0.6, 0.66, k)
    api.box(-0.9, 0.9, -0.47, -0.43, 0.66, 0.9, k)
    api.box(-0.9, 0.9, 0.43, 0.47, 0.66, 0.9, k)
    api.box(-0.92, -0.88, -0.45, 0.45, 0.66, 0.9, k)
    api.box(0.88, 0.92, -0.45, 0.45, 0.66, 0.9, k)
    for dx in (-0.8, 0.8):
        for dy in (-0.38, 0.38):
            api.box(dx - 0.03, dx + 0.03, dy - 0.03, dy + 0.03, 0, 0.6, k)
    Mw = Matrix.Translation((0, 0.5, 0.3)) @ Matrix.Rotation(math.pi / 2, 4, "X")
    bm = bmesh.new()
    bmesh.ops.create_cone(bm, cap_ends=True, segments=14, radius1=0.3, radius2=0.3, depth=0.06)
    api.bm_into(bm, C("Karet_Ban"), Mw)
    tube(api, C("Tiang_Besi"), (0.9, 0, 0.75), (1.5, 0, 0.9), 0.02)
    rnd = random.Random(5)
    for i in range(46):     # tumpukan sayur & buah
        m = rnd.choice(["Sayur_Hijau", "Sayur_Hijau", "Sayur_Oranye", "Sayur_Merah"])
        bx, by = rnd.uniform(-0.8, 0.8), rnd.uniform(-0.38, 0.38)
        api.blob(bx, by, 0.72 + rnd.uniform(0, 0.08), 0.07, 0.07, 0.05, C(m), seed=i, sub=1)
    tube(api, C("Tiang_Besi"), (0, 0, 0.66), (0, 0, 2.2), 0.02)
    n = 10
    for i in range(n):   # payung bergaris
        a0, a1 = i / n * math.tau, (i + 1) / n * math.tau
        p0 = (math.cos(a0) * 1.1, math.sin(a0) * 1.1, 1.9)
        p1 = (math.cos(a1) * 1.1, math.sin(a1) * 1.1, 1.9)
        api.convex_solid([[(0, 0, 2.3), p0, p1], [(0, 0, 2.28), (p0[0], p0[1], 1.88), (p1[0], p1[1], 1.88)],
                          [p0, p1, (p1[0], p1[1], 1.88), (p0[0], p0[1], 1.88)]],
                         C("Payung_Merah" if i % 2 else "Payung_Krem"))


def _pos_satpam(api, x0, y0):
    C = Ctx(api, "Jalan", tr(x0, y0))
    api.box(0, 2.6, 0, 2.4, 0, 0.2, C("Beton_Lingkungan"))
    api.box(0, 2.6, 0.2, 2.4, 0.2, 2.8, C("Cat_Tetangga_Putih"))
    _jendela(api, C, 0.3, 2.3, 1.0, 2.1, 0.2, "Kusen_Hitam", True, panes=3)
    api.hexa([(-0.4, -0.5, 2.8), (3.0, -0.5, 2.8), (3.0, 2.8, 3.3), (-0.4, 2.8, 3.3),
              (-0.4, -0.5, 2.86), (3.0, -0.5, 2.86), (3.0, 2.8, 3.36), (-0.4, 2.8, 3.36)], C("Genteng_Coklat"))
    api.box(1.0, 1.6, 0.12, 0.2, 2.3, 2.5, C("Marka_Putih"))
    _teks(api, C("Marka_Hitam"), "POS", basis((1, 0, 0), (0, 0, 1), (0, -1, 0), (1.3, 0.105, 2.4)), size=0.16, depth=0.01)


def _gerbang(api, x, y0, y1):
    """gapura blok: dua pilar batu alam + balok nama, palang pintu merah-putih"""
    C = Ctx(api, "Jalan")
    for yy in (y0, y1):
        api.box(x - 0.4, x + 0.4, yy - 0.4, yy + 0.4, 0, 4.2, C("Batu_Alam"))
        api.box(x - 0.48, x + 0.48, yy - 0.48, yy + 0.48, 4.2, 4.35, C("Beton_Lingkungan"))
    api.box(x - 0.3, x + 0.3, y0 - 0.2, y1 + 0.2, 4.35, 5.15, C("Cat_Tetangga_Gelap"))
    ym = (y0 + y1) / 2
    _teks(api, C("Huruf_Emas"), "BLOK A", basis((0, -1, 0), (0, 0, 1), (-1, 0, 0), (x - 0.32, ym, 4.75)), size=0.55, depth=0.03)
    _teks(api, C("Huruf_Emas"), "BLOK A", basis((0, 1, 0), (0, 0, 1), (1, 0, 0), (x + 0.32, ym, 4.75)), size=0.55, depth=0.03)
    # palang (terangkat/terbuka)
    api.box(x + 0.5, x + 0.8, y0 + 0.5, y0 + 0.8, 0, 1.0, C("Kusen_Hitam"))
    for i in range(8):
        m = "Marka_Merah" if i % 2 else "Marka_Putih"
        a, b = i * 0.45, (i + 1) * 0.45
        ang = math.radians(75)
        p0 = (x + 0.65, y0 + 0.65 + math.cos(ang) * a, 1.0 + math.sin(ang) * a)
        p1 = (x + 0.65, y0 + 0.65 + math.cos(ang) * b, 1.0 + math.sin(ang) * b)
        tube(api, C(m), p0, p1, 0.05, seg=6)


# ---------------------------------------------------------------- utama
def bangun(api, lebar=7.0, panjang=15.0):
    """membangun seluruh lingkungan. api: namespace fungsi pembangun dari build script."""
    rnd = random.Random(2026)
    W, P = lebar, panjang
    # tanah luas (rumput) + jalan
    api.box(-50, 50, -40, 32, -0.06, -0.01, api.bucket("LINGKUNGAN_Tanah", "Rumput_Lingkungan", api.G))
    XW, XE = -24.5, 35.0                                         # gerbang barat, tembok timur
    api.box(-50, XE, Y_JALAN0, Y_JALAN1, -0.01, 0.01, api.bucket("LINGKUNGAN_Jalan", "Aspal_Lingkungan", api.G))
    # saluran tertutup (plat beton + kisi besi) di kedua sisi jalan
    tro = api.bucket("LINGKUNGAN_Trotoar_Saluran", "Beton_Lingkungan", api.G)
    J = Ctx(api, "Jalan")
    for ya, yb in ((Y_JALAN1, 0.0), (Y_SEBERANG, Y_JALAN0)):
        api.box(-50, XE, ya, yb, -0.01, 0.08, tro)
        x = -49.0
        while x < XE - 1:
            api.box(x, x + 0.6, ya + 0.08, yb - 0.08, 0.08, 0.085, J("Kusen_Hitam"))    # kisi saluran
            x += 6.0
    # polisi tidur
    for xs in (-12.0, 20.0):
        for i in range(10):
            ya = Y_JALAN0 + i * (Y_JALAN1 - Y_JALAN0) / 10
            yb = Y_JALAN0 + (i + 1) * (Y_JALAN1 - Y_JALAN0) / 10
            api.prism_y([(xs - 0.3, 0.01), (xs + 0.3, 0.01), (xs + 0.12, 0.09), (xs - 0.12, 0.09)], ya, yb,
                        J("Marka_Kuning" if i % 2 else "Marka_Hitam"))
    # tutup manhole
    for mx in (-30.0, 8.5, 27.0):
        api.cylinder(mx, -3.7, 0.0, 0.018, 0.33, J("Kusen_Hitam"), seg=18)

    # ---- deret selatan (sederet dengan rumah yang dipamerkan)
    lots_s = [i * W for i in range(-3, 5) if i != 0]
    for x0 in lots_s:
        samping = x0 in (-W, W)
        C = Ctx(api, "TetanggaSamping" if samping else "Rumah", tr(x0, 0))
        info = rumah(api, C, rnd, W, P, detail=True, satu_lantai=samping)
        _isi_kavling(api, C, rnd, info, W, x0)
    # ---- deret seberang jalan (menghadap rumah), satu kavling ganda jadi taman bermain
    lots_n = [j * W - W / 2 for j in range(-3, 5)]
    park = (W / 2, W / 2 + 2 * W)
    for x0 in lots_n:
        if park[0] <= x0 < park[1]:
            continue
        C = Ctx(api, "Rumah", tr(x0 + W, Y_SEBERANG) @ rot_z(math.pi))
        info = rumah(api, C, rnd, W, P, detail=True, depan_bersih=abs(x0 + W / 2) < 1)
        # kavling tepat di seberang: tanpa pohon depan (tidak menghalangi kamera "Depan")
        _isi_kavling(api, C, rnd, info, W, x0, pohon_depan=abs(x0 + W / 2) > 1)
    _taman_bermain(api, park[0], park[1], Y_SEBERANG - P, Y_SEBERANG)
    _gerobak_sayur(api, park[1] + 1.2, Y_SEBERANG + 0.8, rot=0.06)
    # ---- ujung barat: pos satpam & gapura blok. Satu blok dikelilingi tembok (fokus ke satu jalan)
    T = Ctx(api, "Jalan")
    _gerbang(api, XW, Y_SEBERANG + 0.1, -0.1)
    _pos_satpam(api, XW + 0.3, 0.4)
    yb_s, yb_n = P, Y_SEBERANG - P                      # batas belakang kavling deret selatan / seberang
    tw = T("Cat_Tetangga_Krem")
    for y0, y1 in ((0.0, yb_s), (yb_n, Y_SEBERANG)):
        api.box(XW - 0.2, XW, y0, y1, 0, 2.2, tw)
        api.box(XE, XE + 0.2, y0, y1, 0, 2.2, tw)
    api.box(XE, XE + 0.2, Y_SEBERANG, 0.0, 0, 2.2, tw)
    api.box(XW - 0.2, XE + 0.2, yb_s, yb_s + 0.2, 0, 2.2, tw)       # tembok belakang
    api.box(XW - 0.2, XE + 0.2, yb_n - 0.2, yb_n, 0, 2.2, tw)
    for y in (4.5, 11.0):
        pohon(api, T("Batang"), T("Kartu_Palem"), "palem", XW + 2.0, y, 7.0, seed=int(y))
    # ---- utilitas: PJU berselang-seling, tiang listrik + kabel di sisi seberang
    idx = 0
    for x in range(-14, int(XE) - 1, 14):
        _pju(api, T, float(x), -0.22, "S", idx)
        idx += 1
    for x in range(-21, int(XE) - 1, 14):
        _pju(api, T, float(x), Y_SEBERANG + 0.22, "N", idx)
        idx += 1
    _tiang_listrik(api, T, [-20.0, 0.5, 21.0], Y_SEBERANG + 0.25)


def _isi_kavling(api, C, rnd, info, W, x0, pohon_depan=True):
    """kendaraan, tong sampah, pohon depan untuk satu kavling"""
    cx0, cx1 = info["cx"]
    gx0, gx1 = info["gx"]
    mid = (cx0 + cx1) / 2
    r = rnd.random()
    if r < 0.5:
        mobil(api, C, tr(mid, 1.55) @ rot_z(math.pi if rnd.random() < 0.5 else 0), rnd.choice(CARS))
    elif r < 0.8:
        motor(api, C, tr(mid + rnd.uniform(-0.6, 0.6), 2.4) @ rot_z(rnd.uniform(-0.3, 0.3)), rnd.choice(["Cat_Mobil_Hitam", "Cat_Mobil_Merah", "Cat_Mobil_Putih", "Cat_Mobil_Biru"]))
    tong(api, C, gx1 - 0.45 if gx0 > 0 else gx0 + 0.45, -0.2, rnd.choice(["Tong_Hijau", "Tong_Oranye", "Tong_Hijau"]))
    t = rnd.random()
    if t < 0.75 and pohon_depan:
        j = rnd.choice(["ketapang", "ketapang", "ketapang", "mangga", "mangga", "palem", "tabebuya"])
        tx = gx0 + 1.0 if gx0 > 0 else gx1 - 1.0
        h = {"ketapang": 5.5, "mangga": 5.5, "palem": 5.0, "tabebuya": 4.6}[j] * rnd.uniform(0.85, 1.15)
        pohon(api, C("Batang"), C("Kartu_" + j.capitalize()), j, tx, 1.0, h, seed=rnd.randint(0, 9999))
