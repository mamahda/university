// Kehidupan di lingkungan perumahan: warga berjalan, anak bermain di taman, tukang sayur,
// motor & mobil melintas, kucing di depan rumah, kawanan burung, dan suara sekitar (WebAudio
// prosedural: burung & angin di siang hari, jangkrik di malam hari, deru motor yang lewat).
// Semua dibuat dari primitif Three.js (tanpa file aset) -> ringan & bebas lisensi.
import * as THREE from 'three';

const mats = {};
function M(hex, rough = 0.8, metal = 0) {
  const k = hex + rough + metal;
  return mats[k] || (mats[k] = new THREE.MeshStandardMaterial({ color: hex, roughness: rough, metalness: metal }));
}
function mesh(geo, mat, x = 0, y = 0, z = 0) {
  const m = new THREE.Mesh(geo, mat);
  m.position.set(x, y, z); m.castShadow = true; m.receiveShadow = true;
  return m;
}
const cap = (r, l) => new THREE.CapsuleGeometry(r, l, 4, 8);

// ---------------------------------------------------------------- orang
// tinggi ±1,65 m (skala untuk anak). Sendi: bahu & pinggul berupa Group agar bisa diayun.
function orang({ baju = '#e8e4da', celana = '#2d3340', kulit = '#c68e62', rambut = '#1d1712', hijab = null, rok = false, skala = 1 }) {
  const g = new THREE.Group(), body = new THREE.Group();
  g.add(body);
  const legs = [], arms = [];
  for (const s of [-1, 1]) {
    const hip = new THREE.Group(); hip.position.set(s * 0.09, 0.86, 0);
    hip.add(mesh(cap(0.065, 0.36), M(rok ? baju : celana), 0, -0.23, 0));
    hip.add(mesh(cap(0.055, 0.34), M(rok ? kulit : celana), 0, -0.6, 0));
    hip.add(mesh(new THREE.BoxGeometry(0.1, 0.06, 0.24), M('#2a2522'), 0, -0.83, 0.04));
    body.add(hip); legs.push(hip);
    const sh = new THREE.Group(); sh.position.set(s * 0.21, 1.38, 0);
    sh.add(mesh(cap(0.05, 0.24), M(baju), 0, -0.15, 0));
    sh.add(mesh(cap(0.043, 0.22), M(hijab ? baju : kulit), 0, -0.43, 0));
    body.add(sh); arms.push(sh);
  }
  body.add(mesh(cap(0.17, 0.32), M(baju), 0, 1.18, 0));                   // badan
  body.add(mesh(new THREE.CylinderGeometry(0.15, 0.17, 0.2, 10), M(rok ? baju : celana), 0, 0.92, 0));
  if (rok) body.add(mesh(new THREE.CylinderGeometry(0.17, 0.27, 0.62, 12), M(baju), 0, 0.6, 0));   // gamis/rok
  const head = new THREE.Group(); head.position.y = 1.6; body.add(head);
  head.add(mesh(new THREE.SphereGeometry(0.105, 14, 10), M(kulit)));
  if (hijab) {
    head.add(mesh(new THREE.SphereGeometry(0.122, 14, 10, 0, Math.PI * 2, 0, Math.PI * 0.62), M(hijab), 0, 0.01, -0.012));
    head.add(mesh(new THREE.CylinderGeometry(0.11, 0.22, 0.24, 14), M(hijab), 0, -0.17, 0));
  } else {
    const hair = mesh(new THREE.SphereGeometry(0.112, 14, 10, 0, Math.PI * 2, 0, Math.PI * 0.5), M(rambut), 0, 0.012, -0.01);
    hair.rotation.x = -0.25; head.add(hair);
  }
  g.scale.setScalar(skala);
  g.userData = { body, legs, arms, head, phase: Math.random() * 6 };
  return g;
}
function pose(p, speed, dt, run = false) {
  const u = p.userData;
  u.phase += dt * (run ? 9 : 6.2) * Math.min(1, speed / (run ? 2.8 : 1.2));
  const a = speed > 0.05 ? (run ? 0.8 : 0.45) : 0;
  const s = Math.sin(u.phase);
  u.legs[0].rotation.x = s * a; u.legs[1].rotation.x = -s * a;
  u.arms[0].rotation.x = -s * a * 0.8; u.arms[1].rotation.x = s * a * 0.8;
  if (run) { u.arms[0].rotation.z = 0; u.arms.forEach(x => (x.rotation.x -= 0.6)); }
  u.body.position.y = speed > 0.05 ? Math.abs(Math.cos(u.phase)) * (run ? 0.06 : 0.025) : 0;
}

