"""
Victoria Dream Home — generator model 3D Rumah A (Blender / bpy).

Jalankan:
    blender --background --python build_rumahA.py -- <folder_proyek> <folder_output>
atau (dengan modul bpy):
    python build_rumahA.py <folder_proyek> <folder_output>

Hasil:
    rumahA_v01.blend  (tekstur di-pack, bisa langsung dibuka & diedit di Blender)
    rumahA_v01.glb    (siap di-load Three.js GLTFLoader)

Semua ukuran berasal dari layout_rumahA.py (DATA DUMMY).
"""
import math
import os
import sys

import bpy  # bpy harus di-import sebelum bmesh/mathutils
import bmesh
from mathutils import Matrix, Vector

argv = sys.argv[sys.argv.index("--") + 1:] if "--" in sys.argv else sys.argv[1:]
PROJ = os.path.abspath(argv[0] if len(argv) > 0 else ".")
OUT = os.path.abspath(argv[1] if len(argv) > 1 else PROJ)
sys.path.insert(0, PROJ)
import layout_rumahA as L  # noqa: E402

TEX = os.path.join(PROJ, "textures")
T = L.TEBAL_DINDING
PEIL = L.PEIL_LANTAI
H = L.TINGGI_DINDING
Z_PLAFON = PEIL + L.TINGGI_PLAFON
TAN = math.tan(math.radians(L.KEMIRINGAN_ATAP))
Y_RIDGE = (L.BANGUNAN["y0"] + L.BANGUNAN["y1"]) / 2          # 9.25
Z_RIDGE = H + (L.BANGUNAN["y1"] - Y_RIDGE) * TAN              # ~6.08


def z_atap(y):
    """tinggi bidang bawah atap genteng pada posisi y"""
    return Z_RIDGE - abs(y - Y_RIDGE) * TAN


# ---------------------------------------------------------------- scene reset
bpy.ops.wm.read_factory_settings(use_empty=True)
scene = bpy.context.scene
scene.unit_settings.system = "METRIC"
scene.unit_settings.scale_length = 1.0


def srgb(h):
    """hex sRGB -> RGBA linear (Blender bekerja di ruang warna linear)"""
    h = h.lstrip("#")
    c = [int(h[i:i + 2], 16) / 255 for i in (0, 2, 4)]
    lin = [x / 12.92 if x <= 0.04045 else ((x + 0.055) / 1.055) ** 2.4 for x in c]
    return (*lin, 1.0)


# ---------------------------------------------------------------- materials
# key: (warna_hex, roughness, metallic, tekstur, periode_uv_m, kuat_normal, alpha)
MAT_SPEC = {
    "Cat_Dinding_Dalam": ("#EEE8D6", 0.88, 0.0, "plester", 1.0, 0.5, 1),
    "Cat_Dinding_Luar":  ("#F3F2EE", 0.88, 0.0, "plester", 1.0, 0.5, 1),
    "Keramik40_Putih":   ("#FFFFFF", 0.12, 0.0, "keramik40_putih", 0.8, 0.6, 1),
    "Keramik20_Abu":     ("#FFFFFF", 0.35, 0.0, "keramik20_abu", 0.4, 0.6, 1),
    "Keramik_Dinding_KM": ("#FFFFFF", 0.10, 0.0, "keramik_dinding_km", 0.5, 0.4, 1),
    "Plafon":            ("#F7F7F5", 0.9, 0.0, "plester", 1.5, 0.3, 1),
    "Paving_Carport":    ("#FFFFFF", 0.8, 0.0, "paving_carport", 0.9, 1.0, 1),
    "Rumput":            ("#FFFFFF", 0.95, 0.0, "rumput", 2.0, 0.8, 1),
    "Tanah":             ("#FFFFFF", 0.95, 0.0, "tanah", 2.0, 0.8, 1),
    "Beton":             ("#FFFFFF", 0.85, 0.0, "beton", 1.0, 0.5, 1),
    "Aspal":             ("#FFFFFF", 0.9, 0.0, "aspal", 4.0, 0.5, 1),
    "Kayu_Pintu":        ("#FFFFFF", 0.45, 0.0, "kayu_pintu", 1.0, 0.4, 1),
    "Kayu_Louver":       ("#FFFFFF", 0.6, 0.0, "kayu_louver", 1.0, 0.6, 1),
    "Genteng":           ("#FFFFFF", 0.7, 0.0, "genteng", 1.0, 1.0, 1),
    "Atap_Metal":        ("#FFFFFF", 0.45, 0.6, "atap_metal", 0.5, 1.0, 1),
    "Kusen_Aluminium":   ("#ECECEA", 0.35, 0.4, None, 1.0, 0, 1),
    "Kaca":              ("#BFD9DE", 0.05, 0.0, None, 1.0, 0, 0.22),
    "Besi_Hitam":        ("#1C1C1C", 0.5, 0.7, None, 1.0, 0, 1),
    "Kabinet_HPL":       ("#E7DFCF", 0.5, 0.0, None, 1.0, 0, 1),
    "Countertop_Granit": ("#2B2B2D", 0.25, 0.0, None, 1.0, 0, 1),
    "Stainless":         ("#B9BBBD", 0.25, 1.0, None, 1.0, 0, 1),
    "Kaca_Hitam":        ("#101010", 0.1, 0.0, None, 1.0, 0, 1),
    "Sanitair_Putih":    ("#FAFAFA", 0.08, 0.0, None, 1.0, 0, 1),
    "Plastik_Putih":     ("#F2F2F0", 0.4, 0.0, None, 1.0, 0, 1),
    "Kain_Oranye":       ("#C8692E", 0.9, 0.0, None, 1.0, 0, 1),
    "Daun":              ("#3F6B2A", 0.8, 0.0, None, 1.0, 0, 1),
    "Daun_Tua":          ("#2E5320", 0.8, 0.0, None, 1.0, 0, 1),
    "Batang":            ("#5A4632", 0.9, 0.0, None, 1.0, 0, 1),
    "Tetangga":          ("#DAD7D0", 0.9, 0.0, "plester", 1.0, 0.5, 1),
    "Plint_Keramik":     ("#F2F0EB", 0.14, 0.0, None, 1.0, 0, 1),
    "Ambang_Marmer":     ("#DCD8CF", 0.25, 0.0, None, 1.0, 0, 1),
    "Kain_Gorden":       ("#E4DCCB", 0.95, 0.0, "linen", 0.25, 0.6, 1),
    "Kain_Jok":          ("#B4683A", 0.9, 0.0, "linen", 0.2, 0.8, 1),
    "Lampu_Emisi":       ("#FFF4E0", 0.4, 0.0, None, 1.0, 0, 1),
    "Kap_Lampu":         ("#232325", 0.45, 0.6, None, 1.0, 0, 1),
    "Pintu_Kabinet":     ("#EDE7DA", 0.42, 0.0, None, 1.0, 0, 1),
    "Plint_Dapur":       ("#2A2A2A", 0.6, 0.0, None, 1.0, 0, 1),
    "Atap_Tetangga":     ("#B9A99F", 0.8, 0.0, "genteng", 1.0, 1.0, 1),
}
_mats = {}

import lingkungan_perumahan as LP  # noqa: E402  (lingkungan perumahan bersama untuk Rumah A/B/C)
MAT_SPEC.update(LP.MAT)


TEX_SCAN = os.path.join(PROJ, "textures_pbr")
SCAN_INFO = {}


# material lain yang meminjam tekstur scan (warna tetap dari tabel MAT_SPEC)
SCAN_ALIAS = {"Tetangga": "Cat_Dinding_Luar", "Atap_Tetangga": "Genteng"}
SCAN_ALIAS.update(LP.ALIAS)


def scan_set(key):
    """tekstur scan CC0 untuk kunci material ini (hasil siapkan_tekstur_scan.py), atau None"""
    d = os.path.join(TEX_SCAN, SCAN_ALIAS.get(key, key))
    if not os.path.exists(os.path.join(d, "albedo.jpg")):
        return None
    import json
    info = json.load(open(os.path.join(d, "info.json"))) if os.path.exists(os.path.join(d, "info.json")) else {}
    SCAN_INFO[key] = info
    maps = {m: os.path.join(d, m + ".jpg") for m in ("albedo", "normal", "rough", "ao")}
    if key in LP.MAT:
        # material lingkungan dilihat dari jauh -> versi 512 px (file lingkungan jauh lebih ringan)
        from PIL import Image
        for m, f in list(maps.items()):
            lo = f[:-4] + "_512.jpg"
            if os.path.exists(f) and (not os.path.exists(lo) or os.path.getmtime(lo) < os.path.getmtime(f)):
                Image.open(f).resize((512, 512), Image.LANCZOS).save(lo, quality=86)
            maps[m] = lo
    return maps, info.get("lebar_m", 1.0)


