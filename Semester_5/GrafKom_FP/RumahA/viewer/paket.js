// =====================================================================
// Paket ruangan — Victoria Dream Home
// Menaruh furnitur otomatis di ruangan kosong berdasarkan ATURAN, bukan
// koordinat tetap, sehingga paket yang sama bisa dipakai di rumah mana pun
// yang mengikuti konvensi nama (SWAP_Lantai_<Ruang>, GRP_Struktur, KACA, KUSEN, PINTU_).
//
// Koordinat: glTF / Three.js (Y ke atas). Satuan meter.
// Setiap furnitur dibuat dengan origin di tengah alas, bagian depan ke +Z.
// =====================================================================
import * as THREE from 'three';

const CELL = 0.05;
const STEP = 0.05;

// ------------------------------------------------------------ material
const M = {};
function mat(key, color, o = {}) {
  if (!M[key]) M[key] = new THREE.MeshStandardMaterial({ color, roughness: o.r ?? 0.7, metalness: o.m ?? 0, emissive: o.e ?? 0x000000, emissiveIntensity: o.ei ?? 1, name: 'PAKET_' + key });
  return M[key];
}
const MAT = () => ({
  oak: mat('oak', '#c89f6d', { r: 0.55 }), walnut: mat('walnut', '#5b3b26', { r: 0.5 }), white: mat('white', '#f1efea', { r: 0.5 }),
  metal: mat('metal', '#232325', { r: 0.4, m: 0.6 }), chrome: mat('chrome', '#b8babc', { r: 0.25, m: 1 }),
  fabric: mat('fabric', '#55616a', { r: 0.95 }), fabric2: mat('fabric2', '#3e5d5a', { r: 0.95 }), cushion: mat('cushion', '#d9cbb3', { r: 0.95 }),
  black: mat('black', '#151517', { r: 0.45 }), red: mat('red', '#b3262b', { r: 0.6 }), screen: mat('screen', '#0b0d12', { r: 0.15, e: '#1b2b4a', ei: 0.6 }),
  pot: mat('pot', '#b5653f', { r: 0.8 }), leaf: mat('leaf', '#3f7a3a', { r: 0.8 }), shade: mat('shade', '#f4ead8', { r: 0.9, e: '#ffcf8a', ei: 0.35 }),
  rugA: mat('rugA', '#8a8f7c', { r: 1 }), rugB: mat('rugB', '#c9c2b0', { r: 1 }),
  sheet: mat('sheet', '#f3f1ec', { r: 0.95 }), duvet: mat('duvet', '#e6e0d4', { r: 0.95 }), throw: mat('throw', '#a8613f', { r: 0.95 }),
  head: mat('head', '#7d8a86', { r: 0.95 }), ceramic: mat('ceramic', '#e8e2d6', { r: 0.35 }),
  mirror: mat('mirror', '#dfe4e8', { r: 0.04, m: 1 }), rugK: mat('rugK', '#b9ab95', { r: 1 }), rugK2: mat('rugK2', '#d8cfbf', { r: 1 }),
  ledM: mat('ledM', '#ff3fd2', { e: '#ff3fd2', ei: 2.5 }), ledC: mat('ledC', '#2fe3ff', { e: '#2fe3ff', ei: 2.5 }),
  books: ['#7b2d26', '#2f4b6e', '#c8a24a', '#3d6b4f', '#8c8c86', '#d2c3a5', '#593f62'].map((c, i) => mat('book' + i, c, { r: 0.8 })),
});

function bx(g, w, h, d, m, x = 0, y = 0, z = 0, ry = 0) {
  const mesh = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), m);
  mesh.position.set(x, y + h / 2, z); mesh.rotation.y = ry;
  mesh.castShadow = mesh.receiveShadow = true; g.add(mesh); return mesh;
}
function cyl(g, r1, r2, h, m, x = 0, y = 0, z = 0, seg = 16) {
  const mesh = new THREE.Mesh(new THREE.CylinderGeometry(r1, r2, h, seg), m);
  mesh.position.set(x, y + h / 2, z); mesh.castShadow = mesh.receiveShadow = true; g.add(mesh); return mesh;
}
// bantal: kotak bersegmen yang 'digembungkan' ke arah bola, lalu diskalakan
function puff(w, h, d, k = 0.45) {
  const geo = new THREE.BoxGeometry(1, 1, 1, 10, 6, 10), p = geo.attributes.position, v = new THREE.Vector3();
  for (let i = 0; i < p.count; i++) {
    v.fromBufferAttribute(p, i);
    const sph = v.clone().normalize().multiplyScalar(0.5 * Math.SQRT2 * 0.82);
    v.lerp(sph, k); p.setXYZ(i, v.x * w, v.y * h, v.z * d);
  }
  geo.computeVertexNormals(); return geo;
}
function rnd(seed) { let s = seed; return () => (s = (s * 16807) % 2147483647) / 2147483647; }