// ---------------------------------------------------------------- kendaraan
function wheel(r, w) {
  const g = new THREE.Group();
  const t = mesh(new THREE.CylinderGeometry(r, r, w, 16), M('#1b1b1b', 0.9)); t.rotation.z = Math.PI / 2; g.add(t);
  const h = mesh(new THREE.CylinderGeometry(r * 0.55, r * 0.55, w + 0.01, 10), M('#b6b9bc', 0.3, 0.9)); h.rotation.z = Math.PI / 2; g.add(h);
  return g;
}
function motor(cat, rider) {
  const g = new THREE.Group(), wheels = [];
  const add = (geo, m, x, y, z) => { const o = mesh(geo, m, x, y, z); g.add(o); return o; };
  add(new THREE.BoxGeometry(0.32, 0.32, 0.9), M(cat, 0.3, 0.4), 0, 0.46, -0.1);
  add(new THREE.BoxGeometry(0.28, 0.1, 0.72), M('#202020'), 0, 0.67, -0.14);
  add(new THREE.BoxGeometry(0.22, 0.14, 0.36), M(cat, 0.3, 0.4), 0, 0.32, 0.42);
  add(new THREE.BoxGeometry(0.38, 0.62, 0.15), M(cat, 0.3, 0.4), 0, 0.66, 0.6);
  add(new THREE.BoxGeometry(0.66, 0.04, 0.04), M('#202020'), 0, 1.08, 0.55);
  const lamp = add(new THREE.BoxGeometry(0.14, 0.09, 0.03), new THREE.MeshStandardMaterial({ color: '#fff', emissive: '#fff4d8', emissiveIntensity: 0 }), 0, 0.92, 0.68);
  for (const z of [-0.5, 0.62]) { const w = wheel(0.2, 0.09); w.position.set(0, 0.2, z); g.add(w); wheels.push(w); }
  if (rider) {
    rider.position.set(0, 0.0, -0.18);
    const u = rider.userData;
    u.legs.forEach(l => { l.rotation.x = -1.35; l.position.y = 0.72; });
    u.arms.forEach(a => { a.rotation.x = -1.05; });
    u.body.position.y = -0.12;
    // helm
    u.head.add(mesh(new THREE.SphereGeometry(0.14, 14, 10, 0, Math.PI * 2, 0, Math.PI * 0.6), M('#c8302a', 0.3), 0, 0.02, 0));
    g.add(rider);
  }
  g.userData = { wheels, lamp, r: 0.2 };
  return g;
}
function mobil(cat) {
  const g = new THREE.Group(), wheels = [];
  const add = (geo, m, x, y, z) => { const o = mesh(geo, m, x, y, z); g.add(o); return o; };
  add(new THREE.BoxGeometry(1.68, 0.62, 3.9), M(cat, 0.25, 0.5), 0, 0.6, 0);
  add(new THREE.BoxGeometry(1.48, 0.58, 2.2), M('#10161a', 0.05, 0.5), 0, 1.18, -0.25);
  add(new THREE.BoxGeometry(1.44, 0.05, 2.0), M(cat, 0.25, 0.5), 0, 1.49, -0.3);
  const lamp = new THREE.MeshStandardMaterial({ color: '#fff', emissive: '#fff4d8', emissiveIntensity: 0 });
  const tail = new THREE.MeshStandardMaterial({ color: '#7a120c', emissive: '#ff2a1a', emissiveIntensity: 0 });
  for (const s of [-1, 1]) { add(new THREE.BoxGeometry(0.34, 0.1, 0.03), lamp, s * 0.6, 0.74, 1.96); add(new THREE.BoxGeometry(0.28, 0.14, 0.03), tail, s * 0.64, 0.78, -1.96); }
  for (const x of [-0.72, 0.72]) for (const z of [-1.22, 1.22]) { const w = wheel(0.31, 0.2); w.position.set(x, 0.31, z); g.add(w); wheels.push(w); }
  g.userData = { wheels, lamp, tail, r: 0.31 };
  return g;
}