def _img(nt, path, x, y, color=True):
    n = nt.nodes.new("ShaderNodeTexImage")
    n.image = bpy.data.images.load(path, check_existing=True)
    if not color:
        n.image.colorspace_settings.name = "Non-Color"
    n.location = (x, y)
    return n


def _gltf_output_group():
    """node group 'glTF Material Output' -> dipakai exporter untuk occlusionTexture"""
    g = bpy.data.node_groups.get("glTF Material Output")
    if g:
        return g
    g = bpy.data.node_groups.new("glTF Material Output", "ShaderNodeTree")
    try:
        g.interface.new_socket("Occlusion", in_out="INPUT", socket_type="NodeSocketFloat")
    except AttributeError:
        g.inputs.new("NodeSocketFloat", "Occlusion")
    g.nodes.new("NodeGroupInput")
    return g


def material(name, key=None):
    """buat/ambil material. name = nama material di glTF (unik per objek SWAP)."""
    if name in _mats:
        return _mats[name]
    key = key or name
    col, rough, metal, tex, period, nstr, alpha = MAT_SPEC[key]
    m = bpy.data.materials.new("MAT_" + name)
    m.use_nodes = True
    nt = m.node_tree
    bsdf = nt.nodes["Principled BSDF"]
    bsdf.inputs["Base Color"].default_value = srgb(col)
    bsdf.inputs["Roughness"].default_value = rough
    bsdf.inputs["Metallic"].default_value = metal
    maps, src = None, "warna"
    if tex and tex.startswith("kartu:"):
        # kartu daun: tekstur RGBA, bagian transparan dibuang (alpha clip -> glTF alphaMode MASK)
        ci = _img(nt, os.path.join(TEX, "daun_" + tex[6:] + ".png"), -800, 300)
        nt.links.new(ci.outputs["Color"], bsdf.inputs["Base Color"])
        gt = nt.nodes.new("ShaderNodeMath")
        gt.operation = "GREATER_THAN"
        gt.inputs[1].default_value = 0.5
        gt.location = (-400, 0)
        nt.links.new(ci.outputs["Alpha"], gt.inputs[0])
        nt.links.new(gt.outputs[0], bsdf.inputs["Alpha"])
        try:
            m.surface_render_method = "DITHERED"
        except Exception:
            m.blend_method = "CLIP"
        m.use_backface_culling = False
        m.diffuse_color = srgb(col)
        _mats[name] = m
        m["periode_uv"] = 1.0
        m["sumber_tekstur"] = "prosedural (kartu daun)"
        return m
    sc = scan_set(key)
    if sc:
        maps, period = sc
        src = "scan"
        nstr = 1.0
    elif tex:
        maps = {"albedo": os.path.join(TEX, tex + "_albedo.jpg"), "normal": os.path.join(TEX, tex + "_normal.jpg"),
                "rough": os.path.join(TEX, tex + "_rough.jpg"), "ao": os.path.join(TEX, tex + "_ao.jpg")}
        src = "prosedural"
    if maps:
        ci = _img(nt, maps["albedo"], -800, 300)
        if col.upper() != "#FFFFFF":
            # warna cat x peta detail -> exporter menulis baseColorFactor + baseColorTexture
            mix = nt.nodes.new("ShaderNodeMix")
            mix.data_type = "RGBA"
            mix.blend_type = "MULTIPLY"
            mix.inputs[0].default_value = 1.0
            mix.location = (-400, 300)
            nt.links.new(ci.outputs["Color"], mix.inputs[6])
            mix.inputs[7].default_value = srgb(col)
            nt.links.new(mix.outputs[2], bsdf.inputs["Base Color"])
        else:
            nt.links.new(ci.outputs["Color"], bsdf.inputs["Base Color"])
        if os.path.exists(maps["normal"]) and nstr:
            nn = _img(nt, maps["normal"], -800, -250, color=False)
            nm = nt.nodes.new("ShaderNodeNormalMap")
            nm.inputs["Strength"].default_value = nstr
            nm.location = (-400, -250)
            nt.links.new(nn.outputs["Color"], nm.inputs["Color"])
            nt.links.new(nm.outputs["Normal"], bsdf.inputs["Normal"])
        if os.path.exists(maps["rough"]):
            rn = _img(nt, maps["rough"], -800, 0, color=False)
            nt.links.new(rn.outputs["Color"], bsdf.inputs["Roughness"])
        if os.path.exists(maps["ao"]):
            an = _img(nt, maps["ao"], -800, -550, color=False)
            sep = nt.nodes.new("ShaderNodeSeparateColor")
            sep.location = (-500, -550)
            nt.links.new(an.outputs["Color"], sep.inputs["Color"])
            gn = nt.nodes.new("ShaderNodeGroup")
            gn.node_tree = _gltf_output_group()
            gn.location = (-200, -550)
            nt.links.new(sep.outputs["Red"], gn.inputs["Occlusion"])
    if alpha < 1:
        bsdf.inputs["Alpha"].default_value = alpha
        try:
            m.surface_render_method = "BLENDED"
        except Exception:
            m.blend_method = "BLEND"
    m.diffuse_color = srgb(col)
    _mats[name] = m
    m["periode_uv"] = period
    m["sumber_tekstur"] = src
    return m


def period_of(matname):
    return _mats[matname]["periode_uv"]


# ---------------------------------------------------------------- mesh builder
class Bucket:
    def __init__(self, name, matname, group, matkey=None, props=None):
        self.name, self.matname, self.group = name, matname, group
        material(matname, matkey)
        self.verts, self.faces, self.uvs = [], [], []
        self.vn, self.custom_normals = [], False
        self.props = props or {}

    def add_face(self, pts, uvs=None, nrms=None):
        """uvs: UV eksplisit per titik (mis. kartu daun 0..1); default proyeksi dunia per periode material.
        nrms: normal per titik (kartu daun: normal mengarah keluar dari pusat tajuk -> bayangan tajuk halus)"""
        n = (Vector(pts[1]) - Vector(pts[0])).cross(Vector(pts[2]) - Vector(pts[1]))
        if n.length < 1e-9 and len(pts) > 3:
            n = (Vector(pts[2]) - Vector(pts[0])).cross(Vector(pts[3]) - Vector(pts[0]))
        n.normalize()
        p = period_of(self.matname)
        ax = max(range(3), key=lambda i: abs(n[i]))
        base = len(self.verts)
        for i, q in enumerate(pts):
            self.verts.append(tuple(q))
            if uvs is not None:
                self.uvs.append(tuple(uvs[i]))
            else:
                if ax == 2:
                    u, v = q[0], q[1]
                elif ax == 0:
                    u, v = q[1], q[2]
                else:
                    u, v = q[0], q[2]
                self.uvs.append((u / p, v / p))
            self.vn.append(tuple(nrms[i]) if nrms is not None else tuple(n))
        if nrms is not None:
            self.custom_normals = True
        self.faces.append(list(range(base, base + len(pts))))


BUCKETS = {}
GROUPS = {}


def bucket(name, matname, group, matkey=None, props=None):
    if name not in BUCKETS:
        BUCKETS[name] = Bucket(name, matname, group, matkey, props)
    return BUCKETS[name]


def convex_solid(faces, target):
    """faces: list of polygon point lists. Orientasi otomatis keluar dari centroid.
    target: Bucket, atau fungsi(center, normal) -> Bucket"""
    allp = [Vector(p) for f in faces for p in f]
    cen = sum(allp, Vector()) / len(allp)
    for f in faces:
        fv = [Vector(p) for p in f]
        n = (fv[1] - fv[0]).cross(fv[2] - fv[1])
        if n.length < 1e-12:
            continue
        fc = sum(fv, Vector()) / len(fv)
        if n.dot(fc - cen) < 0:
            f = list(reversed(f))
            n = -n
        n.normalize()
        b = target(fc, n) if callable(target) else target
        if b is not None:
            b.add_face([tuple(p) for p in f])


def hexa(b, target):
    """b: 8 titik (4 bawah CCW, 4 atas CCW)"""
    b0, b1, b2, b3, t0, t1, t2, t3 = b
    faces = [[b0, b1, b2, b3], [t0, t1, t2, t3], [b0, b1, t1, t0],
             [b1, b2, t2, t1], [b2, b3, t3, t2], [b3, b0, t0, t3]]
    convex_solid(faces, target)


def box(x0, x1, y0, y1, z0, z1, target):
    if x1 - x0 < 1e-6 or y1 - y0 < 1e-6 or z1 - z0 < 1e-6:
        return
    hexa([(x0, y0, z0), (x1, y0, z0), (x1, y1, z0), (x0, y1, z0),
          (x0, y0, z1), (x1, y0, z1), (x1, y1, z1), (x0, y1, z1)], target)