// ------------------------------------------------------------ furnitur low-poly
// (pengganti sementara; ganti dengan model Kenney / Quaternius CC0 bila sudah ada)
const F = {
  meja(w, d, h = 0.75, top = 'oak', leg = 'metal') {
    const m = MAT(), g = new THREE.Group();
    bx(g, w, 0.03, d, m[top], 0, h - 0.03, 0);
    for (const sx of [-1, 1]) {
      bx(g, 0.04, h - 0.03, 0.04, m[leg], sx * (w / 2 - 0.05), 0, d / 2 - 0.05);
      bx(g, 0.04, h - 0.03, 0.04, m[leg], sx * (w / 2 - 0.05), 0, -d / 2 + 0.05);
    }
    bx(g, w - 0.1, 0.04, 0.02, m[leg], 0, h - 0.1, -d / 2 + 0.05);
    return g;
  },
  kursiKerja(gaming = false) {
    const m = MAT(), g = new THREE.Group();
    const seatM = gaming ? m.black : m.fabric;
    for (let i = 0; i < 5; i++) {
      const a = i / 5 * Math.PI * 2, s = bx(g, 0.05, 0.03, 0.3, m.metal, Math.sin(a) * 0.14, 0.04, Math.cos(a) * 0.14, a);
      s.castShadow = false;
    }
    cyl(g, 0.025, 0.025, 0.36, m.chrome, 0, 0.07);
    bx(g, 0.5, 0.08, 0.48, seatM, 0, 0.43);
    const bh = gaming ? 0.85 : 0.52;
    bx(g, gaming ? 0.52 : 0.46, bh, 0.07, seatM, 0, 0.53, -0.21);
    if (gaming) {
      bx(g, 0.06, bh - 0.1, 0.075, m.red, -0.2, 0.58, -0.21);
      bx(g, 0.06, bh - 0.1, 0.075, m.red, 0.2, 0.58, -0.21);
      bx(g, 0.05, 0.22, 0.3, m.black, -0.27, 0.47, 0); bx(g, 0.05, 0.22, 0.3, m.black, 0.27, 0.47, 0);
    }
    return g;
  },
  monitor(inch = 24, curved = false) {
    const m = MAT(), g = new THREE.Group();
    const w = inch * 0.0221, h = w * 0.5625;
    bx(g, 0.22, 0.015, 0.16, m.metal, 0, 0, 0);
    bx(g, 0.04, 0.22, 0.03, m.metal, 0, 0.015, -0.03);
    bx(g, w + 0.02, h + 0.02, 0.035, m.black, 0, 0.12, -0.03);
    bx(g, w, h, 0.005, m.screen, 0, 0.13, -0.01);
    return g;
  },
  keyboard() { const m = MAT(), g = new THREE.Group(); bx(g, 0.44, 0.02, 0.14, m.black, 0, 0, 0); bx(g, 0.06, 0.02, 0.1, m.black, 0.32, 0, 0); return g; },
  lampuMeja() {
    const m = MAT(), g = new THREE.Group();
    cyl(g, 0.07, 0.08, 0.02, m.metal);
    const arm = bx(g, 0.02, 0.38, 0.02, m.metal, 0, 0.02, 0); arm.rotation.x = 0.25;
    const head = cyl(g, 0.03, 0.08, 0.1, m.shade, 0, 0.36, 0.09); head.rotation.x = 0.5;
    g.userData.light = { color: '#ffd29a', intensity: 1.8, y: 0.42, z: 0.1, dist: 3 };
    return g;
  },
  rakBuku(w, h, d, tone = 'white', seed = 3) {
    const m = MAT(), g = new THREE.Group(), r = rnd(seed), t = 0.02;
    bx(g, t, h, d, m[tone], -w / 2 + t / 2, 0, 0); bx(g, t, h, d, m[tone], w / 2 - t / 2, 0, 0);
    bx(g, w, t, d, m[tone], 0, h - t, 0); bx(g, w, 0.06, d, m[tone], 0, 0, 0);
    bx(g, w, h, 0.01, m[tone], 0, 0, -d / 2 + 0.005);
    const n = Math.max(3, Math.round(h / 0.38));
    for (let i = 1; i < n; i++) {
      const y = 0.06 + i * (h - 0.08) / n;
      bx(g, w - 2 * t, t, d - 0.01, m[tone], 0, y - t, 0.005);
    }
    for (let i = 0; i < n; i++) {
      const y0 = 0.06 + i * (h - 0.08) / n + (i ? 0 : 0);
      let x = -w / 2 + t + 0.02;
      while (x < w / 2 - t - 0.12) {
        if (r() < 0.18) { x += 0.08 + r() * 0.1; continue; }
        const bw = 0.025 + r() * 0.03, bh = 0.17 + r() * 0.1;
        bx(g, bw, Math.min(bh, (h - 0.08) / n - 0.04), d * 0.75, m.books[Math.floor(r() * m.books.length)], x + bw / 2, y0, 0.01);
        x += bw + 0.004;
      }
    }
    return g;
  },
  tanaman(h = 1.0) {
    const m = MAT(), g = new THREE.Group();
    cyl(g, 0.16, 0.12, 0.32, m.pot, 0, 0, 0, 12);
    const leaf = new THREE.Mesh(new THREE.IcosahedronGeometry(0.3, 1), m.leaf);
    leaf.scale.set(1, (h - 0.3) / 0.55, 1); leaf.position.y = 0.3 + (h - 0.3) / 2;
    leaf.castShadow = true; g.add(leaf);
    return g;
  },
  bufetTV(w, d, h) {
    const m = MAT(), g = new THREE.Group();
    bx(g, w, h - 0.06, d, m.walnut, 0, 0.06, 0);
    for (const sx of [-1, 1]) bx(g, 0.04, 0.06, 0.04, m.metal, sx * (w / 2 - 0.08), 0, 0);
    const n = Math.max(2, Math.round(w / 0.55));
    for (let i = 0; i < n; i++) bx(g, w / n - 0.02, h - 0.12, 0.01, m.oak, -w / 2 + (i + 0.5) * w / n, 0.09, d / 2);
    return g;
  },
  tv(inch) {
    const m = MAT(), g = new THREE.Group();
    const w = inch * 0.0221, h = w * 0.5625;
    bx(g, w * 0.35, 0.015, 0.2, m.metal, 0, 0, 0);
    bx(g, 0.05, 0.08, 0.03, m.metal, 0, 0.015, -0.02);
    bx(g, w + 0.015, h + 0.015, 0.035, m.black, 0, 0.09, -0.02);
    bx(g, w, h, 0.005, m.screen, 0, 0.0975, 0.0);
    g.userData.light = { color: '#9ec3ff', intensity: 1.2, y: 0.09 + h / 2, z: 0.6, dist: 3.5 };
    g.userData.inch = inch;
    return g;
  },
  sofa(w, d = 0.88, kain = 'fabric2') {
    const m = MAT(), g = new THREE.Group(), arm = 0.16;
    for (const sx of [-1, 1]) for (const sz of [-1, 1]) bx(g, 0.05, 0.08, 0.05, m.walnut, sx * (w / 2 - 0.08), 0, sz * (d / 2 - 0.08));
    bx(g, w, 0.3, d, m[kain], 0, 0.08, 0);
    const seats = Math.max(1, Math.round((w - 2 * arm) / 0.62)), sw = (w - 2 * arm) / seats;
    for (let i = 0; i < seats; i++) {
      bx(g, sw - 0.02, 0.1, d - 0.25, m[kain], -w / 2 + arm + (i + 0.5) * sw, 0.38, 0.1);
      bx(g, sw - 0.03, 0.42, 0.18, m[kain], -w / 2 + arm + (i + 0.5) * sw, 0.38, -d / 2 + 0.14);
    }
    for (const sx of [-1, 1]) bx(g, arm, 0.55, d, m[kain], sx * (w / 2 - arm / 2), 0.08, 0);
    bx(g, 0.4, 0.34, 0.12, m.cushion, -w / 2 + arm + 0.3, 0.45, -d / 2 + 0.3, 0.2);
    return g;
  },
  mejaKopi(w, d) {
    const m = MAT(), g = new THREE.Group();
    bx(g, w, 0.035, d, m.oak, 0, 0.38, 0);
    bx(g, w - 0.1, 0.02, d - 0.1, m.walnut, 0, 0.12, 0);
    for (const sx of [-1, 1]) for (const sz of [-1, 1]) bx(g, 0.035, 0.38, 0.035, m.walnut, sx * (w / 2 - 0.05), 0, sz * (d / 2 - 0.05));
    return g;
  },
  karpet(w, d, a1 = 'rugA', a2 = 'rugB') {
    const m = MAT(), g = new THREE.Group();
    const a = bx(g, w, 0.01, d, m[a1], 0, 0.002, 0); a.castShadow = false;
    const b = bx(g, w - 0.16, 0.012, d - 0.16, m[a2], 0, 0.002, 0); b.castShadow = false;
    g.userData.noCollide = true;
    return g;
  },
  lampuBerdiri() {
    const m = MAT(), g = new THREE.Group();
    cyl(g, 0.15, 0.16, 0.025, m.metal);
    cyl(g, 0.012, 0.012, 1.4, m.metal, 0, 0.025);
    cyl(g, 0.15, 0.2, 0.28, m.shade, 0, 1.32);
    g.userData.light = { color: '#ffc98a', intensity: 2.2, y: 1.4, z: 0, dist: 4 };
    return g;
  },
  pc() {
    const m = MAT(), g = new THREE.Group();
    bx(g, 0.2, 0.44, 0.42, m.black, 0, 0, 0);
    bx(g, 0.005, 0.38, 0.36, m.ledC, 0.101, 0.03, 0);
    return g;
  },
  beanbag() {
    const m = MAT(), g = new THREE.Group();
    const b = new THREE.Mesh(new THREE.IcosahedronGeometry(0.4, 2), m.red);
    b.scale.set(1, 0.6, 1); b.position.y = 0.24; b.castShadow = b.receiveShadow = true; g.add(b);
    return g;
  },
  // ---- kamar tidur. Kasur: kepala (headboard) di -Z menempel dinding, kaki ke +Z
  kasur(w) {
    const m = MAT(), g = new THREE.Group(), D = 2.08, W = w + 0.06, zb = 0.04; // zb: pusat rangka (di depan headboard 8 cm)
    for (const sx of [-1, 1]) for (const sz of [-1, 1]) bx(g, 0.06, 0.07, 0.06, m.metal, sx * (W / 2 - 0.07), 0, zb + sz * (1.0 - 0.07));
    bx(g, W, 0.24, 2.0, m.walnut, 0, 0.07, zb);                        // rangka/divan
    bx(g, w, 0.22, 1.97, m.sheet, 0, 0.31, zb);                        // kasur + sprei
    const dz0 = -D / 2 + 0.08 + 0.62, dz1 = D / 2 + 0.015, dl = dz1 - dz0, dc = (dz0 + dz1) / 2;
    bx(g, w + 0.06, 0.05, dl, m.duvet, 0, 0.53, dc);                  // bed cover di atas
    for (const sx of [-1, 1]) bx(g, 0.03, 0.27, dl, m.duvet, sx * (w / 2 + 0.03), 0.31, dc); // jatuhan samping
    bx(g, w + 0.06, 0.27, 0.03, m.duvet, 0, 0.31, dz1);               // jatuhan depan
    bx(g, w + 0.07, 0.085, 0.2, m.duvet, 0, 0.53, dz0 + 0.1);          // lipatan atas selimut
    bx(g, w + 0.1, 0.06, 0.42, m.throw, 0, 0.575, D / 2 - 0.32);       // selimut aksen di kaki kasur
    for (const sx of [-1, 1]) bx(g, 0.035, 0.2, 0.42, m.throw, sx * (w / 2 + 0.065), 0.4, D / 2 - 0.32);
    const n = w >= 1.4 ? 2 : 1, pw = (w - 0.12) / n - 0.04;
    for (let i = 0; i < n; i++) {                                       // bantal (bulat lembut)
      const px = -((n - 1) / 2) * (pw + 0.05) + i * (pw + 0.05);
      const pil = new THREE.Mesh(puff(pw, 0.14, 0.44, 0.5), m.sheet);
      pil.position.set(px, 0.62, -D / 2 + 0.08 + 0.3); pil.rotation.x = -0.25;
      pil.castShadow = pil.receiveShadow = true; g.add(pil);
    }
    if (n === 2) { const c = new THREE.Mesh(puff(0.42, 0.4, 0.12, 0.4), m.throw); c.position.set(0.12, 0.74, -D / 2 + 0.5); c.rotation.set(-0.4, 0.12, 0.05); c.castShadow = true; g.add(c); }
    bx(g, W, 1.08, 0.08, m.head, 0, 0, -D / 2 + 0.04);                 // headboard berlapis kain
    const k = Math.max(2, Math.round(W / 0.4));
    for (let i = 1; i < k; i++) bx(g, 0.012, 0.62, 0.006, m.walnut, -W / 2 + i * W / k, 0.4, -D / 2 + 0.081); // alur jahitan
    bx(g, W + 0.02, 0.03, 0.1, m.walnut, 0, 1.08, -D / 2 + 0.05);
    return g;
  },
  nakas() {
    const m = MAT(), g = new THREE.Group();
    for (const sx of [-1, 1]) for (const sz of [-1, 1]) bx(g, 0.025, 0.1, 0.025, m.metal, sx * 0.19, 0, sz * 0.16);
    bx(g, 0.45, 0.42, 0.4, m.oak, 0, 0.1, 0);
    for (const [y, h] of [[0.125, 0.17], [0.31, 0.17]]) {
      bx(g, 0.42, h, 0.012, m.white, 0, y, 0.2);
      bx(g, 0.1, 0.012, 0.02, m.chrome, 0, y + h - 0.04, 0.215);
    }
    return g;
  },
  lampuTidur() {
    const m = MAT(), g = new THREE.Group();
    const b = new THREE.Mesh(new THREE.SphereGeometry(0.085, 18, 12), m.ceramic); b.scale.y = 1.25; b.position.y = 0.1; b.castShadow = true; g.add(b);
    cyl(g, 0.008, 0.008, 0.1, m.chrome, 0, 0.2);
    cyl(g, 0.1, 0.14, 0.17, m.shade, 0, 0.27, 0, 24);
    g.userData.light = { color: '#ffc98e', intensity: 0.9, y: 0.33, z: 0, dist: 2.6 };
    return g;
  },
  lemari(w, d = 0.6, h = 2.1) {
    const m = MAT(), g = new THREE.Group();
    bx(g, w - 0.04, 0.07, d - 0.08, m.black, 0, 0, -0.02);              // plint mundur
    bx(g, w, h - 0.07, d - 0.03, m.oak, 0, 0.07, -0.015);                // badan kayu
    const n = Math.min(4, Math.max(2, Math.round(w / 0.5))), dw = w / n;
    for (let i = 0; i < n; i++) {
      const x = -w / 2 + (i + 0.5) * dw;
      bx(g, dw - 0.006, h - 0.1, 0.02, m.white, x, 0.085, d / 2 - 0.02);
      const hx = x + (i % 2 ? -1 : 1) * (dw / 2 - 0.05);
      bx(g, 0.014, 0.32, 0.025, m.chrome, hx, 0.95, d / 2 + 0.003);
      if (i === n - 1) bx(g, dw - 0.16, h - 0.5, 0.004, m.mirror, x, 0.3, d / 2 - 0.008); // satu pintu bercermin
    }
    return g;
  },
  mejaRias(w) {
    const m = MAT(), g = new THREE.Group(), d = 0.42;
    bx(g, w, 0.03, d, m.oak, 0, 0.72, 0);
    bx(g, w - 0.04, 0.12, d - 0.04, m.white, 0, 0.6, -0.01);
    bx(g, 0.18, 0.012, 0.02, m.chrome, 0, 0.66, d / 2 - 0.02);
    for (const sx of [-1, 1]) for (const sz of [-1, 1]) bx(g, 0.03, 0.6, 0.03, m.walnut, sx * (w / 2 - 0.04), 0, sz * (d / 2 - 0.04));
    const fr = cyl(g, 0.33, 0.33, 0.025, m.walnut, 0, 0, 0, 40); fr.rotation.x = Math.PI / 2; fr.position.set(0, 1.42, -d / 2 + 0.015);
    const mi = cyl(g, 0.305, 0.305, 0.006, m.mirror, 0, 0, 0, 40); mi.rotation.x = Math.PI / 2; mi.position.set(0, 1.42, -d / 2 + 0.03);
    bx(g, 0.1, 0.12, 0.06, m.ceramic, -w / 2 + 0.15, 0.75, -0.05);      // kotak perhiasan
    cyl(g, 0.025, 0.025, 0.12, m.ceramic, w / 2 - 0.15, 0.75, -0.06, 12); // botol
    return g;
  },
  bangku() {
    const m = MAT(), g = new THREE.Group();
    for (const sx of [-1, 1]) for (const sz of [-1, 1]) bx(g, 0.025, 0.4, 0.025, m.walnut, sx * 0.13, 0, sz * 0.13);
    const s = new THREE.Mesh(new THREE.CylinderGeometry(0.2, 0.2, 0.07, 24), m.throw); s.position.y = 0.43; s.castShadow = true; g.add(s);
    return g;
  },
  led(w, color = 'ledM') { const m = MAT(), g = new THREE.Group(); bx(g, w, 0.025, 0.012, m[color], 0, 0, 0); g.userData.noCollide = true; return g; },
};