// ---------------------------------------------------------------- kucing & burung
function kucing() {
  const g = new THREE.Group(), fur = M('#d08a3e', 0.9), dark = M('#9a5a26', 0.9);
  const body = mesh(new THREE.SphereGeometry(0.1, 12, 8), fur, 0, 0.17, 0); body.scale.set(0.9, 0.9, 2.1); g.add(body);
  const head = new THREE.Group(); head.position.set(0, 0.26, 0.2); g.add(head);
  head.add(mesh(new THREE.SphereGeometry(0.075, 12, 8), fur));
  for (const s of [-1, 1]) { const e = mesh(new THREE.ConeGeometry(0.03, 0.06, 4), dark, s * 0.042, 0.07, -0.005); head.add(e); }
  const legs = [];
  for (const [x, z] of [[-0.05, 0.12], [0.05, 0.12], [-0.05, -0.12], [0.05, -0.12]]) { const l = mesh(cap(0.022, 0.1), fur, x, 0.07, z); g.add(l); legs.push(l); }
  const tail = [];
  let parent = g; let p = new THREE.Vector3(0, 0.2, -0.2);
  for (let i = 0; i < 5; i++) {
    const s = new THREE.Group(); s.position.copy(p); parent.add(s);
    s.add(mesh(cap(0.018, 0.06), i % 2 ? dark : fur, 0, 0.04, 0));
    tail.push(s); parent = s; p = new THREE.Vector3(0, 0.07, 0);
  }
  g.userData = { body, head, legs, tail };
  return g;
}
function burung() {
  const g = new THREE.Group(), m = M('#2b2a28', 0.8);
  const b = mesh(new THREE.SphereGeometry(0.05, 8, 6), m); b.scale.set(1, 0.8, 2.2); g.add(b);
  const wings = [];
  for (const s of [-1, 1]) {
    const w = new THREE.Group(); g.add(w);
    const geo = new THREE.BufferGeometry();
    geo.setAttribute('position', new THREE.Float32BufferAttribute([0, 0, 0.06, s * 0.28, 0, -0.02, 0, 0, -0.06], 3));
    geo.computeVertexNormals();
    const wm = new THREE.Mesh(geo, new THREE.MeshStandardMaterial({ color: '#2b2a28', side: THREE.DoubleSide, roughness: 0.9 }));
    w.add(wm); wings.push(w);
  }
  g.userData = { wings, s: wings };
  return g;
}