def prism_x(poly_yz, xa, xb, target):
    """poligon cembung di bidang Y-Z, diekstrusi dari x=xa ke x=xb"""
    a = [(xa, y, z) for y, z in poly_yz]
    b = [(xb, y, z) for y, z in poly_yz]
    faces = [a, b] + [[a[i], a[(i + 1) % len(a)], b[(i + 1) % len(a)], b[i]] for i in range(len(a))]
    convex_solid(faces, target)


def prism_y(poly_xz, ya, yb, target):
    a = [(x, ya, z) for x, z in poly_xz]
    b = [(x, yb, z) for x, z in poly_xz]
    faces = [a, b] + [[a[i], a[(i + 1) % len(a)], b[(i + 1) % len(a)], b[i]] for i in range(len(a))]
    convex_solid(faces, target)


def bm_into(bm, target, matrix=Matrix.Identity(4)):
    for f in bm.faces:
        pts = [tuple(matrix @ v.co) for v in f.verts]
        b = target
        b.add_face(pts)
    bm.free()


def cylinder(cx, cy, z0, z1, r, target, seg=10, r2=None):
    bm = bmesh.new()
    bmesh.ops.create_cone(bm, cap_ends=True, segments=seg, radius1=r, radius2=r2 if r2 is not None else r,
                          depth=z1 - z0)
    bm_into(bm, target, Matrix.Translation((cx, cy, (z0 + z1) / 2)))


def rbox(x0, x1, y0, y1, z0, z1, target, r=0.01, seg=2):
    """kotak dengan tepi tumpul (bevel) -> pantulan cahaya di tepi seperti perabot asli"""
    bm = bmesh.new()
    bmesh.ops.create_cube(bm, size=1.0)
    for v in bm.verts:
        v.co = Vector(((x0 + x1) / 2 + v.co.x * (x1 - x0), (y0 + y1) / 2 + v.co.y * (y1 - y0), (z0 + z1) / 2 + v.co.z * (z1 - z0)))
    r = min(r, (x1 - x0) / 2.2, (y1 - y0) / 2.2, (z1 - z0) / 2.2)
    bmesh.ops.bevel(bm, geom=list(bm.edges), offset=r, segments=seg, affect="EDGES", profile=0.5)
    bm_into(bm, target)


def blob(cx, cy, cz, rx, ry, rz, target, seed=0, sub=2):
    import random
    rnd = random.Random(seed)
    bm = bmesh.new()
    bmesh.ops.create_icosphere(bm, subdivisions=sub, radius=1.0)
    for v in bm.verts:
        k = 1 + rnd.uniform(-0.12, 0.12)
        v.co = Vector((v.co.x * rx * k, v.co.y * ry * k, v.co.z * rz * k))
    bm_into(bm, target, Matrix.Translation((cx, cy, cz)))


# ---------------------------------------------------------------- helpers ruang
def room_at(x, y):
    for r in L.RUANG:
        if r[2] - 1e-6 <= x <= r[3] + 1e-6 and r[4] - 1e-6 <= y <= r[5] + 1e-6:
            return r
    return None


ROOM = {r[0]: r for r in L.RUANG}


def wall_bucket(kode):
    if kode == "KamarMandi":
        return bucket("SWAP_Dinding_KamarMandi", "Dinding_KamarMandi", "GRP_Struktur",
                      "Keramik_Dinding_KM", {"ruang": ROOM[kode][1], "bisa_diganti": "dinding"})
    return bucket(f"SWAP_Dinding_{kode}", f"Dinding_{kode}", "GRP_Struktur", "Cat_Dinding_Dalam",
                  {"ruang": ROOM[kode][1], "bisa_diganti": "dinding"})


B_LUAR = bucket("SWAP_Dinding_Luar", "Dinding_Luar", "GRP_Struktur", "Cat_Dinding_Luar",
                {"ruang": "Eksterior", "bisa_diganti": "cat fasad"})


def classify_wall(c, n):
    """tentukan sisi dinding masuk ke ruang mana (untuk material per ruang)"""
    if abs(n.z) > 0.5:
        return B_LUAR
    p = c + n * 0.12
    r = room_at(p.x, p.y)
    inside_building = L.BANGUNAN["y0"] + T * 0.5 < p.y < L.BANGUNAN["y1"] and 0 < p.x < 7
    if r and r[6] == "dalam" and inside_building and c.z < H + 0.01:
        return wall_bucket(r[0])
    return B_LUAR


# ---------------------------------------------------------------- 1. lantai
for r in L.RUANG:
    kode, nama, x0, x1, y0, y1, jenis = r
    props = {"ruang": nama, "luas_m2": L.luas(r), "jenis": jenis}
    if jenis == "dalam":
        mk = "Keramik20_Abu" if kode == "KamarMandi" else "Keramik40_Putih"
        b = bucket(f"SWAP_Lantai_{kode}", f"Lantai_{kode}", "GRP_Lantai", mk,
                   {**props, "bisa_diganti": "lantai"})
        box(x0, x1, y0, y1, 0, PEIL, b)
    elif kode == "TamanDalam":
        box(x0, x1, y0, y1, 0, 0.06, bucket("LUAR_TamanDalam_Rumput", "Rumput", "GRP_Luar", props=props))
    else:  # area cuci: lantai beton/keramik kasar
        box(x0, x1, y0, y1, 0, PEIL - 0.03, bucket("LUAR_AreaCuci_Lantai", "Beton", "GRP_Luar", props=props))

# ---------------------------------------------------------------- 2. dinding
B_KUSEN = bucket("KUSEN_Aluminium", "Kusen_Aluminium", "GRP_Bukaan")
B_KACA = bucket("KACA", "Kaca", "GRP_Bukaan")
B_TERALIS = bucket("TERALIS", "Besi_Hitam", "GRP_Bukaan")
DOORS = []  # (nama, hinge(x,y), lebar, tinggi, rot_tertutup, sudut_buka)


def wall_pieces(name, ori, pos, a0, a1, bukaan, top):
    """pecah dinding menjadi balok-balok di sekitar bukaan"""
    # dinding panjang (mis. dinding batas kavling) melewati beberapa ruang: dipotong di setiap
    # batas ruang agar tiap sisi dinding mendapat material ruang yang benar (bukan ruang di tengahnya)
    ia, ib = (2, 3) if ori == "x" else (4, 5)
    batas = sorted({r[ia] for r in L.RUANG} | {r[ib] for r in L.RUANG})

    def put(s0, s1, z0, z1, target=classify_wall):
        cuts = [s0] + [b for b in batas if s0 + 1e-3 < b < s1 - 1e-3] + [s1]
        for u0, u1 in zip(cuts, cuts[1:]):
            if ori == "x":
                box(u0, u1, pos - T / 2, pos + T / 2, z0, z1, target)
            else:
                box(pos - T / 2, pos + T / 2, u0, u1, z0, z1, target)

    cur = a0
    for jenis, b0, b1, amb, kep in sorted(bukaan, key=lambda b: b[1]):
        put(cur, b0, 0, top)
        z_amb, z_kep = PEIL + amb, PEIL + kep
        if jenis in ("pintu_kayu", "pintu_geser_kaca", "bukaan"):
            pass  # lantai kedua ruang bertemu di as dinding, jadi ambang sudah tertutup lantai
        else:
            put(b0, b1, 0, z_amb)
        put(b0, b1, z_kep, top)
        isi_bukaan(name, ori, pos, jenis, b0, b1, z_amb, z_kep)
        cur = b1
    put(cur, a1, 0, top)


def frame_rect(ori, pos, b0, b1, z0, z1, depth=0.06, prof=0.045, offset=0.0, bottom=True):
    """kusen persegi di dalam lubang"""
    def bx(s0, s1, za, zb):
        if ori == "x":
            box(s0, s1, pos + offset - depth / 2, pos + offset + depth / 2, za, zb, B_KUSEN)
        else:
            box(pos + offset - depth / 2, pos + offset + depth / 2, s0, s1, za, zb, B_KUSEN)
    # potongan horizontal dipasang di antara tiang (tidak saling tumpang -> tanpa artefak z-fighting)
    bx(b0, b0 + prof, z0, z1)
    bx(b1 - prof, b1, z0, z1)
    bx(b0 + prof, b1 - prof, z1 - prof, z1)
    if bottom:
        bx(b0 + prof, b1 - prof, z0, z0 + prof)