// ------------------------------------------------------------ analisis ruangan
const SIDES = {
  xmin: { normal: [1, 0], rot: Math.PI / 2, opp: 'xmax', label: 'kiri' },
  xmax: { normal: [-1, 0], rot: -Math.PI / 2, opp: 'xmin', label: 'kanan' },
  zmin: { normal: [0, 1], rot: 0, opp: 'zmax', label: 'belakang' },
  zmax: { normal: [0, -1], rot: Math.PI, opp: 'zmin', label: 'depan' },
};
const nameOf = (o) => (o && o.name) || '';

// tekstur scan dari model rumah dipakai ulang untuk furnitur paket (kayu oak, kayu gelap, kain linen)
function applyScanTextures(tx) {
  if (!tx) return;
  const m = MAT();
  const use = (mt, src, keepColor) => {
    if (!src || !src.map) return;
    Object.assign(mt, { map: src.map, normalMap: src.normalMap || null, roughnessMap: src.roughnessMap || null, roughness: src.roughnessMap ? 1 : mt.roughness });
    if (!keepColor) mt.color.set('#ffffff');
    mt.needsUpdate = true;
  };
  use(m.oak, tx.oak); use(m.walnut, tx.dark);
  for (const k of ['fabric', 'fabric2', 'cushion', 'red', 'sheet', 'duvet', 'throw', 'head']) use(m[k], tx.linen, true);
}