// ---------------------------------------------------------------- suara prosedural
function createSound() {
  let ctx = null, master, dayBus, nightBus, windG, motorV = [], on = false, nextChirp = 0, crick = null;
  function init() {
    ctx = new (window.AudioContext || window.webkitAudioContext)();
    master = ctx.createGain(); master.gain.value = 0; master.connect(ctx.destination);
    dayBus = ctx.createGain(); dayBus.connect(master);
    nightBus = ctx.createGain(); nightBus.connect(master);
    // angin: derau putih difilter lolos-rendah
    const len = ctx.sampleRate * 2, buf = ctx.createBuffer(1, len, ctx.sampleRate), d = buf.getChannelData(0);
    for (let i = 0; i < len; i++) d[i] = Math.random() * 2 - 1;
    const n = ctx.createBufferSource(); n.buffer = buf; n.loop = true;
    const lp = ctx.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = 380;
    windG = ctx.createGain(); windG.gain.value = 0.05;
    n.connect(lp).connect(windG).connect(master); n.start();
    // jangkrik: nada tinggi yang dipotong-potong (AM) cepat
    const o = ctx.createOscillator(); o.frequency.value = 4400;
    const am = ctx.createGain(); am.gain.value = 0;
    const lfo = ctx.createOscillator(); lfo.type = 'square'; lfo.frequency.value = 28;
    const lfoG = ctx.createGain(); lfoG.gain.value = 0.5;
    lfo.connect(lfoG).connect(am.gain);
    const env = ctx.createGain(); env.gain.value = 0.02;
    o.connect(am).connect(env).connect(nightBus); o.start(); lfo.start();
    const o2 = ctx.createOscillator(); o2.frequency.value = 5100;
    const am2 = ctx.createGain(); am2.gain.value = 0;
    const lfo2 = ctx.createOscillator(); lfo2.type = 'square'; lfo2.frequency.value = 23;
    const l2 = ctx.createGain(); l2.gain.value = 0.5; lfo2.connect(l2).connect(am2.gain);
    const p2 = ctx.createStereoPanner(); p2.pan.value = 0.6;
    const e2 = ctx.createGain(); e2.gain.value = 0.012;
    o2.connect(am2).connect(e2).connect(p2).connect(nightBus); o2.start(); lfo2.start();
    crick = { env, e2 };
    // suara mesin untuk tiap motor yang lewat
    for (let i = 0; i < 3; i++) {
      const s = ctx.createOscillator(); s.type = 'sawtooth'; s.frequency.value = 70;
      const f = ctx.createBiquadFilter(); f.type = 'lowpass'; f.frequency.value = 520;
      const g = ctx.createGain(); g.gain.value = 0;
      const pan = ctx.createStereoPanner();
      s.connect(f).connect(g).connect(pan).connect(master); s.start();
      motorV.push({ s, g, pan });
    }
  }
  function chirp(t) {
    const pan = ctx.createStereoPanner(); pan.pan.value = Math.random() * 1.6 - 0.8;
    const g = ctx.createGain(); g.connect(pan).connect(dayBus);
    const n = 2 + Math.floor(Math.random() * 4), f0 = 2600 + Math.random() * 1800;
    for (let i = 0; i < n; i++) {
      const o = ctx.createOscillator(); o.type = 'sine';
      const t0 = t + i * (0.09 + Math.random() * 0.05), d = 0.05 + Math.random() * 0.07;
      o.frequency.setValueAtTime(f0, t0); o.frequency.exponentialRampToValueAtTime(f0 * (1.25 + Math.random() * 0.4), t0 + d);
      const eg = ctx.createGain(); eg.gain.setValueAtTime(0, t0); eg.gain.linearRampToValueAtTime(0.05, t0 + 0.01); eg.gain.exponentialRampToValueAtTime(0.0005, t0 + d);
      o.connect(eg).connect(g); o.start(t0); o.stop(t0 + d + 0.02);
    }
  }
  return {
    get on() { return on; },
    toggle() {
      if (!ctx) init();
      on = !on;
      if (ctx.state === 'suspended') ctx.resume();
      master.gain.setTargetAtTime(on ? 0.9 : 0, ctx.currentTime, 0.3);
      return on;
    },
    update(dark, inside, motors, cam) {
      if (!ctx || !on) return;
      const t = ctx.currentTime, k = inside ? 0.35 : 1;
      dayBus.gain.setTargetAtTime((1 - dark) * k, t, 0.5);
      nightBus.gain.setTargetAtTime(dark * k * (0.7 + 0.3 * Math.sin(t * 0.37)), t, 0.5);
      windG.gain.setTargetAtTime(0.035 * k, t, 0.5);
      if (t > nextChirp) { if (dark < 0.7) chirp(t + 0.02); nextChirp = t + 0.4 + Math.random() * 2.6; }
      motors.forEach((m, i) => {
        const v = motorV[i]; if (!v) return;
        if (!m || !m.visible) { v.g.gain.setTargetAtTime(0, t, 0.2); return; }
        const d = m.position.distanceTo(cam.position);
        v.g.gain.setTargetAtTime(0.09 * k / (1 + d * d / 60), t, 0.1);
        v.s.frequency.setTargetAtTime(62 + m.userData.speed * 4 + Math.sin(t * 9) * 3, t, 0.1);
        const rel = m.position.clone().sub(cam.position); const right = new THREE.Vector3(1, 0, 0).applyQuaternion(cam.quaternion);
        v.pan.pan.setTargetAtTime(Math.max(-1, Math.min(1, rel.dot(right) / (d + 0.5))), t, 0.1);
      });
    },
  };
}