def pane(ori, pos, s0, s1, z0, z1, offset=0.0, th=0.008, target=None):
    target = target or B_KACA
    if ori == "x":
        box(s0, s1, pos + offset - th / 2, pos + offset + th / 2, z0, z1, target)
    else:
        box(pos + offset - th / 2, pos + offset + th / 2, s0, s1, z0, z1, target)


def mullion(ori, pos, s, z0, z1, prof=0.04, depth=0.06, offset=0.0):
    if ori == "x":
        box(s - prof / 2, s + prof / 2, pos + offset - depth / 2, pos + offset + depth / 2, z0, z1, B_KUSEN)
    else:
        box(pos + offset - depth / 2, pos + offset + depth / 2, s - prof / 2, s + prof / 2, z0, z1, B_KUSEN)


def transom(ori, pos, b0, b1, z, prof=0.04, depth=0.06):
    if ori == "x":
        box(b0, b1, pos - depth / 2, pos + depth / 2, z - prof / 2, z + prof / 2, B_KUSEN)
    else:
        box(pos - depth / 2, pos + depth / 2, b0, b1, z - prof / 2, z + prof / 2, B_KUSEN)


def isi_bukaan(wname, ori, pos, jenis, b0, b1, z0, z1):
    w = b1 - b0
    if jenis in ("jendela", "partisi_kaca", "ventilasi"):
        frame_rect(ori, pos, b0, b1, z0, z1)
        pane(ori, pos, b0 + 0.04, b1 - 0.04, z0 + 0.04, z1 - 0.04)
        if jenis != "ventilasi":
            zt = z1 - 0.38  # boven / jendela atas seperti di foto
            transom(ori, pos, b0 + 0.045, b1 - 0.045, zt)
            n = max(1, round(w / 0.6))
            for i in range(1, n):
                mullion(ori, pos, b0 + w * i / n, z0 + 0.045, z1 - 0.045)
    elif jenis == "pintu_geser_kaca":
        frame_rect(ori, pos, b0, b1, z0, z1, bottom=True)
        half = w / 2
        # dua panel geser dengan offset kedalaman berbeda
        for i, off in enumerate((-0.018, 0.018)):
            s0 = b0 + 0.04 + i * (half - 0.04)
            s1 = s0 + half + 0.02 - (0.04 if i else 0)
            frame_rect(ori, pos, s0, s1, z0 + 0.04, z1 - 0.04, depth=0.03, prof=0.05, offset=off)
            pane(ori, pos, s0 + 0.05, s1 - 0.05, z0 + 0.09, z1 - 0.09, offset=off)
        if wname == "Depan":
            # teralis besi di sisi luar (sesuai foto)
            y_out = pos - T / 2 - 0.03
            s = b0 + 0.06
            while s < b1 - 0.05:
                box(s - 0.008, s + 0.008, y_out - 0.008, y_out + 0.008, z0, z1, B_TERALIS)
                s += 0.12
            for zz in (z0 + 0.05, (z0 + z1) / 2, z1 - 0.05):
                box(b0, b1, y_out - 0.01, y_out + 0.01, zz - 0.015, zz + 0.015, B_TERALIS)
    elif jenis == "pintu_kayu":
        frame_rect(ori, pos, b0, b1, z0, z1, depth=T + 0.01, prof=0.05, bottom=False)
        lw, lh = w - 0.1, (z1 - z0) - 0.06
        if ori == "x":
            ys = pos + T / 2 - 0.02  # sisi +Y (ruang di belakang dinding)
            hinge = (b0 + 0.05, ys)
            rot0 = 0.0
        else:
            xs = pos - T / 2 + 0.02  # sisi -X (pintu membuka ke kamar)
            hinge = (xs, b0 + 0.05)
            rot0 = math.pi / 2
        buka = 0.0 if wname == "Depan" else math.radians(80)
        DOORS.append((f"PINTU_{wname}_{len(DOORS) + 1}", hinge, lw, lh, z0, rot0, buka))
    elif jenis == "bukaan":
        pass


for name, ori, pos, a0, a1, bukaan in L.DINDING:
    top = L.TINGGI_PARAPET if name == "Depan" else H
    wall_pieces(name, ori, pos, a0, a1, bukaan, top)

# gevel (dinding segitiga) di dinding batas kiri/kanan sampai bawah atap
gable = [(L.BANGUNAN["y0"], H), (L.BANGUNAN["y1"], H), (Y_RIDGE, Z_RIDGE)]
B_GEVEL = bucket("ATAP_DindingGevel", "Dinding_Luar", "GRP_Atap")  # ikut disembunyikan di mode dollhouse
prism_x(gable, 0, T, B_GEVEL)
prism_x(gable, 7 - T, 7, B_GEVEL)

# dinding void taman dalam & area cuci naik sampai bawah atap (supaya tidak bolong ke loteng)
for kode in ("TamanDalam", "AreaCuci"):
    _, _, x0, x1, y0, y1, _ = ROOM[kode]
    # sisi depan & belakang (dinding arah X)
    for yy in (y0, y1):
        if yy >= L.BANGUNAN["y1"] - 1e-6:
            continue
        zt = z_atap(yy) + 0.05
        if zt > H:
            box(max(x0 - T / 2, T), min(x1 + T / 2, 7 - T), yy - T / 2, yy + T / 2, H, zt, B_GEVEL)
    # sisi samping (dinding arah Y) yang bukan dinding batas
    for xx in (x0, x1):
        if xx <= 1e-6 or xx >= 7 - 1e-6:
            continue
        ya, yb = y0, min(y1, L.BANGUNAN["y1"])
        poly = [(ya, H), (yb, H), (yb, z_atap(yb) + 0.05), (ya, z_atap(ya) + 0.05)]
        if ya < Y_RIDGE < yb:
            poly.insert(3, (Y_RIDGE, Z_RIDGE + 0.05))
        prism_x(poly, xx - T / 2, xx + T / 2, B_GEVEL)

# ---------------------------------------------------------------- 3. daun pintu (objek terpisah, origin di engsel)
for nama, (hx, hy), lw, lh, z0, rot0, buka in DOORS:
    b = Bucket(nama, "Kayu_Pintu", "GRP_Bukaan")
    box(0, lw, -0.02, 0.02, 0, lh, b)
    # gagang pintu
    hb = Bucket(nama + "_Gagang", "Stainless", "GRP_Bukaan")
    box(lw - 0.12, lw - 0.04, -0.05, 0.05, 1.0 - 0.01, 1.0 + 0.01, hb)
    BUCKETS[nama] = b
    BUCKETS[nama + "_Gagang"] = hb
    b.local = dict(loc=(hx, hy, z0), rot=rot0 + buka, props={"jenis": "pintu", "sudut_buka_deg": round(math.degrees(buka))})
    hb.local = dict(parent=nama)

# ---------------------------------------------------------------- 4. plafon (satu sisi, menghadap bawah)
for r in L.RUANG:
    kode, nama, x0, x1, y0, y1, jenis = r
    if jenis != "dalam":
        continue
    b = bucket(f"PLAFON_{kode}", "Plafon", "GRP_Plafon", props={"ruang": nama})
    b.add_face([(x0, y0, Z_PLAFON), (x0, y1, Z_PLAFON), (x1, y1, Z_PLAFON), (x1, y0, Z_PLAFON)])

# ---------------------------------------------------------------- 5. atap genteng (dengan lubang void)
B_GENTENG = bucket("ATAP_Genteng", "Genteng", "GRP_Atap")
TH_ATAP = 0.06
OVH = 0.5


def roof_piece(x0, x1, y0, y1):
    pts = []
    for (x, y) in ((x0, y0), (x1, y0), (x1, y1), (x0, y1)):
        pts.append((x, y, z_atap(y)))
    top = [(x, y, z + TH_ATAP) for x, y, z in pts]
    hexa(pts + top, B_GENTENG)


yb0, yb1 = L.BANGUNAN["y0"] + T, L.BANGUNAN["y1"] + OVH
roof_piece(-0.0, 7.0, yb0, Y_RIDGE)                      # lereng depan
holes = []
for kode in ("TamanDalam", "AreaCuci"):
    _, _, x0, x1, y0, y1, _ = ROOM[kode]
    holes.append((max(x0 + T / 2, T), min(x1 - T / 2, 7 - T), y0 + T / 2, min(y1 - T / 2, L.BANGUNAN["y1"] - T)))
# pecah lereng belakang menjadi pita-pita Y di sekitar lubang
ys = sorted({Y_RIDGE, yb1} | {h[2] for h in holes} | {h[3] for h in holes})
for ya, yb in zip(ys[:-1], ys[1:]):
    if yb <= Y_RIDGE:
        continue
    ya = max(ya, Y_RIDGE)
    cuts = sorted([h for h in holes if h[2] <= ya + 1e-6 and h[3] >= yb - 1e-6], key=lambda h: h[0])
    xc = 0.0
    for h in cuts:
        roof_piece(xc, h[0], ya, yb)
        xc = h[1]
    roof_piece(xc, 7.0, ya, yb)
