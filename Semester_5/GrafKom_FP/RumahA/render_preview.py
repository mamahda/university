"""Render pratinjau Rumah A dari file .blend (Cycles, CPU).
python render_preview.py <file.blend> <folder_output> [lebar] [sampel]"""
import math
import os
import sys

import bpy
from mathutils import Vector

argv = sys.argv[sys.argv.index("--") + 1:] if "--" in sys.argv else sys.argv[1:]
blend, out = argv[0], argv[1]
W = int(argv[2]) if len(argv) > 2 else 960
S = int(argv[3]) if len(argv) > 3 else 24
os.makedirs(out, exist_ok=True)
bpy.ops.wm.open_mainfile(filepath=blend)
sc = bpy.context.scene
sc.render.engine = "CYCLES"
sc.cycles.device = "CPU"
sc.cycles.samples = S
sc.cycles.use_denoising = True
sc.cycles.max_bounces = 6
sc.render.resolution_x = W
sc.render.resolution_y = int(W * 9 / 16)
sc.render.image_settings.file_format = "JPEG"
sc.view_settings.view_transform = "AgX"

cam_data = bpy.data.cameras.new("PreviewCam")
cam = bpy.data.objects.new("PreviewCam", cam_data)
sc.collection.objects.link(cam)
sc.camera = cam


def aim(pos, tgt, lens=20):
    cam.location = pos
    d = Vector(tgt) - Vector(pos)
    cam.rotation_euler = d.to_track_quat("-Z", "Y").to_euler()
    cam_data.lens = lens


def hide(prefixes, state=True):
    for o in bpy.data.objects:
        if any(o.name.startswith(p) for p in prefixes):
            o.hide_render = state


def emp(n):
    return bpy.data.objects[n].matrix_world.translation.copy()


# lampu pengisi interior khusus pratinjau (Three.js memakai pencahayaan sendiri)
for o in list(bpy.data.objects):
    if o.name.startswith("PLAFON_") and o.type == "MESH":
        vs = [o.matrix_world @ v.co for v in o.data.vertices]
        c = sum(vs, Vector()) / len(vs)
        ld = bpy.data.lights.new("Isi_" + o.name, "AREA")
        ld.energy = 90 * max(1.0, (len(vs) and 1.0))
        ld.size = 1.2
        ld.color = (1.0, 0.93, 0.85)
        lo = bpy.data.objects.new("Isi_" + o.name, ld)
        lo.location = (c.x, c.y, c.z - 0.05)
        sc.collection.objects.link(lo)
sc.view_settings.exposure = 0.6

views = [
    ("01_eksterior", "CAM_Eksterior", 24, [], []),
    ("02_dollhouse", None, 24, ["ATAP_", "PLAFON_", "LINGKUNGAN_Tetangga"], []),
    ("03_ruang_tamu", "CAM_RuangTamu", 16, [], []),
    ("04_spot_santai", "CAM_SpotSantai", 18, [], []),
    ("05_dapur", "CAM_Dapur", 16, [], []),
    ("06_kamar_kaca", "CAM_KamarKaca", 16, [], []),
]
only = set(argv[4].split(",")) if len(argv) > 4 else None
for name, camname, lens, hid, _ in views:
    if only and name not in only:
        continue
    hide(["ATAP_", "PLAFON_", "LINGKUNGAN_Tetangga"], False)
    hide(hid, True)
    if camname:
        aim(emp(camname), emp(camname + "_Target"), lens)
    else:
        aim((11.5, -2.5, 12.5), (3.6, 8.6, 0.0), lens)
    sc.render.filepath = os.path.join(out, name + ".jpg")
    bpy.ops.render.render(write_still=True)
    print("rendered", name)
