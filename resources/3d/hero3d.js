// profileku – objek 3D melayang di hero & Tentang aku (Three.js)
// Sumber modul ini dibundel menjadi public/assets/hero3d.min.js:  cd resources/3d && npm install && npm run build
import {
  WebGLRenderer, Scene, PerspectiveCamera, PMREMGenerator, Group, Mesh, MeshPhysicalMaterial, CanvasTexture,
  SRGBColorSpace, ACESFilmicToneMapping, Raycaster, Vector2, Color, MathUtils,
} from 'three';
import {RoundedBoxGeometry} from 'three/examples/jsm/geometries/RoundedBoxGeometry.js';
import {RoomEnvironment} from 'three/examples/jsm/environments/RoomEnvironment.js';

const hemat = matchMedia('(prefers-reduced-motion: reduce)').matches;
const WARNA = {teal: '#8CC3BA', tealTua: '#2F6F6A', amber: '#D9822B', krem: '#F3E9DD', cokelat: '#6B4226'};

// Susunan objek per adegan. fx/fy: posisi relatif lebar/tinggi area (-.5 .. .5), s: ukuran, z: kedalaman
const ADEGAN = {
  hero: [
    {t: 'kubus', fx: -.33, fy: -.03, z: .6, s: .95, w: 'teal'},
    {t: 'kubus', fx: -.19, fy: -.22, z: 1.4, s: .5, w: 'amber'},
    {t: 'tuts', label: '</>', fx: .4, fy: -.4, z: 1, s: .8, w: 'krem'},
    {t: 'tuts', label: '{ }', fx: .42, fy: .38, z: -.5, s: .66, w: 'teal'},
    {t: 'kubus', fx: .12, fy: .33, z: .2, s: .4, w: 'krem'},
    {t: 'kubus', fx: -.43, fy: .34, z: -1, s: .45, w: 'tealTua'},
  ],
  tentang: [
    {t: 'kubus', fx: -.42, fy: .3, z: -1, s: .7, w: 'teal'},
    {t: 'tuts', label: 'PHP', fx: .4, fy: -.28, z: -1.5, s: .85, w: 'krem'},
    {t: 'kubus', fx: .1, fy: .38, z: -2.5, s: .45, w: 'amber'},
    {t: 'kubus', fx: -.08, fy: -.4, z: -2, s: .5, w: 'tealTua'},
  ],
};

const geo = {};

function bahan(w, opsi = {}) {
  return new MeshPhysicalMaterial({
    color: new Color(WARNA[w]), roughness: .16, metalness: 0, clearcoat: 1, clearcoatRoughness: .08,
    sheen: .4, sheenColor: new Color('#ffffff'), envMapIntensity: 1.15, ...opsi,
  });
}

function labelTuts(teks, w) {
  const c = document.createElement('canvas');
  c.width = c.height = 256;
  const g = c.getContext('2d');
  g.fillStyle = WARNA[w];
  g.fillRect(0, 0, 256, 256);
  g.fillStyle = w === 'krem' ? '#4A2C1A' : '#FBF7F1';
  g.font = `700 ${teks.length > 2 ? 78 : 108}px "JetBrains Mono", ui-monospace, monospace`;
  g.textAlign = 'center';
  g.textBaseline = 'middle';
  g.fillText(teks, 128, 136);
  const tx = new CanvasTexture(c);
  tx.colorSpace = SRGBColorSpace;
  tx.anisotropy = 4;
  return tx;
}

function buatObjek(d) {
  let mesh;
  if (d.t === 'tuts') {
    geo.tuts ??= new RoundedBoxGeometry(1, .5, 1, 5, .16);
    const sisi = bahan(d.w);
    const atas = bahan(d.w, {map: labelTuts(d.label, d.w), color: new Color('#ffffff')});
    // Urutan sisi BoxGeometry: +x, -x, +y (atas), -y, +z, -z
    mesh = new Mesh(geo.tuts, [sisi, sisi, atas, sisi, sisi, sisi]);
    mesh.rotation.set(.9, -.5, .15);
  } else {
    geo.kubus ??= new RoundedBoxGeometry(1, 1, 1, 6, .2);
    mesh = new Mesh(geo.kubus, bahan(d.w));
    mesh.rotation.set(Math.random() * 2, Math.random() * 2, 0);
  }
  const grup = new Group();
  grup.add(mesh);
  grup.userData = {d, mesh, fase: Math.random() * Math.PI * 2, laju: .35 + Math.random() * .35, putar: (Math.random() - .5) * .5, dorong: 0, hover: 0, muncul: 0};
  return grup;
}