# bubungan (nok)
box(0, 7, Y_RIDGE - 0.12, Y_RIDGE + 0.12, Z_RIDGE + TH_ATAP - 0.02, Z_RIDGE + TH_ATAP + 0.1, B_GENTENG)

# ---------------------------------------------------------------- 6. fasad: louver kayu di atas teras
B_LOUVER = bucket("FASAD_Louver_Kayu", "Kayu_Louver", "GRP_Struktur",
                  props={"bisa_diganti": "material fasad"})
y_face = L.BANGUNAN["y0"]
z = 2.95
while z < L.TINGGI_PARAPET - 0.12:
    box(3.4, 6.6, y_face - 0.07, y_face - 0.01, z, z + 0.08, B_LOUVER)
    z += 0.12
for xx in (3.4, 6.55):
    box(xx, xx + 0.05, y_face - 0.09, y_face - 0.01, 2.9, L.TINGGI_PARAPET - 0.1, B_LOUVER)
# list atas parapet
box(-0.0, 7.0, y_face - 0.05, y_face + T + 0.05, L.TINGGI_PARAPET, L.TINGGI_PARAPET + 0.06, B_LUAR)

# ---------------------------------------------------------------- 7. area luar: carport, teras, taman
lu = {k: (x0, x1, y0, y1) for k, _, x0, x1, y0, y1 in L.LUAR}
x0, x1, y0, y1 = lu["Carport"]
box(x0, x1, y0, y1, 0, 0.03, bucket("LUAR_Carport_Paving", "Paving_Carport", "GRP_Luar", props={"ruang": "Carport", "luas_m2": 10.5}))
x0, x1, y0, y1 = lu["Teras"]
box(x0, x1, y0, y1 + 0.01, 0, PEIL, bucket("LUAR_Teras_Lantai", "Teras", "GRP_Luar", "Keramik40_Putih", {"ruang": "Teras", "luas_m2": 4.8}))
x0, x1, y0, y1 = lu["TamanDepan"]
box(x0, x1, y0, y1, 0, 0.05, bucket("LUAR_TamanDepan_Rumput", "Rumput", "GRP_Luar", props={"ruang": "Taman Depan"}))
# batu pijak dari jalan ke teras
B_BATU = bucket("LUAR_BatuPijak", "Beton", "GRP_Luar")
for i in range(4):
    yy = 0.25 + i * 0.52
    box(3.55, 4.15, yy, yy + 0.36, 0.05, 0.08, B_BATU)
# bak tanaman beton di depan
box(3.0, 7.0, 0.0, 0.12, 0, 0.3, B_BATU)
box(6.88, 7.0, 0.0, 2.3, 0, 0.3, B_BATU)

# kanopi teras & carport (atap metal + rangka besi)
B_METAL = bucket("ATAP_Kanopi", "Atap_Metal", "GRP_Atap")
B_BESI = bucket("STRUKTUR_Besi", "Besi_Hitam", "GRP_Struktur")


def kanopi(x0, x1, y_front, y_wall, z_front, z_wall):
    pts = [(x0, y_front, z_front), (x1, y_front, z_front), (x1, y_wall, z_wall), (x0, y_wall, z_wall)]
    hexa(pts + [(x, y, zz + 0.03) for x, y, zz in pts], B_METAL)
    # balok tepi depan
    box(x0, x1, y_front, y_front + 0.08, z_front - 0.12, z_front, B_BESI)


kanopi(3.0, 7.0, 2.25, L.BANGUNAN["y0"], 2.72, 2.88)
for xx in (3.08, 6.84):
    box(xx, xx + 0.08, 2.27, 2.35, 0.15, 2.72, B_BESI)
kanopi(0.0, 3.0, 0.35, L.BANGUNAN["y0"], 2.78, 2.95)
for xx in (0.05, 2.87):
    box(xx, xx + 0.08, 0.37, 0.45, 0.03, 2.78, B_BESI)

# ---------------------------------------------------------------- 8. tanaman
# pohon & semak dari kartu daun bertekstur (lihat tekstur_daun.py & lingkungan_perumahan.py)
import types  # noqa: E402
API = types.SimpleNamespace(bucket=bucket, box=box, hexa=hexa, convex_solid=convex_solid, cylinder=cylinder,
                            rbox=rbox, blob=blob, bm_into=bm_into, prism_x=prism_x, prism_y=prism_y, G="GRP_Lingkungan")
B_BATANG = bucket("LUAR_Tanaman_Batang", "Batang", "GRP_Luar")
B_KAMBOJA = bucket("LUAR_Tanaman_Kartu_Kamboja", "Kartu_Kamboja", "GRP_Luar")
B_SEMAK = bucket("LUAR_Tanaman_Kartu_Semak", "Kartu_PucukMerah", "GRP_Luar")
# pohon kamboja di taman depan (seperti di foto)
LP.pohon(API, B_BATANG, B_KAMBOJA, "kamboja", 5.9, 1.1, 3.6, seed=3, z0=0.05)
for i, (sx, sy) in enumerate([(4.6, 0.5), (5.1, 1.7), (4.6, 1.95), (6.5, 0.45), (3.3, 0.5), (3.3, 1.6)]):
    LP.rumpun(B_SEMAK, sx, sy, 0.3, 0.65, seed=10 + i)
# taman dalam: kamboja kecil + semak
LP.pohon(API, B_BATANG, B_KAMBOJA, "kamboja", 1.2, 10.5, 2.4, seed=5, z0=0.06)
for i, (sx, sy) in enumerate([(0.45, 9.7), (2.5, 9.7), (0.45, 10.9), (2.5, 10.95)]):
    LP.rumpun(B_SEMAK, sx, sy, 0.28, 0.55, seed=20 + i)
for i in range(3):
    box(1.9, 2.4, 9.5 + i * 0.6, 9.85 + i * 0.6, 0.06, 0.09, B_BATU)

# ---------------------------------------------------------------- 9. fixture & furnitur dasar
G_FIX, G_FURN = "GRP_Fixture", "GRP_Furnitur"
# kitchen set di dinding kanan ruang makan & dapur (badan, pintu berpanel + celah, gagang, plint, backsplash)
k_x1 = 7 - T
b_kab = bucket("FIX_KitchenSet_Kabinet", "Kabinet_HPL", G_FIX, props={"bisa_diganti": "warna kabinet"})
b_door = bucket("FIX_KitchenSet_Pintu", "Pintu_Kabinet", G_FIX)
b_top = bucket("FIX_KitchenSet_Top", "Countertop_Granit", G_FIX)
b_ss = bucket("FIX_KitchenSet_Sink", "Stainless", G_FIX)
b_kh = bucket("FIX_KitchenSet_Kompor", "Kaca_Hitam", G_FIX)
b_kp = bucket("FIX_KitchenSet_Plint", "Plint_Dapur", G_FIX)
b_bs = bucket("FIX_KitchenSet_Backsplash", "Backsplash", G_FIX, "Keramik_Dinding_KM")
ky0, ky1 = 10.75, 12.9
kx0 = k_x1 - 0.6
box(kx0 + 0.06, k_x1, ky0, ky1, PEIL, PEIL + 0.1, b_kp)                       # plint (toe kick)
box(kx0 + 0.02, k_x1, ky0, ky1, PEIL + 0.1, PEIL + 0.82, b_kab)               # badan kabinet
n_d = 4
dw = (ky1 - ky0) / n_d
for i in range(n_d):                                                         # pintu kabinet bawah
    ya, yb = ky0 + i * dw + 0.002, ky0 + (i + 1) * dw - 0.002
    rbox(kx0, kx0 + 0.02, ya, yb, PEIL + 0.11, PEIL + 0.8, b_door, r=0.003)
    hy = yb - 0.06 if i % 2 == 0 else ya + 0.06
    box(kx0 - 0.03, kx0, hy - 0.006, hy + 0.006, PEIL + 0.55, PEIL + 0.75, b_ss)  # gagang
