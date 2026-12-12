// Lingkungan perumahan (file lingkungan.gltf.json dari build_rumahA.py + lingkungan_perumahan.py)
// - memuat jalan, rumah tetangga, taman bermain, PJU, pepohonan
// - daun bergoyang ditiup angin (shader), normal tajuk tidak dibalik di sisi belakang kartu daun
// - malam: PJU menyala (SpotLight nyata untuk yang dekat rumah), jendela tetangga & lampu teras menyala
import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

// permukaan yang bisa diinjak di mode Jalan / benda yang tidak menghalangi
export const WALK_RE = /^LINGKUNGAN_(Tanah|Jalan|Trotoar_Saluran)$|_(Paving_Tetangga|Rumput_Lingkungan|Pasir|Beton_Lingkungan)$/;
export const NOCOL_RE = /_Kartu_|^LINGKUNGAN_PJU_Lampu|_Kabel$|_Lampu_Teras_Emisi$|_Marka_(Kuning|Hitam)$/;

export const wind = { uTime: { value: 0 }, uWind: { value: 1 } };

// kartu daun: goyang angin di vertex shader (fase dari posisi dunia -> tiap pohon bergerak berbeda)
export function patchLeaf(mat) {
  if (mat.userData.leaf) return;
  mat.userData.leaf = true;
  mat.side = THREE.DoubleSide;
  mat.alphaTest = Math.max(mat.alphaTest || 0, 0.5);
  mat.transparent = false;
  mat.onBeforeCompile = (sh) => {
    sh.uniforms.uTime = wind.uTime; sh.uniforms.uWind = wind.uWind;
    sh.vertexShader = 'uniform float uTime;\nuniform float uWind;\n' + sh.vertexShader.replace('#include <begin_vertex>', `#include <begin_vertex>
      vec4 wp0 = modelMatrix * vec4(transformed, 1.0);
      float ph = wp0.x * 0.37 + wp0.z * 0.23;
      float hh = clamp(wp0.y / 7.0, 0.0, 1.0);
      float gust = 0.65 + 0.35 * sin(uTime * 0.31 + wp0.x * 0.05);
      transformed.x += (sin(uTime * 1.3 + ph) * 0.6 + sin(uTime * 2.9 + ph * 1.9) * 0.25) * uWind * gust * (0.02 + 0.07 * hh);
      transformed.z += cos(uTime * 1.07 + ph * 1.3) * uWind * gust * (0.015 + 0.05 * hh);
      transformed.y += sin(uTime * 3.3 + ph * 2.7) * uWind * 0.012;`);
    // normal kartu = arah keluar dari pusat tajuk; jangan dibalik untuk sisi belakang (tajuk terang merata)
    sh.fragmentShader = sh.fragmentShader.replace('#include <normal_fragment_begin>',
      '#include <normal_fragment_begin>\n  normal = normalize( vNormal );');
  };
  mat.needsUpdate = true;
}

export function loadLingkungan({ scene, url, walkables, colliders, onProgress, onSampingMaterial }) {
  const api = { root: null, ready: null, samping: [], heads: [], spots: [], mats: {} };
  api.ready = new Promise((resolve, reject) => {
    new GLTFLoader().load(url, (g) => {
      const root = g.scene;
      root.name = 'LINGKUNGAN';
      scene.add(root);
      root.updateMatrixWorld(true);
      root.traverse(o => {
        if (!o.isMesh) return;
        const n = o.name, m = o.material;
        if (/^MAT_Kartu_/.test(m.name)) patchLeaf(m);
        o.castShadow = !/^LINGKUNGAN_(Tanah|Jalan|Trotoar_Saluran)$|_Kabel$/.test(n);
        o.receiveShadow = true;
        if (n.startsWith('LINGKUNGAN_TetanggaSamping')) {
          // material sendiri -> bisa ikut dipotong (dollhouse) tanpa memotong rumah lain
          o.material = m.clone(); if (m.userData.leaf) { o.material.userData.leaf = false; patchLeaf(o.material); }
          else if (onSampingMaterial) onSampingMaterial(o.material);
          api.samping.push(o);
        }
        if (n.startsWith('LINGKUNGAN_PJU_Lampu')) api.heads.push(o);
        api.mats[m.name] = m;
        if (WALK_RE.test(n)) walkables.push(o);
        else if (!NOCOL_RE.test(n)) colliders.push(o);
        if (o.geometry.computeBoundsTree) o.geometry.computeBoundsTree();
      });
      // PJU: cahaya nyata untuk lampu terdekat rumah (sisanya cukup bercahaya/emisif)
      const home = new THREE.Vector3(3.5, 0, 0);
      const pts = api.heads.map(o => ({ o, p: new THREE.Box3().setFromObject(o).getCenter(new THREE.Vector3()) }))
        .sort((a, b) => a.p.distanceTo(home) - b.p.distanceTo(home));
      for (const { o, p } of pts.slice(0, 6)) {
        const taman = /Taman/.test(o.name);
        const L = new THREE.SpotLight('#ffe2bd', 0, taman ? 9 : 24, taman ? 1.2 : 1.05, 0.75, 1.6);
        L.position.copy(p).add(new THREE.Vector3(0, -0.05, 0));
        L.target.position.copy(p).add(new THREE.Vector3(0, -6, 0));
        L.userData.base = taman ? 10 : 70;
        scene.add(L, L.target);
        api.spots.push(L);
      }
      api.root = root;
      resolve(api);
    }, onProgress, reject);
  });
  // dark: 0 siang .. 1 malam
  api.setNight = (dark) => {
    for (const L of api.spots) L.intensity = L.userData.base * dark;
    const M = api.mats;
    if (M.MAT_Lampu_Jalan_Emisi) M.MAT_Lampu_Jalan_Emisi.emissiveIntensity = 0.15 + 7 * dark;
    if (M.MAT_Lampu_Teras_Emisi) M.MAT_Lampu_Teras_Emisi.emissiveIntensity = 0.1 + 4 * dark;
    if (M.MAT_Kaca_Tetangga_Lampu) M.MAT_Kaca_Tetangga_Lampu.emissiveIntensity = 1.4 * dark;
  };
  api.setSamping = (on) => { for (const o of api.samping) o.visible = on; };
  api.setClip = (planes) => { for (const o of api.samping) o.material.clippingPlanes = planes; };
  return api;
}