function pasang(wadah) {
  const tempat = wadah.querySelector('.scene3d');
  const susunan = ADEGAN[wadah.dataset['3d']];
  if (!tempat || !susunan) return;

  let renderer;
  try {
    renderer = new WebGLRenderer({antialias: true, alpha: true, powerPreference: 'low-power'});
  } catch (e) {
    return; // tanpa WebGL: kubus CSS tetap tampil
  }
  document.documentElement.classList.add('ada-3d');
  renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.75));
  renderer.outputColorSpace = SRGBColorSpace;
  renderer.toneMapping = ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;
  tempat.appendChild(renderer.domElement);

  const scene = new Scene();
  // Tekstur pencahayaan dibuat per kanvas: tekstur WebGL tidak bisa dipakai lintas konteks
  const pmrem = new PMREMGenerator(renderer);
  scene.environment = pmrem.fromScene(new RoomEnvironment(), .04).texture;
  pmrem.dispose();
  renderer.setClearColor(0x000000, 0); // latar kanvas transparan: teks & ilustrasi di belakangnya tetap terlihat
  const kamera = new PerspectiveCamera(32, 1, .1, 60);
  kamera.position.set(0, 0, 12);

  const objek = susunan.map(buatObjek);
  objek.forEach(o => scene.add(o));

  let lebar = 1, tinggi = 1, sempit = false;
  const ukur = () => {
    const r = tempat.getBoundingClientRect();
    lebar = Math.max(1, r.width); tinggi = Math.max(1, r.height);
    renderer.setSize(lebar, tinggi, false);
    kamera.aspect = lebar / tinggi;
    kamera.updateProjectionMatrix();
    sempit = kamera.aspect < .9;
    const h = 2 * Math.tan(MathUtils.degToRad(kamera.fov / 2)) * kamera.position.z;
    const w = h * kamera.aspect;
    const skala = Math.min(1.25, Math.max(.55, w / 14));
    objek.forEach((o, i) => {
      const d = o.userData.d;
      // Di layar sempit objek dirapatkan ke tepi dan sebagian disembunyikan agar wajah ilustrasi tetap terlihat
      o.visible = !sempit || i < 5;
      const fx = sempit ? Math.sign(d.fx) * Math.max(.3, Math.abs(d.fx)) : d.fx;
      o.userData.dasar = {x: fx * w, y: d.fy * h, z: d.z};
      o.userData.skala = d.s * skala * (sempit ? .75 : 1);
    });
  };
  ukur();
  new ResizeObserver(() => { ukur(); if (hemat) render(0); }).observe(tempat);

  // Kursor: paralaks + objek yang disentuh membesar & berputar
  const ray = new Raycaster(), kursor = new Vector2(9, 9), arah = new Vector2();
  addEventListener('pointermove', e => {
    const r = tempat.getBoundingClientRect();
    kursor.set(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1);
    arah.set(MathUtils.clamp(kursor.x, -1.5, 1.5), MathUtils.clamp(kursor.y, -1.5, 1.5));
  }, {passive: true});
  addEventListener('pointerdown', e => {
    ray.setFromCamera(kursor, kamera);
    const kena = ray.intersectObjects(objek, true)[0];
    if (kena) { let o = kena.object; while (o.parent && !o.userData.d) o = o.parent; o.userData.dorong = 7; }
  });

  let terlihat = true, jalan = false, tAwal = performance.now(), tLalu = tAwal;
  const render = waktu => {
    const t = (waktu - tAwal) / 1000, dt = Math.min(.05, (waktu - tLalu) / 1000 || 0);
    tLalu = waktu;
    const r = tempat.getBoundingClientRect();
    const gulir = MathUtils.clamp(1 - (r.bottom / (innerHeight + r.height)), 0, 1);

    ray.setFromCamera(kursor, kamera);
    const kena = hemat ? null : ray.intersectObjects(objek.filter(o => o.visible), true)[0];
    let disentuh = null;
    if (kena) { disentuh = kena.object; while (disentuh.parent && !disentuh.userData.d) disentuh = disentuh.parent; }

    objek.forEach((o, i) => {
      const u = o.userData, b = u.dasar;
      u.muncul = hemat ? 1 : Math.min(1, u.muncul + dt * 1.4 * (t > i * .12 ? 1 : 0));
      const elastis = u.muncul === 1 ? 1 : 1 - Math.pow(2, -10 * u.muncul) * Math.cos(u.muncul * 12);
      u.hover = MathUtils.lerp(u.hover, o === disentuh ? 1 : 0, .12);
      u.dorong *= .95;
      const kedalaman = (b.z + 3) * .18;
      const tx = b.x + (hemat ? 0 : arah.x * kedalaman * .6);
      const ty = b.y + (hemat ? 0 : Math.sin(t * u.laju + u.fase) * .28 + arah.y * kedalaman * .4) + gulir * (1.5 + b.z * .3);
      o.position.x = MathUtils.lerp(o.position.x || tx, tx, .08);
      o.position.y = MathUtils.lerp(o.position.y || ty, ty, .08);
      o.position.z = b.z;
      o.scale.setScalar(u.skala * elastis * (1 + u.hover * .18));
      if (!hemat) {
        u.mesh.rotation.x += dt * (u.putar + u.dorong * .3 + u.hover * 1.2);
        u.mesh.rotation.y += dt * (.25 + u.putar * .5 + u.dorong + u.hover * 1.5);
        o.rotation.z = gulir * (i % 2 ? 1.2 : -1.2);
      }
    });
    renderer.render(scene, kamera);
  };

  const loop = w => {
    if (!terlihat || document.hidden) { jalan = false; return; }
    render(w);
    requestAnimationFrame(loop);
  };
  const mulai = () => { if (!jalan && !hemat) { jalan = true; tLalu = performance.now(); requestAnimationFrame(loop); } };

  if (hemat) {
    render(performance.now());
  } else {
    new IntersectionObserver(([e]) => { terlihat = e.isIntersecting; if (terlihat) mulai(); }, {rootMargin: '100px'}).observe(tempat);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) mulai(); });
    mulai();
  }
}

// Tunggu font mono termuat agar label tuts tidak memakai font cadangan
(document.fonts?.ready ?? Promise.resolve()).then(() => {
  document.querySelectorAll('[data-3d]').forEach(pasang);
});