rbox(k_x1 - 0.63, k_x1, ky0 - 0.03, ky1, PEIL + 0.82, PEIL + 0.86, b_top, r=0.006)
box(k_x1 - 0.48, k_x1 - 0.12, 12.1, 12.6, PEIL + 0.78, PEIL + 0.862, b_ss)     # bak cuci
cylinder(k_x1 - 0.06, 12.35, PEIL + 0.86, PEIL + 1.18, 0.014, b_ss)          # kran tegak
box(k_x1 - 0.26, k_x1 - 0.06, 12.343, 12.357, PEIL + 1.14, PEIL + 1.17, b_ss)  # leher kran
box(k_x1 - 0.5, k_x1 - 0.1, 11.0, 11.6, PEIL + 0.86, PEIL + 0.872, b_kh)      # kompor tanam
for (cx_, cy_) in ((k_x1 - 0.38, 11.15), (k_x1 - 0.22, 11.45)):
    cylinder(cx_, cy_, PEIL + 0.872, PEIL + 0.876, 0.08, b_ss, seg=20, r2=0.08)
box(k_x1 - 0.012, k_x1, ky0, ky1, PEIL + 0.86, PEIL + 1.5, b_bs)               # backsplash keramik
box(k_x1 - 0.35, k_x1, ky0, ky1, PEIL + 1.5, PEIL + 2.2, b_kab)               # kabinet atas
for i in range(n_d):
    ya, yb = ky0 + i * dw + 0.002, ky0 + (i + 1) * dw - 0.002
    rbox(k_x1 - 0.37, k_x1 - 0.35, ya, yb, PEIL + 1.51, PEIL + 2.19, b_door, r=0.003)
    hy = yb - 0.05 if i % 2 == 0 else ya + 0.05
    box(k_x1 - 0.395, k_x1 - 0.37, hy - 0.005, hy + 0.005, PEIL + 1.53, PEIL + 1.68, b_ss)

# meja makan kayu oak + 4 kursi berjok kain (seperti di foto)
b_meja = bucket("FURN_MejaMakan", "Meja_Kayu", G_FURN, "Kayu_Louver")
b_rangka = bucket("FURN_MejaMakan_Rangka", "Kayu_Gelap", G_FURN, "Kayu_Pintu")
mx, my = 4.75, 11.75
rbox(mx - 0.6, mx + 0.6, my - 0.4, my + 0.4, PEIL + 0.725, PEIL + 0.76, b_meja, r=0.008)
box(mx - 0.54, mx + 0.54, my - 0.34, my - 0.32, PEIL + 0.64, PEIL + 0.725, b_rangka)  # apron
box(mx - 0.54, mx + 0.54, my + 0.32, my + 0.34, PEIL + 0.64, PEIL + 0.725, b_rangka)
for dx in (-0.53, 0.53):
    for dy in (-0.33, 0.33):
        cylinder(mx + dx, my + dy, PEIL, PEIL + 0.725, 0.018, b_rangka, seg=12, r2=0.024)
b_kursi = bucket("FURN_KursiMakan", "Kursi_Kain", G_FURN, "Kain_Jok")
b_kaki = bucket("FURN_KursiMakan_Kaki", "Kayu_Gelap", G_FURN, "Kayu_Pintu")
for cx in (mx - 0.3, mx + 0.3):
    for side in (-1, 1):
        cy = my + side * 0.6
        rbox(cx - 0.2, cx + 0.2, cy - 0.2, cy + 0.2, PEIL + 0.42, PEIL + 0.46, b_kaki, r=0.006)   # dudukan kayu
        rbox(cx - 0.19, cx + 0.19, cy - 0.19, cy + 0.17 if side < 0 else cy + 0.19, PEIL + 0.46, PEIL + 0.51, b_kursi, r=0.02)
        by = cy + side * 0.19
        rbox(cx - 0.19, cx + 0.19, by - 0.018, by + 0.018, PEIL + 0.62, PEIL + 0.92, b_kursi, r=0.015)  # sandaran
        for ex in (-0.17, 0.17):
            cylinder(cx + ex, by, PEIL + 0.46, PEIL + 0.95, 0.014, b_kaki, seg=10)                # tiang sandaran
            for ey in (-0.17, 0.17):
                if abs((cy + ey) - by) > 0.05:
                    cylinder(cx + ex, cy + ey, PEIL, PEIL + 0.42, 0.016, b_kaki, seg=10, r2=0.012)
            cylinder(cx + ex, by, PEIL, PEIL + 0.42, 0.016, b_kaki, seg=10, r2=0.012)

# kamar mandi: kloset duduk, wastafel, partisi shower
b_san = bucket("FIX_KamarMandi_Sanitair", "Sanitair_Putih", G_FIX)
box(3.15, 3.55, 14.3, 14.85, PEIL, PEIL + 0.4, b_san)             # kloset
box(3.15, 3.35, 14.45, 14.85, PEIL + 0.4, PEIL + 0.8, b_san)      # tangki
box(4.1, 4.525, 13.5, 13.95, PEIL + 0.78, PEIL + 0.88, b_san)     # wastafel
pane("x", 14.15, 3.9, 4.525, PEIL, PEIL + 1.9)                     # partisi kaca shower
b_log = bucket("FIX_Logam", "Stainless", G_FIX)
cylinder(4.3, 14.8, PEIL + 1.9, PEIL + 2.0, 0.08, b_log)          # kepala shower
# area cuci: mesin cuci
b_pl = bucket("FURN_MesinCuci", "Plastik_Putih", G_FURN)
box(4.75, 5.35, 14.2, 14.8, PEIL - 0.03, PEIL + 0.82, b_pl)
# AC split di kamar & ruang tamu
for kode, (ax0, ay0, ori) in {
    "KamarTidur2": (1.1, 3.5 + T, "x+"),
    "KamarKaca": (T, 7.6, "y+"),
    "KamarUtama": (1.0, 15 - T, "x-"),
    "RuangTamu": (7 - T, 5.0, "y-"),
}.items():
    bac = bucket(f"FIX_AC_{kode}", "Plastik_Putih", G_FIX)
    if ori[0] == "x":
        y0_ = ay0 if ori == "x+" else ay0 - 0.21
        box(ax0, ax0 + 0.8, y0_, y0_ + 0.21, Z_PLAFON - 0.45, Z_PLAFON - 0.17, bac)
    else:
        x0_ = ax0 if ori == "y+" else ax0 - 0.21
        box(x0_, x0_ + 0.21, ay0, ay0 + 0.8, Z_PLAFON - 0.45, Z_PLAFON - 0.17, bac)
# rak gudang
b_rak = bucket("FIX_Gudang_Rak", "Besi_Hitam", G_FIX)
for zz in (0.5, 1.0, 1.5, 2.0):
    box(5.95, 6.85, 14.4, 14.85, PEIL + zz, PEIL + zz + 0.03, b_rak)

# ---------------------------------------------------------------- 9b. detail interior
# plint keramik, list plafon, ambang jendela, gorden, sakelar, armatur lampu
EDGE_INSET = {0.0: T, 7.0: -T, L.BANGUNAN["y0"]: T, L.BANGUNAN["y1"]: -T}
DOOR_TYPES = ("pintu_kayu", "pintu_geser_kaca", "bukaan")


def face_at(edge, inward):
    """posisi muka dinding di sisi ruangan untuk garis as 'edge' (inward = +1/-1 arah ke dalam ruang)"""
    if edge in EDGE_INSET:
        return edge + EDGE_INSET[edge]
    return edge + inward * T / 2


def walls_on(ori, edge):
    return [w for w in L.DINDING if w[1] == ori and abs(w[2] - edge) < 0.11]


def subtract(segs, cuts):
    out = []
    for a, b in segs:
        cur = [(a, b)]
        for c0, c1 in cuts:
            nxt = []
            for x0, x1 in cur:
                if c1 <= x0 or c0 >= x1:
                    nxt.append((x0, x1))
                else:
                    if c0 > x0:
                        nxt.append((x0, c0))
                    if c1 < x1:
                        nxt.append((c1, x1))
            cur = nxt
        out += cur
    return [(a, b) for a, b in out if b - a > 0.05]


def room_edges(r):
    """4 sisi ruang: (orientasi dinding, garis as, arah ke dalam, rentang sepanjang dinding)"""
    kode, nama, x0, x1, y0, y1, jenis = r
    return [("x", y0, +1, (x0, x1)), ("x", y1, -1, (x0, x1)), ("y", x0, +1, (y0, y1)), ("y", x1, -1, (y0, y1))]


def edge_segments(r, ori, edge, rng, cut_doors):
    ws = walls_on(ori, edge)
    if not ws:
        return []
    lo, hi = rng
    lo = face_at(lo, +1) if lo in EDGE_INSET else lo + T / 2
    hi = face_at(hi, -1) if hi in EDGE_INSET else hi - T / 2
    cover = [(max(lo, w[3]), min(hi, w[4])) for w in ws if min(hi, w[4]) > max(lo, w[3])]
    cuts = [(o[1], o[2]) for w in ws for o in w[5] if o[0] in DOOR_TYPES] if cut_doors else []
    return subtract(cover, cuts)