// ---------------------------------------------------------------- utama
export function createKehidupan(scene) {
  const root = new THREE.Group(); root.name = 'KEHIDUPAN'; scene.add(root);
  const walkers = [];
  // jalur pejalan kaki di tepi jalan (z = -y Blender: aspal z 0,45..7)
  const addWalker = (opt, lane, x0, x1, speed, run = false, companion = null) => {
    const p = orang(opt); root.add(p);
    const w = { p, lane, x0, x1, speed, run, x: x0 + Math.random() * (x1 - x0), dir: Math.random() < 0.5 ? 1 : -1, pause: 0, companion };
    walkers.push(w);
    return w;
  };
  addWalker({ baju: '#f1efe9', celana: '#3a3f4a', kulit: '#b9805a' }, 1.05, -22, 33, 1.15);
  const ibu = addWalker({ baju: '#6e2f3a', hijab: '#2f6d6a', rok: true, kulit: '#c99470' }, 6.35, -22, 33, 0.95);
  const anak = orang({ baju: '#f2c230', celana: '#28508a', kulit: '#c99470', skala: 0.62 }); root.add(anak);
  ibu.companion = anak;
  addWalker({ baju: '#2f7fd6', celana: '#1d1d22', kulit: '#a8714c', rambut: '#111' }, 1.6, -30, 34, 2.7, true);
  // anak-anak berlari keliling jalur paving taman (Three: x 5,6..15,4, z 11..20,4)
  const kids = [0, 0.5].map((off, i) => ({ p: orang({ baju: i ? '#e2463c' : '#3fa45b', celana: '#2c3a66', kulit: '#c48a63', skala: 0.6 }), s: off }));
  kids.forEach(k => root.add(k.p));
  const ring = [new THREE.Vector3(5.6, 0.05, 11.05), new THREE.Vector3(15.4, 0.05, 11.05), new THREE.Vector3(15.4, 0.05, 20.35), new THREE.Vector3(5.6, 0.05, 20.35)];
  const ringLen = 2 * (9.8 + 9.3);
  const ringAt = (s) => {
    let d = ((s % 1) + 1) % 1 * ringLen;
    for (let i = 0; i < 4; i++) {
      const a = ring[i], b = ring[(i + 1) % 4], L = a.distanceTo(b);
      if (d <= L) return { p: a.clone().lerp(b, d / L), dir: b.clone().sub(a).normalize() };
      d -= L;
    }
    return { p: ring[0].clone(), dir: new THREE.Vector3(1, 0, 0) };
  };
  // tukang sayur di samping gerobak (Blender x 18,7 y -6,65 -> Three z 6,65)
  const sayur = orang({ baju: '#d9d2bf', celana: '#4a4a4a', kulit: '#9c6a48', rambut: '#222' });
  sayur.position.set(19.0, 0.08, 7.3); sayur.rotation.y = Math.PI * 0.9; root.add(sayur);
  // ibu pembeli
  const pembeli = orang({ baju: '#c7a0d8', hijab: '#f0e2c8', rok: true, kulit: '#c99470' });
  pembeli.position.set(18.2, 0.01, 5.9); pembeli.rotation.y = 0.2; root.add(pembeli);
  // kendaraan
  const motors = [];
  const motorCols = ['#1a1a1d', '#c3262b', '#e8e8e8', '#2a4f8a'];
  for (let i = 0; i < 2; i++) {
    const r = orang({ baju: ['#3b5d8f', '#272727', '#7a3b2c'][i], celana: '#26262b', kulit: '#a8714c' });
    const m = motor(motorCols[i % 4], r);
    m.visible = false; m.userData.wait = 3 + i * 9 + Math.random() * 6; root.add(m); motors.push(m);
  }
  const car = mobil('#d9dadc'); car.visible = false; car.userData.wait = 40; root.add(car);
  const spawn = (v, isCar) => {
    const east = Math.random() < 0.5;
    v.userData.dir = east ? 1 : -1;
    v.userData.speed = isCar ? 5 + Math.random() * 2 : 6 + Math.random() * 3;
    v.position.set(east ? -49 : 40, 0.01, east ? (isCar ? 2.6 : 2.2) : (isCar ? 4.9 : 5.3));   // lajur kiri (Indonesia)
    v.rotation.y = east ? Math.PI / 2 : -Math.PI / 2;
    v.visible = true;
  };
  // kucing berjalan di atas bak tanaman depan Rumah A (Blender x 3,2..6,8, tinggi 0,3)
  const cat = kucing(); root.add(cat);
  const catS = { x: 4, dir: 1, sit: 2 };
  cat.position.set(4, 0.3, -0.06);
  // burung
  const flock = [];
  for (let i = 0; i < 5; i++) { const b = burung(); root.add(b); flock.push({ b, ph: i * 0.6, r: 18 + Math.random() * 10, h: 16 + Math.random() * 6, o: Math.random() * 6 }); }

  const sound = createSound();
  let t = 0, enabled = true;

  function update(dt, { dark = 0, camera, inside = false } = {}) {
    t += dt;
    root.visible = enabled;
    if (!enabled) { sound.update(dark, inside, [], camera); return; }
    // pejalan kaki: pulang-pergi, sesekali berhenti (malam: lebih jarang yang keluar)
    for (const w of walkers) {
      const active = dark < 0.8 || w === walkers[0];
      w.p.visible = active; if (w.companion) w.companion.visible = active;
      if (!active) continue;
      let sp = w.speed;
      if (w.pause > 0) { w.pause -= dt; sp = 0; }
      else if (Math.random() < dt * 0.02 && !w.run) w.pause = 2 + Math.random() * 3;
      w.x += w.dir * sp * dt;
      if (w.x > w.x1 || w.x < w.x0) { w.dir *= -1; w.x = Math.max(w.x0, Math.min(w.x1, w.x)); }
      w.p.position.set(w.x, 0.01, w.lane);
      const goal = w.dir > 0 ? Math.PI / 2 : -Math.PI / 2;
      w.p.rotation.y += (goal - w.p.rotation.y) * Math.min(1, dt * 4);
      pose(w.p, sp, dt, w.run);
      if (w.companion) {
        const c = w.companion;
        c.position.set(w.x - w.dir * 0.15, 0.01, w.lane - 0.55);
        c.rotation.y = w.p.rotation.y;
        pose(c, sp * 1.6, dt);
        c.userData.arms[0].rotation.x = -0.9;   // bergandengan tangan
        w.p.userData.arms[1].rotation.x = -0.4;
      }
    }
    for (const k of kids) {
      k.p.visible = dark < 0.6;
      const r = ringAt(t * 0.035 + k.s);
      k.p.position.copy(r.p);
      k.p.rotation.y = Math.atan2(r.dir.x, r.dir.z);
      pose(k.p, 2.4, dt, true);
    }
    // tukang sayur & pembeli: gerak kecil (menoleh, tangan)
    sayur.visible = pembeli.visible = dark < 0.5;
    sayur.userData.head.rotation.y = Math.sin(t * 0.7) * 0.4;
    sayur.userData.arms[1].rotation.x = -0.5 + Math.sin(t * 1.3) * 0.25;
    pembeli.userData.arms[0].rotation.x = -0.6 + Math.sin(t * 0.9 + 1) * 0.15;
    pembeli.userData.head.rotation.x = Math.sin(t * 0.5) * 0.08;
    // motor & mobil
    for (const v of [...motors, car]) {
      const u = v.userData, isCar = v === car;
      if (!v.visible) { u.wait -= dt; if (u.wait <= 0) spawn(v, isCar); continue; }
      // pelan di polisi tidur (x Blender -12 dan 20)
      const near = Math.min(Math.abs(v.position.x + 12), Math.abs(v.position.x - 20));
      const sp = u.speed * (near < 5 ? 0.45 + 0.11 * near : 1);
      v.position.x += u.dir * sp * dt;
      u.wheels.forEach(w => (w.rotation.x += sp * dt / u.r));
      v.position.y = 0.01 + (near < 0.35 ? 0.06 : 0);
      if (u.lamp) u.lamp.emissiveIntensity = dark * 6;
      if (u.tail) u.tail.emissiveIntensity = dark * 3;
      if (v.position.x > 42 || v.position.x < -50) { v.visible = false; u.wait = 12 + Math.random() * (isCar ? 60 : 25); }
    }
    // kucing: jalan pelan di bak tanaman, lalu duduk & mengibas ekor
    const cu = cat.userData;
    if (catS.sit > 0) {
      catS.sit -= dt;
      cu.legs.forEach((l, i) => (l.rotation.x = i > 1 ? -0.9 : 0));
      cu.body.rotation.x = -0.35; cu.body.position.y = 0.15;
    } else {
      catS.x += catS.dir * 0.32 * dt;
      cu.body.rotation.x = 0; cu.body.position.y = 0.17;
      cu.legs.forEach((l, i) => (l.rotation.x = Math.sin(t * 7 + (i % 2) * Math.PI + (i > 1 ? 1.2 : 0)) * 0.5));
      if (catS.x > 6.7 || catS.x < 3.3) { catS.dir *= -1; catS.x = Math.max(3.3, Math.min(6.7, catS.x)); catS.sit = 4 + Math.random() * 6; }
      if (Math.random() < dt * 0.05) catS.sit = 3 + Math.random() * 5;
    }
    cat.position.set(catS.x, 0.3, -0.06);
    cat.rotation.y = catS.dir > 0 ? Math.PI / 2 : -Math.PI / 2;
    cu.tail.forEach((s, i) => { s.rotation.x = -0.35 + (i === 0 ? -0.5 : 0); s.rotation.z = Math.sin(t * 2.2 - i * 0.6) * 0.25; });
    cu.head.rotation.y = Math.sin(t * 0.6) * 0.5;
    // burung berputar di atas perumahan (siang saja)
    for (const f of flock) {
      f.b.visible = dark < 0.55;
      const a = t * 0.12 + f.ph * 0.18;
      f.b.position.set(3.5 + Math.cos(a) * f.r + Math.sin(t * 0.3 + f.o) * 2, f.h + Math.sin(t * 0.8 + f.o) * 1.2, 2 + Math.sin(a) * f.r);
      f.b.rotation.y = -a;
      const fl = Math.sin(t * 11 + f.o) * 0.7;
      f.b.userData.wings[0].rotation.z = fl; f.b.userData.wings[1].rotation.z = -fl;
    }
    sound.update(dark, inside, motors, camera);
  }
  return {
    root, update, sound,
    setEnabled(on) { enabled = on; },
    get enabled() { return enabled; },
  };
}
