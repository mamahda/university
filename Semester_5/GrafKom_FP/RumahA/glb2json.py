"""Ubah .glb menjadi glTF JSON dengan buffer tertanam (untuk halaman artifact yang tidak menyajikan .glb)."""
import base64, json, struct, sys
src, dst = sys.argv[1], sys.argv[2]
d = open(src, 'rb').read()
jl = struct.unpack('<I', d[12:16])[0]
j = json.loads(d[20:20 + jl])
o = 20 + jl
bl = struct.unpack('<I', d[o:o + 4])[0]
j['buffers'][0]['uri'] = 'data:application/octet-stream;base64,' + base64.b64encode(d[o + 8:o + 8 + bl]).decode()
open(dst, 'w').write(json.dumps(j, separators=(',', ':')))
print(dst, len(open(dst).read()) // 1024, 'KB')