export function createPaket({ scene, model, colliders, onMaterial, textures }) {
  applyScanTextures(textures);
  const assets = {};
  const ray = new THREE.Raycaster();
  const struktur = [], bukaan = [], obstacles = [];
  model.getObjectByName('GRP_Struktur')?.traverse(o => o.isMesh && struktur.push(o));
  model.getObjectByName('GRP_Bukaan')?.traverse(o => o.isMesh && bukaan.push(o));
  // perabot yang sudah ada jadi penghalang; detail kecil (sakelar, rel) dan gorden di dinding diabaikan
  ['GRP_Fixture', 'GRP_Furnitur'].forEach(n => model.getObjectByName(n)?.traverse(o => o.isMesh && !/^(DETAIL_|FURN_Gorden)/.test(o.name) && obstacles.push(o)));
  const wallTargets = struktur.concat(bukaan);
  const placedByRoom = {};
  const tweens = [];

  function cast(origin, dir, far, targets) {
    ray.set(origin, dir); ray.far = far;
    return ray.intersectObjects(targets, false)[0] || null;
  }

  function analyze(kode) {
    const floor = model.getObjectByName('SWAP_Lantai_' + kode);
    if (!floor) return null;
    const fb = new THREE.Box3().setFromObject(floor);
    const y0 = fb.max.y, c = fb.getCenter(new THREE.Vector3());
    // batas bersih ruangan: raycast di atas kusen pintu (2,8 m) ke empat arah, dibatasi kotak lantai
    const hi = y0 + 2.8, o = new THREE.Vector3(c.x, hi, c.z);
    const reach = (dx, dz, lim) => { const h = cast(o, new THREE.Vector3(dx, 0, dz), 12, struktur); return h ? Math.min(h.distance, lim) : lim; };
    const X0 = c.x - reach(-1, 0, c.x - fb.min.x), X1 = c.x + reach(1, 0, fb.max.x - c.x);
    const Z0 = c.z - reach(0, -1, c.z - fb.min.z), Z1 = c.z + reach(0, 1, fb.max.z - c.z);
    const R = { kode, X0, X1, Z0, Z1, y0, W: X1 - X0, D: Z1 - Z0, sides: {}, windows: [], doors: [] };
    R.nx = Math.ceil(R.W / CELL); R.nz = Math.ceil(R.D / CELL);
    R.grid = new Uint8Array(R.nx * R.nz);

    for (const [s, S] of Object.entries(SIDES)) {
      const len = s[0] === 'x' ? R.D : R.W, depthMax = s[0] === 'x' ? R.W : R.D;
      const n = Math.floor(len / STEP), types = new Array(n);
      for (let i = 0; i < n; i++) {
        const t = (i + 0.5) * STEP;
        const p = toWorld(R, s, t, 0.25), dir = new THREE.Vector3(-S.normal[0], 0, -S.normal[1]);
        const at = (h, tg) => cast(new THREE.Vector3(p.x, y0 + h, p.z), dir, 0.45, tg);
        const top = at(2.65, struktur), low = at(0.5, wallTargets), high = at(1.5, wallTargets);
        const ln = nameOf(low?.object), hn = nameOf(high?.object);
        let ty;
        if (!top && !low) ty = 'open';
        else if (!low || ln.startsWith('PINTU_')) ty = 'door';
        else if (ln.startsWith('KACA') || ln.startsWith('KUSEN')) ty = 'glassdoor';
        else if (!high || hn.startsWith('KACA') || hn.startsWith('KUSEN')) ty = 'window';
        else ty = 'solid';
        types[i] = ty;
      }
      // satukan menjadi segmen
      const segs = [];
      for (let i = 0; i < n; i++) {
        const last = segs[segs.length - 1];
        if (last && last.type === types[i]) last.b = (i + 1) * STEP; else segs.push({ type: types[i], a: i * STEP, b: (i + 1) * STEP });
      }
      // segmen pendek (kusen 5 cm) digabung ke tetangganya
      for (let k = segs.length - 1; k >= 0; k--) if (segs[k].b - segs[k].a < 0.12 && segs.length > 1) {
        const nb = segs[k - 1] || segs[k + 1];
        nb.a = Math.min(nb.a, segs[k].a); nb.b = Math.max(nb.b, segs[k].b); segs.splice(k, 1);
      }
      R.sides[s] = { len, depthMax, types, segs };
      for (const g of segs) {
        const mid = (g.a + g.b) / 2, w = g.b - g.a;
        if (g.type === 'window' || g.type === 'glassdoor') R.windows.push({ side: s, a: g.a, b: g.b, p: toWorld(R, s, mid, 0) });
        if (g.type === 'door' || g.type === 'glassdoor' || g.type === 'open') {
          R.doors.push({ side: s, a: g.a, b: g.b, type: g.type, p: toWorld(R, s, mid, 0) });
          const dd = g.type === 'door' ? (w <= 1.05 ? w + 0.05 : 0.8) : 0.7;
          mark(R, rectOn(R, s, g.a - 0.05, g.b + 0.05, 0, dd), 1);
        }
      }
    }
    // penghalang yang sudah ada (kitchen set, kloset, dll.) di bawah 1,3 m
    for (const ob of obstacles) {
      const b = new THREE.Box3().setFromObject(ob);
      if (b.min.y > y0 + 1.3 || b.max.x < X0 || b.min.x > X1 || b.max.z < Z0 || b.min.z > Z1) continue;
      mark(R, { x0: b.min.x - 0.05, x1: b.max.x + 0.05, z0: b.min.z - 0.05, z1: b.max.z + 0.05 }, 2);
    }
    return R;
  }

  // ------------------------------------------------------------ geometri bantu
  function toWorld(R, s, t, depth) {
    switch (s) {
      case 'xmin': return new THREE.Vector3(R.X0 + depth, R.y0, R.Z0 + t);
      case 'xmax': return new THREE.Vector3(R.X1 - depth, R.y0, R.Z0 + t);
      case 'zmin': return new THREE.Vector3(R.X0 + t, R.y0, R.Z0 + depth);
      default: return new THREE.Vector3(R.X0 + t, R.y0, R.Z1 - depth);
    }
  }
  function rectOn(R, s, t0, t1, d0, d1) {
    const a = toWorld(R, s, t0, d0), b = toWorld(R, s, t1, d1);
    return { x0: Math.min(a.x, b.x), x1: Math.max(a.x, b.x), z0: Math.min(a.z, b.z), z1: Math.max(a.z, b.z) };
  }
  function cells(R, r, fn) {
    const i0 = Math.max(0, Math.floor((r.x0 - R.X0) / CELL + 1e-6)), i1 = Math.min(R.nx, Math.ceil((r.x1 - R.X0) / CELL - 1e-6));
    const j0 = Math.max(0, Math.floor((r.z0 - R.Z0) / CELL + 1e-6)), j1 = Math.min(R.nz, Math.ceil((r.z1 - R.Z0) / CELL - 1e-6));
    for (let j = j0; j < j1; j++) for (let i = i0; i < i1; i++) if (fn(j * R.nx + i) === false) return false;
    return true;
  }
  function mark(R, r, v) { cells(R, r, k => { if (R.grid[k] < v) R.grid[k] = v; }); }
  const inside = (R, r) => r.x0 >= R.X0 - 1e-3 && r.x1 <= R.X1 + 1e-3 && r.z0 >= R.Z0 - 1e-3 && r.z1 <= R.Z1 + 1e-3;
  const free = (R, r, maxVal = 0) => inside(R, r) && cells(R, r, k => R.grid[k] <= maxVal);
  const wallOk = (R, s, t0, t1, allow) => {
    const S = R.sides[s]; if (!S) return false;
    for (let i = Math.max(0, Math.floor(t0 / STEP)); i < Math.min(S.types.length, Math.ceil(t1 / STEP)); i++) if (!allow.includes(S.types[i])) return false;
    return t0 >= -1e-6 && t1 <= S.len + 1e-6;
  };
  const center = (r) => new THREE.Vector3((r.x0 + r.x1) / 2, 0, (r.z0 + r.z1) / 2);
  const dist2 = (a, b) => Math.hypot(a.x - b.x, a.z - b.z);
  const nearestWin = (R, p) => R.windows.reduce((m, w) => Math.min(m, dist2(p, w.p)), Infinity);
  const winOn = (R, s) => R.windows.some(w => w.side === s);
  const adj = (s) => Object.keys(SIDES).filter(k => k !== s && k !== SIDES[s].opp);

  // kandidat menempel dinding
  function wallCandidates(R, it) {
    const out = [];
    const allow = it.tall ? ['solid'] : it.slim ? ['solid', 'window'] : (it.h <= 0.85 ? ['solid', 'window'] : ['solid']);
    for (const s of Object.keys(SIDES)) {
      const S = R.sides[s]; if (!S) continue;
      for (let t = it.w / 2; t <= S.len - it.w / 2 + 1e-6; t += STEP) {
        if (!wallOk(R, s, t - it.w / 2, t + it.w / 2, allow)) continue;
        // barang tinggi (lemari, rak) jaga jarak 15 cm dari jendela: gorden menjuntai lebih lebar dari kusennya
        if (it.tall && R.windows.some(wn => wn.side === s && wn.a < t + it.w / 2 + 0.15 && wn.b > t - it.w / 2 - 0.15)) continue;
        const foot = rectOn(R, s, t - it.w / 2, t + it.w / 2, 0, it.d);
        if (!free(R, foot)) continue;
        const front = it.front ? rectOn(R, s, t - it.w / 2, t + it.w / 2, it.d, it.d + it.front) : null;
        if (front && !free(R, front, 1)) continue;
        out.push({ side: s, t, w: it.w, d: it.d, foot, front, c: center(foot), rot: SIDES[s].rot, n: SIDES[s].normal, wallP: toWorld(R, s, t, 0) });
      }
    }
    return out;
  }
  // kandidat menghadap barang lain (sofa menghadap TV)
  function facingCandidates(R, it, target) {
    const out = [], [nx, nz] = target.n, along = [-nz, nx];
    for (let gap = 0.9; gap <= 3.4; gap += 0.05) for (const off of [0, 0.1, -0.1, 0.2, -0.2, 0.3, -0.3]) {
      const cx = target.c.x + nx * (target.d / 2 + gap + it.d / 2) + along[0] * off;
      const cz = target.c.z + nz * (target.d / 2 + gap + it.d / 2) + along[1] * off;
      const hw = (nx ? it.d : it.w) / 2, hd = (nx ? it.w : it.d) / 2;
      const foot = { x0: cx - hw, x1: cx + hw, z0: cz - hd, z1: cz + hd };
      if (!free(R, foot)) continue;
      // jarak punggung sofa ke dinding: menempel (<6 cm) atau ada jalur >= 60 cm
      const backX = cx + nx * it.d / 2, backZ = cz + nz * it.d / 2;
      const back = nx > 0 ? R.X1 - backX : nx < 0 ? backX - R.X0 : nz > 0 ? R.Z1 - backZ : backZ - R.Z0;
      if (!(back < 0.06 || back >= 0.6)) continue;
      out.push({ foot, c: new THREE.Vector3(cx, 0, cz), rot: target.rot + Math.PI, n: [-nx, -nz], w: it.w, d: it.d, gap, against: back < 0.06, off });
    }
    return out;
  }
  function best(cands, score) {
    let b = null;
    for (const c of cands) { const r = score(c); if (r && r.s > -1e9 && (!b || r.s > b.s)) b = { ...r, c }; }
    return b;
  }

  // ------------------------------------------------------------ penempatan
  function put(R, group, c, extra = {}) {
    group.position.set(c.c.x, R.y0, c.c.z);
    group.rotation.y = c.rot;
    group.userData = { ...group.userData, ...extra };
    return group;
  }
  function commit(R, c, solid = true) { if (solid) mark(R, c.foot, 2); if (c.front) mark(R, c.front, 1); }
  function attach(parent, child, x, y, z, ry = 0) { child.position.set(x, y, z); child.rotation.y = ry; parent.add(child); return child; }

  // ------------------------------------------------------------ PAKET
  const PAKET = {
    kerja: {
      nama: 'Ruang Kerja',
      run(R, rep) {
        const items = [];
        // 1. meja kerja: cahaya dari samping, tidak membelakangi pintu
        let desk = null;
        for (const v of [{ w: 1.2, d: 0.6 }, { w: 1.0, d: 0.55 }, { w: 0.8, d: 0.5 }]) {
          desk = best(wallCandidates(R, { ...v, h: 0.75, front: 0.85 }), c => {
            let s = 0, why = [];
            const wd = nearestWin(R, c.c);
            if (isFinite(wd)) s += 4 - wd;
            if (adj(c.side).some(a => winOn(R, a)) && isFinite(wd) && wd < 2) { s += 2; why.push('dekat jendela dengan cahaya dari samping, layar tidak silau'); }
            if (winOn(R, SIDES[c.side].opp)) { s -= 2; }
            if (R.windows.some(w => w.side === c.side && Math.abs(w.p.x - c.wallP.x) + Math.abs(w.p.z - c.wallP.z) < c.w / 2 + 0.2)) s -= 1;
            if (R.doors.some(d => d.side === SIDES[c.side].opp)) { s -= 1; } else why.push('tidak membelakangi pintu');
            return { s, why: why.join(', ') || 'di dinding yang paling lapang' };
          });
          if (desk) { desk.v = v; break; }
        }
        if (!desk) { rep.skipped.push({ nama: 'Meja kerja', alasan: 'tidak ada dinding kosong yang cukup' }); return items; }
        commit(R, desk.c);
        const g = put(R, F.meja(desk.v.w, desk.v.d), desk.c, { nama: 'Meja kerja' });
        attach(g, F.monitor(24), 0, 0.75, -desk.v.d / 2 + 0.17);
        attach(g, F.keyboard(), -0.05, 0.75, 0.08);
        attach(g, F.lampuMeja(), desk.v.w / 2 - 0.15, 0.75, -desk.v.d / 2 + 0.15, -0.6);
        items.push(g);
        rep.placed.push({ nama: `Meja kerja ${Math.round(desk.v.w * 100)} cm + monitor + lampu`, alasan: desk.why });
        const chair = F.kursiKerja(); chair.position.set(desk.c.c.x + desk.c.n[0] * (desk.v.d / 2 + 0.32), R.y0, desk.c.c.z + desk.c.n[1] * (desk.v.d / 2 + 0.32));
        chair.rotation.y = desk.c.rot + Math.PI; chair.userData.nama = 'Kursi kerja'; items.push(chair);
        rep.placed.push({ nama: 'Kursi ergonomis', alasan: 'di depan meja, ruang tarik kursi 85 cm' });
        // 2. rak buku: idealnya di belakang kursi (jadi latar video call)
        const shelf = best(wallCandidates(R, { w: 0.8, d: 0.3, h: 1.8, tall: true, front: 0.5 }), c => {
          let s = dist2(c.c, desk.c.c) * 0.4, why = 'di dinding kosong, jauh dari meja';
          if (c.side === SIDES[desk.c.side].opp) { s += 2; why = 'di belakang kursi, jadi latar saat video call'; }
          return { s, why };
        });
        if (shelf) { commit(R, shelf.c); items.push(put(R, F.rakBuku(0.8, 1.8, 0.3), shelf.c, { nama: 'Rak buku' })); rep.placed.push({ nama: 'Rak buku', alasan: shelf.why }); }
        else rep.skipped.push({ nama: 'Rak buku', alasan: 'tidak ada dinding kosong 80 cm yang tidak menutup jendela/pintu' });
        // 3. tanaman: di sudut, dekat jendela
        const plant = best(wallCandidates(R, { w: 0.4, d: 0.4, h: 1.0, slim: true }), c => {
          const S = R.sides[c.side], corner = Math.min(c.t, S.len - c.t) < 0.35;
          return { s: (corner ? 2 : 0) + (isFinite(nearestWin(R, c.c)) ? 2 - nearestWin(R, c.c) : 0) - (dist2(c.c, desk.c.c) < 0.8 ? 1 : 0), why: corner ? 'di sudut dekat cahaya' : 'dekat jendela' };
        });
        if (plant) { commit(R, plant.c); items.push(put(R, F.tanaman(1.0), plant.c, { nama: 'Tanaman' })); rep.placed.push({ nama: 'Tanaman hias', alasan: plant.why }); }
        else rep.skipped.push({ nama: 'Tanaman hias', alasan: 'tidak ada sudut kosong tersisa' });
        return items;
      },
    },

    theater: {
      nama: 'Home Theater',
      run(R, rep) {
        const items = [];
        let tvu = null;
        for (const v of [{ w: 1.6, d: 0.42 }, { w: 1.2, d: 0.4 }]) {
          tvu = best(wallCandidates(R, { ...v, h: 0.5 }), c => {
            let s = 0; const why = [];
            const depth = R.sides[c.side].depthMax - c.d;
            if (winOn(R, c.side)) s -= 3; else why.push('dinding TV tanpa jendela');
            if (winOn(R, SIDES[c.side].opp)) s -= 2; else why.push('tidak ada jendela di belakang penonton, layar tidak silau');
            s += depth >= 2.4 ? 3 : depth - 0.4;
            s += 1 - Math.abs(c.t - R.sides[c.side].len / 2) / R.sides[c.side].len * 2;
            return { s, why: why.join(', ') || 'posisi terbaik yang tersedia' };
          });
          if (tvu) { tvu.v = v; break; }
        }
        if (!tvu) { rep.skipped.push({ nama: 'Bufet TV', alasan: 'tidak ada dinding kosong yang cukup' }); return items; }
        commit(R, tvu.c);
        // sofa menghadap TV di jarak pandang terbaik
        let sofa = null;
        for (const v of [{ w: 2.0, d: 0.88, nama: 'Sofa 3 dudukan' }, { w: 1.6, d: 0.85, nama: 'Sofa 2 dudukan' }, { w: 1.2, d: 0.8, nama: 'Loveseat' }]) {
          sofa = best(facingCandidates(R, v, tvu.c), c => ({ s: 3 - Math.abs(c.gap + 0.4 - 2.4) + (c.against ? 0.4 : 0) - Math.abs(c.off) }));
          if (sofa) { sofa.v = v; break; }
        }
        const view = sofa ? sofa.c.gap + 0.4 : 0;
        const inch = view >= 2.1 ? 55 : view >= 1.5 ? 43 : 32;
        const unit = put(R, F.bufetTV(tvu.v.w, tvu.v.d, 0.5), tvu.c, { nama: 'Bufet TV' });
        attach(unit, F.tv(inch), 0, 0.5, -0.02);
        items.push(unit);
        rep.placed.push({ nama: `Bufet TV + TV ${inch}"`, alasan: tvu.why + (sofa && inch < 55 ? `; TV ${inch}" karena jarak pandang hanya ${view.toFixed(1)} m` : '') });
        if (!sofa) { rep.skipped.push({ nama: 'Sofa', alasan: 'tidak ada ruang di depan TV dengan jalur jalan yang cukup' }); return items; }
        commit(R, sofa.c);
        let sofaObj;
        if (assets.sofa && sofa.v.w >= 1.5) {
          // model sofa beludru (Wayfair, CC BY 4.0) diskalakan ke lebar sofa; origin dipusatkan di alas.
          // sofa 2 dudukan: lebar diperkecil, tinggi & kedalaman hanya sedikit agar proporsi tetap wajar
          sofaObj = new THREE.Group();
          const kx = sofa.v.w / 2.19, kyz = Math.min(1, Math.max(0.88, kx * 1.12)), inner = assets.sofa.clone(true);
          inner.scale.set(kx, kyz, kyz); inner.position.set(0.02 * kx, 0, 0.116 * kyz);
          sofaObj.add(inner);
        } else sofaObj = F.sofa(sofa.v.w, sofa.v.d);
        items.push(put(R, sofaObj, sofa.c, { nama: sofa.v.nama }));
        rep.placed.push({ nama: sofa.v.nama, alasan: `menghadap TV, jarak pandang ±${view.toFixed(1)} m${sofa.c.against ? ', menempel dinding' : ', ada jalur di belakang sofa'}` });
        // meja kopi di antara sofa dan TV
        const [nx, nz] = sofa.c.n;
        let table = null;
        for (const v of [{ w: 1.0, d: 0.5 }, { w: 0.8, d: 0.45 }]) {
          const g = 0.38, cx = sofa.c.c.x + nx * (sofa.v.d / 2 + g + v.d / 2), cz = sofa.c.c.z + nz * (sofa.v.d / 2 + g + v.d / 2);
          const hw = (nx ? v.d : v.w) / 2, hd = (nx ? v.w : v.d) / 2;
          const foot = { x0: cx - hw, x1: cx + hw, z0: cz - hd, z1: cz + hd };
          const toTv = sofa.c.gap - g - v.d;
          if (toTv >= 0.45 && free(R, foot)) { table = { c: { foot, c: new THREE.Vector3(cx, 0, cz), rot: sofa.c.rot }, v }; break; }
        }
        if (table) {
          commit(R, table.c);
          items.push(put(R, F.mejaKopi(table.v.w, table.v.d), table.c, { nama: 'Meja kopi' }));
          rep.placed.push({ nama: 'Meja kopi', alasan: 'di antara sofa dan TV, sisa jalur ±45 cm' });
          const rw = Math.min(sofa.v.w + 0.2, 2.0), rd = Math.min(1.4, sofa.c.gap - 0.1);
          const rc = sofa.c.c.clone().add(new THREE.Vector3(nx * (sofa.v.d / 2 + rd / 2 - 0.15), 0, nz * (sofa.v.d / 2 + rd / 2 - 0.15)));
          items.push(put(R, F.karpet(rw, rd), { c: rc, rot: sofa.c.rot }, { nama: 'Karpet' }));
        } else rep.skipped.push({ nama: 'Meja kopi', alasan: 'jarak sofa ke TV terlalu sempit' });
        // lampu berdiri di samping sofa
        const lamp = best(wallCandidates(R, { w: 0.4, d: 0.4, h: 1.6, slim: true }), c => ({ s: -dist2(c.c, sofa.c.c) + (dist2(c.c, sofa.c.c) < sofa.v.w / 2 + 0.6 ? 2 : 0), why: 'di samping sofa untuk cahaya redup saat menonton' }));
        if (lamp) { commit(R, lamp.c); items.push(put(R, F.lampuBerdiri(), lamp.c, { nama: 'Lampu berdiri' })); rep.placed.push({ nama: 'Lampu berdiri', alasan: lamp.why }); }
        else rep.skipped.push({ nama: 'Lampu berdiri', alasan: 'tidak ada tempat kosong di samping sofa' });
        return items;
      },
    },

    gaming: {
      nama: 'Gaming Room',
      run(R, rep) {
        const items = [];
        let desk = null;
        for (const v of [{ w: 1.4, d: 0.7 }, { w: 1.2, d: 0.6 }, { w: 1.0, d: 0.55 }]) {
          desk = best(wallCandidates(R, { ...v, h: 0.75, front: 0.9 }), c => {
            let s = R.sides[c.side].len * 0.3; const why = [];
            if (winOn(R, c.side)) s -= 3; else why.push('dinding tanpa jendela');
            if (winOn(R, SIDES[c.side].opp)) s -= 1.5; else why.push('tidak ada cahaya dari belakang yang memantul di monitor');
            if (R.doors.some(d => d.side === SIDES[c.side].opp)) s -= 0.8;
            return { s, why: why.join(', ') || 'dinding paling lapang' };
          });
          if (desk) { desk.v = v; break; }
        }
        if (!desk) { rep.skipped.push({ nama: 'Meja gaming', alasan: 'tidak ada dinding kosong yang cukup' }); return items; }
        commit(R, desk.c);
        const g = put(R, F.meja(desk.v.w, desk.v.d, 0.75, 'black', 'black'), desk.c, { nama: 'Meja gaming' });
        const two = desk.v.w >= 1.2;
        if (two) { attach(g, F.monitor(27), -0.32, 0.75, -desk.v.d / 2 + 0.2, 0.18); attach(g, F.monitor(24), 0.36, 0.75, -desk.v.d / 2 + 0.2, -0.25); }
        else attach(g, F.monitor(27), 0, 0.75, -desk.v.d / 2 + 0.2);
        attach(g, F.keyboard(), 0, 0.75, 0.1);
        attach(g, F.pc(), desk.v.w / 2 - 0.14, 0.75, -desk.v.d / 2 + 0.25);
        // strip LED di dinding belakang meja
        const led = F.led(desk.v.w); attach(g, led, 0, 0.85, -desk.v.d / 2 - 0.006);
        const led2 = F.led(desk.v.w, 'ledC'); attach(g, led2, 0, 0.72, -desk.v.d / 2 + 0.01);
        g.userData.lights = [{ color: '#ff3fd2', intensity: 2.5, x: -0.4, y: 1.2, z: -desk.v.d / 2 + 0.15, dist: 3 }, { color: '#2fe3ff', intensity: 2.5, x: 0.4, y: 1.2, z: -desk.v.d / 2 + 0.15, dist: 3 }];
        items.push(g);
        rep.placed.push({ nama: `Meja gaming ${Math.round(desk.v.w * 100)} cm + ${two ? '2 monitor' : 'monitor'} + PC + LED`, alasan: desk.why });
        const chair = F.kursiKerja(true); chair.position.set(desk.c.c.x + desk.c.n[0] * (desk.v.d / 2 + 0.34), R.y0, desk.c.c.z + desk.c.n[1] * (desk.v.d / 2 + 0.34));
        chair.rotation.y = desk.c.rot + Math.PI; chair.userData.nama = 'Kursi gaming'; items.push(chair);
        rep.placed.push({ nama: 'Kursi gaming', alasan: 'di depan meja, ruang gerak 90 cm' });
        const shelf = best(wallCandidates(R, { w: 0.8, d: 0.35, h: 1.6, tall: true, front: 0.5 }), c => ({ s: dist2(c.c, desk.c.c), why: c.side === SIDES[desk.c.side].opp ? 'di belakang kursi, jadi latar saat streaming' : 'di dinding kosong lain' }));
        if (shelf) { commit(R, shelf.c); items.push(put(R, F.rakBuku(0.8, 1.6, 0.35, 'black', 9), shelf.c, { nama: 'Rak koleksi' })); rep.placed.push({ nama: 'Rak koleksi/konsol', alasan: shelf.why }); }
        else rep.skipped.push({ nama: 'Rak koleksi', alasan: 'tidak ada dinding kosong tersisa' });
        const bag = best(wallCandidates(R, { w: 0.8, d: 0.8, h: 0.5 }), c => {
          const S = R.sides[c.side], corner = Math.min(c.t, S.len - c.t) < 0.5;
          return { s: (corner ? 2 : 0) + dist2(c.c, desk.c.c) * 0.3, why: 'di sudut untuk santai main konsol' };
        });
        if (bag) { commit(R, bag.c); items.push(put(R, F.beanbag(), bag.c, { nama: 'Bean bag' })); rep.placed.push({ nama: 'Bean bag', alasan: bag.why }); }
        else rep.skipped.push({ nama: 'Bean bag', alasan: 'ruangan sudah penuh, sisa lantai dipakai untuk jalur' });
        return items;
      },
    },

    kamar: {
      nama: 'Kamar Tidur',
      run(R, rep) {
        const items = [], D = 2.08, SIDE = 0.55;
        const VAR = [{ w: 1.6, nama: 'Tempat tidur queen 160×200' }, { w: 1.2, nama: 'Tempat tidur 120×200' }, { w: 0.9, nama: 'Tempat tidur single 90×200' }];
        // jalur 55 cm di sisi kasur (mulai 45 cm dari dinding kepala, area nakas tidak dihitung)
        const sideRect = (c, W, sign) => { const t0 = sign < 0 ? c.t - W / 2 - SIDE : c.t + W / 2; return rectOn(R, c.side, t0, t0 + SIDE, 0.45, D); };
        const findBed = (v, foot) => {
          const W = v.w + 0.06;
          const sc = (c) => {
            const open = [-1, 1].filter(sg => free(R, sideRect(c, W, sg), 1));
            if (!open.length) return null;                        // kasur harus bisa dinaiki dari minimal satu sisi
            if (v.w >= 1.4 && open.length < 2) return null;       // kasur ganda: dua orang naik dari dua sisi
            let s = open.length * 2; const why = [];
            if (open.length === 2) { s += 1 - Math.abs(c.t - R.sides[c.side].len / 2) / R.sides[c.side].len * 2; why.push('akses dari dua sisi'); }
            else why.push('satu sisi menempel dinding agar lantai lebih lega');
            const span = (d) => { const a = c.t - W / 2, b = c.t + W / 2; return d.side === SIDES[c.side].opp && d.b > a && d.a < b; };
            if (R.doors.some(span)) s -= 1.5; else why.push('kaki kasur tidak lurus ke arah pintu');
            if (R.doors.some(d => d.side === c.side)) s -= 0.5; else why.push('pintu terlihat dari kasur');
            if (adj(c.side).some(a => winOn(R, a))) { s += 0.8; why.push('cahaya jendela dari samping, tidak silau di wajah'); }
            const dd = R.doors.reduce((mn, d) => Math.min(mn, dist2(c.c, d.p)), Infinity);
            if (isFinite(dd)) s += Math.min(dd, 3) * 0.3;
            return { s, why: why.join(', '), open };
          };
          // semua posisi yang sah, urut dari skor terbaik (bukan hanya satu) agar bisa dicek bersama lemari
          return wallCandidates(R, { w: W, d: D, h: 1.08, front: foot }).map(c => { const r = sc(c); return r && { ...r, c }; }).filter(Boolean).sort((a, b) => b.s - a.s);
        };
        const findWardrobe = () => {
          for (const w of [1.6, 1.2, 1.0, 0.8]) {
            const wd = best(wallCandidates(R, { w, d: 0.6, h: 2.1, tall: true, front: 0.55 }), c => {
              const S = R.sides[c.side], corner = Math.min(c.t, S.len - c.t) - w / 2 < 0.08;
              const dd = R.doors.reduce((mn, d) => Math.min(mn, dist2(c.c, d.p)), Infinity);
              const why = [];
              let s = 0;
              if (corner) { s += 1.2; why.push('di sudut agar tengah kamar lapang'); }
              if (isFinite(dd) && dd < 2.2) { s += 1; why.push('dekat pintu, mudah dijangkau'); }
              return { s: s - (isFinite(dd) ? dd * 0.2 : 0), why: why.join(', ') || 'di dinding kosong yang tersisa' };
            });
            if (wd) { wd.w = w; return wd; }
          }
          return null;
        };
        const commitBed = (b) => { commit(R, b.c); for (const sg of b.open) mark(R, sideRect(b.c, b.v.w + 0.06, sg), 1); };

        // 1. kasur: coba ukuran terbesar yang masih menyisakan tempat untuk lemari
        const snap = R.grid.slice();
        let chosen = null, first = null;
        search: for (const foot of [0.6, 0.45]) for (const v of VAR) {
          const list = findBed(v, foot);
          for (const b of list.slice(0, 80)) {
            Object.assign(b, { v, foot });
            if (!first) first = b;
            commitBed(b);
            const ok = findWardrobe(); R.grid.set(snap);
            if (ok) { chosen = b; break search; }
          }
        }
        const bed = chosen || first;
        if (!bed) { rep.skipped.push({ nama: 'Tempat tidur', alasan: 'tidak ada dinding polos ≥1 m dengan ruang 2,7 m di depannya' }); return items; }
        commitBed(bed);
        items.push(put(R, F.kasur(bed.v.w), bed.c, { nama: bed.v.nama }));
        let why = bed.why + (bed.foot < 0.6 ? '; jalur di kaki kasur hanya 45 cm' : ', jalur 60 cm di kaki kasur');
        if (first && chosen && first.v.w > chosen.v.w) why += `; dipilih ${Math.round(chosen.v.w * 100)} cm (bukan ${Math.round(first.v.w * 100)} cm) supaya lemari tetap muat`;
        rep.placed.push({ nama: bed.v.nama, alasan: why });

        // 2. lemari pakaian (sebelum nakas: lemari lebih penting)
        const wd = findWardrobe();
        if (wd) {
          commit(R, wd.c);
          items.push(put(R, F.lemari(wd.w), wd.c, { nama: 'Lemari pakaian' }));
          rep.placed.push({ nama: `Lemari pakaian ${Math.round(wd.w * 100)} cm (${Math.min(4, Math.max(2, Math.round(wd.w / 0.5)))} pintu, 1 bercermin)`, alasan: wd.why + ', ruang buka pintu 55 cm' });
        } else rep.skipped.push({ nama: 'Lemari pakaian', alasan: 'tidak ada dinding polos ≥80 cm dengan ruang buka pintu 55 cm' });

        // 3. karpet di bawah 2/3 bagian bawah kasur, dipotong agar tidak menembus dinding
        {
          const S = R.sides[bed.c.side];
          const t0 = Math.max(0.05, bed.c.t - bed.v.w / 2 - 0.5), t1 = Math.min(S.len - 0.05, bed.c.t + bed.v.w / 2 + 0.5);
          const d0 = D * 0.4, d1 = Math.min(S.depthMax - 0.05, D + 0.5);
          if (t1 - t0 > 0.8 && d1 - d0 > 0.6) {
            const r = rectOn(R, bed.c.side, t0, t1, d0, d1);
            items.push(put(R, F.karpet(t1 - t0, d1 - d0, 'rugK', 'rugK2'), { c: center(r), rot: bed.c.rot }, { nama: 'Karpet' }));
          }
        }
        // 4. nakas + lampu tidur di kiri-kanan kepala kasur
        let nk = 0;
        for (const sg of [-1, 1]) {
          const tc = bed.c.t + sg * ((bed.v.w + 0.06) / 2 + 0.29); // celah 6 cm (> 1 sel grid)
          if (!wallOk(R, bed.c.side, tc - 0.225, tc + 0.225, ['solid', 'window'])) continue;
          const foot = rectOn(R, bed.c.side, tc - 0.225, tc + 0.225, 0, 0.4);
          if (!free(R, foot)) continue;
          const c = { foot, c: center(foot), rot: bed.c.rot };
          commit(R, c);
          const g = put(R, F.nakas(), c, { nama: 'Nakas' });
          attach(g, F.lampuTidur(), 0.05, 0.52, -0.03);
          items.push(g); nk++;
        }
        if (nk) rep.placed.push({ nama: `${nk === 2 ? '2 nakas' : 'Nakas'} + lampu tidur`, alasan: nk === 2 ? 'di kiri-kanan kepala kasur, lampu baca untuk masing-masing sisi' : 'di sisi kepala kasur yang masih kosong (sisi satunya mepet pintu, dinding, atau lemari)' });
        else rep.skipped.push({ nama: 'Nakas', alasan: 'sisi kepala kasur terhalang dinding/pintu' });

        // 5. meja rias + bangku: cermin butuh dinding polos, cahaya idealnya dari samping
        let vanity = null;
        for (const w of [0.9, 0.7]) {
          vanity = best(wallCandidates(R, { w, d: 0.42, h: 1.8, tall: true, front: 0.6 }), c => {
            const wdist = nearestWin(R, c.c);
            const side = adj(c.side).some(a => winOn(R, a));
            return { s: (isFinite(wdist) ? 3 - wdist : 0) + (side ? 1.5 : 0) - (dist2(c.c, bed.c.c) < 1 ? 1 : 0), why: side ? 'cahaya alami dari samping, wajah tidak gelap di cermin' : 'di dinding polos yang tersisa' };
          });
          if (vanity) { vanity.w = w; break; }
        }
        if (vanity) {
          commit(R, vanity.c);
          items.push(put(R, F.mejaRias(vanity.w), vanity.c, { nama: 'Meja rias' }));
          const st = F.bangku(), [nx, nz] = vanity.c.n;
          st.position.set(vanity.c.c.x + nx * 0.42, R.y0, vanity.c.c.z + nz * 0.42); st.userData.nama = 'Bangku rias'; items.push(st);
          rep.placed.push({ nama: `Meja rias ${Math.round(vanity.w * 100)} cm + cermin + bangku`, alasan: vanity.why });
        } else rep.skipped.push({ nama: 'Meja rias', alasan: 'dinding polos sudah terpakai kasur & lemari' });

        // 6. tanaman di sudut dekat jendela, kalau masih ada tempat
        const plant = best(wallCandidates(R, { w: 0.4, d: 0.4, h: 1.0, slim: true }), c => {
          const S = R.sides[c.side], corner = Math.min(c.t, S.len - c.t) < 0.35, wdist = nearestWin(R, c.c);
          if (!corner) return null;
          return { s: isFinite(wdist) ? 3 - wdist : 0, why: 'di sudut dekat jendela' };
        });
        if (plant) { commit(R, plant.c); items.push(put(R, F.tanaman(0.9), plant.c, { nama: 'Tanaman' })); rep.placed.push({ nama: 'Tanaman hias', alasan: plant.why }); }
        return items;
      },
    },
  };

  // ------------------------------------------------------------ API
  function clear(kode) {
    const old = placedByRoom[kode]; if (!old) return;
    scene.remove(old.group);
    old.meshes.forEach(m => { const i = colliders.indexOf(m); if (i >= 0) colliders.splice(i, 1); });
    old.group.traverse(o => { if (o.isMesh) o.geometry.dispose(); });
    delete placedByRoom[kode];
  }

  function apply(kode, paketId) {
    clear(kode);
    const R = analyze(kode);
    const P = PAKET[paketId];
    const rep = { ruang: kode, paket: P?.nama, placed: [], skipped: [], ukuran: R ? `${R.W.toFixed(2)} × ${R.D.toFixed(2)} m` : '' };
    if (!R || !P) { rep.skipped.push({ nama: 'Paket', alasan: 'ruangan ini tidak punya lantai yang bisa diisi' }); return rep; }
    const items = P.run(R, rep);
    const group = new THREE.Group(); group.name = `PAKET_${paketId}_${kode}`;
    const meshes = [];
    items.forEach((it, i) => {
      group.add(it);
      const lights = [...(it.userData.lights || [])];
      it.traverse(o => {
        if (o.isMesh) { onMaterial?.(o.material); if (!it.userData.noCollide && !o.parent.userData.noCollide) meshes.push(o); }
        if (o.userData.light) lights.push({ ...o.userData.light, obj: o });
      });
      for (const L of lights) {
        const pl = new THREE.PointLight(L.color, L.intensity, L.dist, 2);
        pl.position.set(L.x || 0, L.y, L.z || 0);
        (L.obj || it).add(pl);
      }
      // animasi muncul satu per satu
      const y = it.position.y; it.position.y = y + 0.6; it.scale.setScalar(0.9);
      tweens.push({ obj: it, y, t: -i * 0.12 });
    });
    scene.add(group);
    meshes.forEach(m => colliders.push(m));
    placedByRoom[kode] = { group, meshes, paketId };
    rep.R = R;
    return rep;
  }

  function update(dt) {
    for (let i = tweens.length - 1; i >= 0; i--) {
      const tw = tweens[i]; tw.t += dt;
      const k = Math.min(Math.max(tw.t / 0.45, 0), 1), e = 1 - Math.pow(1 - k, 3);
      tw.obj.position.y = tw.y + 0.6 * (1 - e);
      tw.obj.scale.setScalar(0.9 + 0.1 * e);
      if (k >= 1) tweens.splice(i, 1);
    }
  }

  return { setAsset: (k, obj) => { assets[k] = obj; }, apply, clear, update, analyze, list: () => Object.entries(PAKET).map(([id, p]) => ({ id, nama: p.nama })), active: (k) => placedByRoom[k]?.paketId };
}