def strip(ori, face, inward, a, b, z0, z1, depth, target, rounded=False):
    f0, f1 = (face, face + inward * depth) if inward > 0 else (face + inward * depth, face)
    fn = rbox if rounded else box
    if ori == "x":
        fn(a, b, f0, f1, z0, z1, target) if not rounded else rbox(a, b, f0, f1, z0, z1, target, r=0.003)
    else:
        fn(f0, f1, a, b, z0, z1, target) if not rounded else rbox(f0, f1, a, b, z0, z1, target, r=0.003)


B_PLINT = bucket("DETAIL_Plint", "Plint_Keramik", "GRP_Struktur")
B_LIST = bucket("DETAIL_ListPlafon", "List_Plafon", "GRP_Plafon", "Plafon")
for r in L.RUANG:
    if r[6] != "dalam":
        continue
    for ori, edge, inward, rng in room_edges(r):
        face = face_at(edge, inward)
        if r[0] != "KamarMandi":
            for a, b in edge_segments(r, ori, edge, rng, True):
                strip(ori, face, inward, a, b, PEIL, PEIL + 0.08, 0.012, B_PLINT)
        for a, b in edge_segments(r, ori, edge, rng, False):
            # list gypsum bertingkat dua di sudut dinding-plafon
            strip(ori, face, inward, a, b, Z_PLAFON - 0.07, Z_PLAFON, 0.012, B_LIST)
            strip(ori, face, inward, a, b, Z_PLAFON - 0.035, Z_PLAFON, 0.035, B_LIST)


def side_room(ori, pos, mid, inward):
    px, py = (mid, pos + inward * 0.3) if ori == "x" else (pos + inward * 0.3, mid)
    rr = room_at(px, py)
    return rr if rr and rr[6] == "dalam" else None


B_AMBANG = bucket("DETAIL_AmbangJendela", "Ambang_Marmer", "GRP_Bukaan")
B_SAKELAR = bucket("DETAIL_Sakelar", "Plastik_Putih", "GRP_Fixture")
B_REL = bucket("DETAIL_RelGorden", "Stainless", "GRP_Furnitur")
NO_CURTAIN = ("KamarMandi", "Gudang", "RuangMakanDapur")
gorden_i = 0


def curtain(name, ori, face, inward, a, b, z0, z1):
    """dua panel gorden terbuka di kiri-kanan bukaan, dengan lipatan bergelombang"""
    bk = bucket(name, "Kain_Gorden", "GRP_Furnitur", props={"bisa_diganti": "warna gorden"})
    off = face + inward * 0.11
    w = b - a
    panel = max(0.28, w * 0.28)
    for (pa, pb) in ((a - 0.12, a - 0.12 + panel), (b + 0.12 - panel, b + 0.12)):
        n = max(8, int((pb - pa) / 0.02))
        pts = []
        for i in range(n + 1):
            t = pa + (pb - pa) * i / n
            d = 0.035 * math.sin((t - pa) / 0.11 * math.pi * 2)
            pts.append((t, off + inward * (0.035 + d)))
        for i in range(n):
            (t0, d0), (t1, d1) = pts[i], pts[i + 1]
            if ori == "x":
                q = [(t0, d0, z0), (t1, d1, z0), (t1, d1, z1), (t0, d0, z1)]
            else:
                q = [(d0, t0, z0), (d1, t1, z0), (d1, t1, z1), (d0, t0, z1)]
            bk.add_face(q)
    rod_d = off + inward * 0.035
    if ori == "x":
        cyl_x0, cyl_x1 = a - 0.2, b + 0.2
        box(cyl_x0, cyl_x1, rod_d - 0.01, rod_d + 0.01, z1, z1 + 0.02, B_REL)
    else:
        box(rod_d - 0.01, rod_d + 0.01, a - 0.2, b + 0.2, z1, z1 + 0.02, B_REL)


for name, ori, pos, a0, a1, bukaan in L.DINDING:
    for jenis, b0, b1, amb, kep in bukaan:
        mid = (b0 + b1) / 2
        for inward in (+1, -1):
            rr = side_room(ori, pos, mid, inward)
            if not rr:
                continue
            face = pos + inward * T / 2
            if name in ("Depan", "Belakang"):
                face = (pos - T / 2 + (T if inward > 0 else 0)) if False else pos + inward * T / 2
            if jenis == "jendela":
                strip(ori, face - inward * T, inward, b0 - 0.03, b1 + 0.03, PEIL + amb - 0.03, PEIL + amb, T + 0.04, B_AMBANG)
            if jenis in ("jendela", "pintu_geser_kaca") and rr[0] not in NO_CURTAIN:
                gorden_i += 1
                zb = PEIL + 0.02 if jenis == "pintu_geser_kaca" else PEIL + max(amb - 0.25, 0.3)
                curtain(f"FURN_Gorden_{rr[0]}_{gorden_i}", ori, face, inward, b0, b1, zb, PEIL + kep + 0.28)
            if jenis == "pintu_kayu":
                # sakelar di samping kusen pintu, stopkontak di bawahnya
                sx = b1 + 0.12
                strip(ori, face, inward, sx, sx + 0.08, PEIL + 1.35, PEIL + 1.47, 0.012, B_SAKELAR, rounded=True)
                strip(ori, face, inward, sx, sx + 0.08, PEIL + 0.28, PEIL + 0.36, 0.012, B_SAKELAR, rounded=True)

# armatur lampu downlight per ruang (emisif). Viewer membuat cahaya nyata dari objek LAMPU_*
B_TRIM = bucket("DETAIL_TrimLampu", "Stainless", "GRP_Plafon")
LAMPU = []
for r in L.RUANG:
    kode, nama, x0, x1, y0, y1, jenis = r
    if jenis != "dalam":
        continue
    w, d = x1 - x0, y1 - y0
    nx_ = 2 if w > 3.2 else 1
    ny_ = 2 if d > 3.2 else 1
    for i in range(nx_):
        for j in range(ny_):
            lx = x0 + w * (i + 0.5) / nx_
            ly = y0 + d * (j + 0.5) / ny_
            if kode == "RuangMakanDapur":
                continue
            b = bucket(f"LAMPU_{kode}_{i}{j}", "Lampu_Emisi", "GRP_Plafon",
                       props={"ruang": nama, "jenis": "downlight", "watt": 9, "kelvin": 3000})
            cylinder(lx, ly, Z_PLAFON - 0.012, Z_PLAFON - 0.002, 0.075, b, seg=24)
            cylinder(lx, ly, Z_PLAFON - 0.006, Z_PLAFON - 0.001, 0.095, B_TRIM, seg=24)
# lampu gantung di atas meja makan
b = bucket("LAMPU_RuangMakanDapur_Gantung", "Lampu_Emisi", "GRP_Plafon",
           props={"ruang": "Ruang Makan & Dapur", "jenis": "lampu gantung", "watt": 12, "kelvin": 2700})
b_kap = bucket("DETAIL_KapLampuGantung", "Kap_Lampu", "GRP_Plafon")
cylinder(mx, my, PEIL + 1.62, PEIL + 1.86, 0.2, b_kap, seg=28, r2=0.06)
blob(mx, my, PEIL + 1.66, 0.05, 0.05, 0.05, b, sub=2)
cylinder(mx, my, PEIL + 1.86, Z_PLAFON, 0.004, b_kap, seg=6)
cylinder(6.2, 12.0, Z_PLAFON - 0.012, Z_PLAFON - 0.002, 0.075, bucket("LAMPU_RuangMakanDapur_Dapur", "Lampu_Emisi", "GRP_Plafon",
         props={"ruang": "Ruang Makan & Dapur", "jenis": "downlight", "watt": 9, "kelvin": 3000}), seg=24)

# ---------------------------------------------------------------- 10. lingkungan perumahan (file terpisah)
# jalan, deret rumah tetangga, taman bermain, PJU, dll. Diekspor ke lingkungan.glb (dipakai Rumah A/B/C)
LP.bangun(API, L.KAVLING["lebar"], L.KAVLING["panjang"])

# ---------------------------------------------------------------- 11. buat objek dari bucket
root = bpy.data.objects.new("RumahA", None)
scene.collection.objects.link(root)
root["proyek"] = "Victoria Dream Home"
root["rumah"] = "Rumah A"
root["lt_m2"] = 105
root["lb_m2"] = 80
root["kamar_tidur"] = "2+1 (kaca)"
root["kamar_mandi"] = 1
root["gudang"] = 1
root["sertifikat"] = "SHM"
root["listrik_watt"] = 2200
root["air"] = "PAM"
root["arah_fasad"] = "Utara (asumsi dummy). Di Three.js fasad menghadap +Z"
root["kredit_tekstur"] = "; ".join(f"{k}: {v.get('sumber', '')} ({v.get('lisensi', '')})" for k, v in SCAN_INFO.items()) or "prosedural"
root["catatan"] = "Ukuran ruang, bukaan, dan material adalah DATA DUMMY berbasis foto & standar rumah deret."

GROUP_ORDER = ["GRP_Struktur", "GRP_Lantai", "GRP_Plafon", "GRP_Atap", "GRP_Bukaan", "GRP_Fixture",
               "GRP_Furnitur", "GRP_Luar", "GRP_Lingkungan", "GRP_Penanda"]
for g in GROUP_ORDER:
    col = bpy.data.collections.new(g.replace("GRP_", ""))
    scene.collection.children.link(col)
    e = bpy.data.objects.new(g, None)
    col.objects.link(e)
    e.parent = root
    GROUPS[g] = (e, col)

created = {}
for name, b in BUCKETS.items():
    if not b.faces:
        continue
    me = bpy.data.meshes.new(name)
    me.from_pydata(b.verts, [], b.faces)
    uv = me.uv_layers.new(name="UVMap")
    for i, loop in enumerate(me.loops):
        uv.data[i].uv = b.uvs[loop.vertex_index]
    me.materials.append(_mats[b.matname])
    me.validate(clean_customdata=False)
    if b.custom_normals:
        me.normals_split_custom_set_from_vertices(b.vn)
    ob = bpy.data.objects.new(name, me)
    gobj, gcol = GROUPS[b.group]
    gcol.objects.link(ob)
    ob.parent = gobj
    for k, v in b.props.items():
        ob[k] = v
    created[name] = ob

# transform daun pintu (origin di engsel -> mudah dianimasikan di Three.js: rotation.y)
for name, b in BUCKETS.items():
    loc = getattr(b, "local", None)
    if not loc or name not in created:
        continue
    ob = created[name]
    if "parent" in loc:
        ob.parent = created[loc["parent"]]
    else:
        ob.location = loc["loc"]
        ob.rotation_euler = (0, 0, loc["rot"])
        for k, v in loc["props"].items():
            ob[k] = v

# material lampu memancarkan cahaya (glTF: emissiveFactor + KHR_materials_emissive_strength)
_le = _mats.get("Lampu_Emisi")
if _le:
    bs = _le.node_tree.nodes["Principled BSDF"]
    bs.inputs["Emission Color"].default_value = srgb("#FFE2B8")
    bs.inputs["Emission Strength"].default_value = 4.0

for _k, (_c, _st) in LP.EMISI.items():
    if _k in _mats:
        _b = _mats[_k].node_tree.nodes["Principled BSDF"]
        _b.inputs["Emission Color"].default_value = srgb(_c)
        _b.inputs["Emission Strength"].default_value = _st

# plafon: backface culling -> dari atas (mode dollhouse) plafon otomatis tak terlihat
_mats["Plafon"].use_backface_culling = True

# ---------------------------------------------------------------- 12. penanda: hotspot & kamera
gpen, gpcol = GROUPS["GRP_Penanda"]
DESKRIPSI = {
    "KamarTidur2": "Kamar menghadap carport, cukup untuk kasur queen + lemari.",
    "KamarKaca": "Kamar ketiga dengan partisi kaca. Cocok jadi ruang kerja atau kamar anak.",
    "TamanDalam": "Taman dalam terbuka (inner court): sumber cahaya & sirkulasi udara.",
    "KamarUtama": "Kamar terbesar, jendela menghadap taman dalam.",
    "RuangTamu": "Ruang tamu dengan pintu kayu dan pintu geser kaca berteralis.",
    "RuangKeluarga": "Ruang keluarga terbuka, menyatu dengan ruang makan & dapur.",
    "RuangMakanDapur": "Dapur bersih dengan kitchen set; meja makan 4 kursi.",
    "KamarMandi": "Kamar mandi dengan kloset duduk dan area shower kaca.",
    "AreaCuci": "Area cuci & jemur terbuka di belakang.",
    "Gudang": "Gudang penyimpanan dengan rak.",
    "Carport": "Carport untuk 1 mobil dengan kanopi.",
    "Teras": "Teras depan beratap kanopi.",
}


def empty(name, loc, size=0.25, etype="SPHERE", parent=gpen, props=None):
    e = bpy.data.objects.new(name, None)
    e.empty_display_type = etype
    e.empty_display_size = size
    e.location = loc
    gpcol.objects.link(e)
    e.parent = parent
    for k, v in (props or {}).items():
        e[k] = v
    return e


for r in L.RUANG:
    kode, nama, x0, x1, y0, y1, jenis = r
    empty(f"HOTSPOT_{kode}", ((x0 + x1) / 2, (y0 + y1) / 2, PEIL + 1.4),
          props={"judul": nama, "luas_m2": L.luas(r), "deskripsi": DESKRIPSI[kode]})
for kode, nama, x0, x1, y0, y1 in L.LUAR:
    if kode in DESKRIPSI:
        empty(f"HOTSPOT_{kode}", ((x0 + x1) / 2, (y0 + y1) / 2, 1.2),
              props={"judul": nama, "luas_m2": round((x1 - x0) * (y1 - y0), 1), "deskripsi": DESKRIPSI[kode]})

CAMS = {
    "Eksterior":     ((3.5, -8.5, 2.6), (3.5, 4.0, 2.4)),
    "Udara":         ((9.5, -3.5, 19.0), (3.5, 9.6, 0.0)),
    "RuangTamu":     ((6.5, 3.9, 1.6), (3.3, 9.5, 1.3)),
    "RuangKeluarga": ((6.4, 7.6, 1.6), (1.2, 10.3, 1.1)),
    "SpotSantai":    ((5.6, 10.7, 1.45), (1.2, 10.3, 1.0)),
    "Dapur":         ((3.6, 10.8, 1.65), (6.6, 12.2, 0.9)),
    "KamarUtama":    ((2.5, 14.6, 1.6), (0.7, 11.6, 1.2)),
    "KamarKaca":     ((6.2, 8.8, 1.6), (1.2, 7.7, 1.2)),
}
for n, (pos, tgt) in CAMS.items():
    c = empty(f"CAM_{n}", pos, 0.3, "ARROWS")
    empty(f"CAM_{n}_Target", tgt, 0.15, "PLAIN_AXES")

# ---------------------------------------------------------------- 13. simpan .blend & ekspor .glb
os.makedirs(OUT, exist_ok=True)
blend_path = os.path.join(OUT, "rumahA_v01.blend")
glb_path = os.path.join(OUT, "rumahA_v01.glb")

env_path = os.path.join(OUT, "lingkungan.glb")
env_col = GROUPS["GRP_Lingkungan"][1]
env_objs = set(env_col.objects)


def export(path, objs, img):
    for ob in scene.objects:
        ob.select_set(ob in objs)
    args = dict(filepath=path, export_format="GLB", export_yup=True, export_apply=True, use_selection=True,
                export_extras=True, export_lights=False, export_cameras=False)
    try:
        bpy.ops.export_scene.gltf(**args, export_image_format=img)
    except TypeError:
        bpy.ops.export_scene.gltf(**args)
    print("GLB:", path, os.path.getsize(path) // 1024, "KB")


# JPEG untuk semua tekstur; yang butuh alpha (kartu daun) otomatis tetap PNG
export(glb_path, {o for o in scene.objects if o not in env_objs and o.name != "GRP_Lingkungan"}, "JPEG")
export(env_path, env_objs, "JPEG")

# lampu & langit hanya untuk pratinjau di Blender (tidak ikut GLB)
sun_data = bpy.data.lights.new("Matahari_Pratinjau", "SUN")
sun_data.energy = 4.0
sun_data.angle = math.radians(1.5)
sun = bpy.data.objects.new("Matahari_Pratinjau", sun_data)
sun.rotation_euler = (math.radians(50), 0, math.radians(200))
scene.collection.objects.link(sun)
world = bpy.data.worlds.new("Langit")
world.use_nodes = True
scene.world = world
bg = world.node_tree.nodes["Background"]
try:
    sky = world.node_tree.nodes.new("ShaderNodeTexSky")
    world.node_tree.links.new(sky.outputs["Color"], bg.inputs["Color"])
    bg.inputs["Strength"].default_value = 0.35
except Exception:
    bg.inputs["Color"].default_value = (0.6, 0.75, 0.95, 1)
    bg.inputs["Strength"].default_value = 1.0

bpy.ops.file.pack_all()
bpy.ops.wm.save_as_mainfile(filepath=blend_path, compress=True)
print("BLEND:", blend_path, os.path.getsize(blend_path) // 1024, "KB")
print("objek:", len(created), "| pintu:", len(DOORS))
