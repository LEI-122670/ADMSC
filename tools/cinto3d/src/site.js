// Cinto 3D da secção de modalidades (ADMSC).
// Mostra só a formação do nó (passo 3) e o resultado final (passo 4), com a câmara fixa.
// O aperto é pré-calculado por bake.mjs (cinto_anim.bin). Quando acaba, as pontas continuam com a mesma
// física (src/physics.js) no browser: o rato funciona como uma mão que as empurra ao passar.
// Enquanto isto não carrega (ou se o WebGL falhar) continua visível o cinto em SVG.
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { MeshoptDecoder } from 'three/examples/jsm/libs/meshopt_decoder.module.js';
import { fabricMaterial } from './fabric.js';
import { createBeltMesh, poseAt, N, DS } from './belt.js';
import { createSim } from './physics.js';
import { C } from './constants.js';

// Câmara fixa, enquadrada no nó e nas pontas.
const CAM = { tg: [-0.03, -0.14, 0.12], az: -0.12, el: 0.1, W: 0.68, H: 0.62 };

function parseAnim(buf) {
  const a = new Int16Array(buf), nF = a[0], nV = a[1], fps = a[2];
  return { nF, nV, fps, idx: a.subarray(3, 3 + nV), data: a.subarray(3 + nV), dur: (nF - 1) / fps };
}

function mannequin() {
  const prof = [[0, -0.34], [0.06, -0.336], [0.1, -0.32], [0.124, -0.28], [0.132, -0.2], [0.127, -0.11],
    [0.1215, -0.05], [0.1225, -0.02], [0.1238, 0.02], [0.128, 0.08], [0.138, 0.17], [0.147, 0.26],
    [0.149, 0.33], [0.137, 0.4], [0.11, 0.45], [0.07, 0.475], [0.046, 0.486], [0.044, 0.54], [0.03, 0.558], [0, 0.563]]
    .map(([r, y]) => new THREE.Vector2(r, y));
  const torso = new THREE.Mesh(new THREE.LatheGeometry(prof, 72),
    new THREE.MeshStandardMaterial({ color: 0x4a4744, roughness: 0.85 }));
  torso.scale.x = (C.A - 0.0045) / 0.1238;   // cintura elíptica, ajustada às voltas
  return torso;
}

function mount(root) {
  if (root.__cinto) return;
  root.__cinto = true;
  const belt = root.closest('[data-belt]');
  const base = (root.dataset.tex || '').replace(/\/?$/, '/');

  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
  } catch (e) {
    document.documentElement.classList.remove('gl3d');   // sem WebGL: volta o cinto em SVG
    return;
  }
  const canvas = renderer.domElement;
  canvas.setAttribute('aria-hidden', 'true');
  root.appendChild(canvas);
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.setClearColor(0x000000, 0);
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.05;
  // Sombras suaves: só o cinto as projeta (no kimono e em si próprio), numa área pequena à volta da cintura.
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = THREE.PCFSoftShadowMap;

  const scene = new THREE.Scene();
  const pm = new THREE.PMREMGenerator(renderer);
  scene.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture;
  scene.environmentIntensity = 0.55;
  pm.dispose();
  const key = new THREE.DirectionalLight(0xfff4e8, 2.2); key.position.set(-1.2, 1.6, 2.0);
  key.castShadow = true;
  key.shadow.mapSize.set(1024, 1024);
  Object.assign(key.shadow.camera, { left: -0.32, right: 0.32, top: 0.32, bottom: -0.32, near: 1.5, far: 4 });
  key.shadow.bias = -0.0004; key.shadow.normalBias = 0.002; key.shadow.radius = 4;
  const rim = new THREE.DirectionalLight(0xc8d4ff, 1.1); rim.position.set(1.5, 0.8, -2);
  const body = mannequin();
  scene.add(key, rim, body);

  const camera = new THREE.PerspectiveCamera(32, 1, 0.02, 20);
  const mat = new THREE.MeshStandardMaterial({ color: 0x1a1a1c, roughness: 0.9, metalness: 0 });
  const mesh = createBeltMesh(mat);
  mesh.castShadow = true; mesh.receiveShadow = true;
  scene.add(mesh);

  const reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  const pose = poseAt(15, new Float32Array(N * 3));   // fim do passo 2 (partes fixas)
  let anim = null, t = 0, playing = false, visible = true, ready = false;

  function applyTime(x) {
    const f = Math.min(anim.nF - 1, Math.max(0, x * anim.fps)), f0 = Math.floor(f), f1 = Math.min(anim.nF - 1, f0 + 1), k = f - f0;
    const a = anim.data, o0 = f0 * anim.nV * 3, o1 = f1 * anim.nV * 3;
    for (let v = 0; v < anim.nV; v++) {
      const i = anim.idx[v] * 3, q = v * 3;
      pose[i] = (a[o0 + q] + (a[o1 + q] - a[o0 + q]) * k) / 16000;
      pose[i + 1] = (a[o0 + q + 1] + (a[o1 + q + 1] - a[o0 + q + 1]) * k) / 16000;
      pose[i + 2] = (a[o0 + q + 2] + (a[o1 + q + 2] - a[o0 + q + 2]) * k) / 16000;
    }
    mesh.userData.update(0, pose);
  }

  function placeCamera() {
    const w = root.clientWidth, h = root.clientHeight;
    if (!w || !h) return;
    renderer.setSize(w, h, false);
    const aspect = w / h;
    camera.aspect = aspect; camera.updateProjectionMatrix();
    const vf = THREE.MathUtils.degToRad(camera.fov) / 2;
    const d = Math.max(CAM.H / 2 / Math.tan(vf), CAM.W / 2 / (Math.tan(vf) * aspect)) + 0.15;
    const ce = Math.cos(CAM.el);
    camera.position.set(CAM.tg[0] + Math.sin(CAM.az) * ce * d, CAM.tg[1] + Math.sin(CAM.el) * d, CAM.tg[2] + Math.cos(CAM.az) * ce * d);
    camera.lookAt(new THREE.Vector3(...CAM.tg));
  }

  // Arranque suave: o tempo da animação acelera durante os primeiros EASE_IN segundos.
  const EASE_IN = 0.5;
  const warp = (c) => (c < EASE_IN ? (c * c) / (2 * EASE_IN) : c - EASE_IN / 2);
  const totalClock = () => anim.dur + EASE_IN / 2;

  // ---------------------------------------------------------------- física depois da animação
  // As pontas continuam com a física da simulação, a partir da mesma posição e velocidade do último frame.
  // O rato é uma mão: ao passar por uma ponta empurra-a no sentido em que se move; o resto da fita
  // acompanha, balança com o peso e pára com a resistência do ar. Quando pára, deixa de calcular.
  const SUB_HZ = 1440, AIR = 3.0, ROOT_N = 20, ROOT_K = 0.3;
  const K1 = Float32Array.from(poseAt(15, new Float32Array(N * 3)));
  const K3 = Float32Array.from(poseAt(20.5, new Float32Array(N * 3)));
  let bL = 0; while (K3[bL * 3 + 1] < -0.07) bL++;                   // pontas livres: como em bake.mjs
  let bR = N - 1; while (K3[bR * 3 + 1] < -0.07) bR--;
  const live = { sim: null, acc: 0, n: 0, still: 0 };
  function startLive() {
    live.sim = null;
    if (reduce) return;
    const X = Float32Array.from(pose), inv = new Float32Array(N), free = [], cand = [];
    for (let i = 0; i < bL; i++) { inv[i] = 1; free.push(i); }
    for (let i = bR + 1; i < N; i++) { inv[i] = 1; free.push(i); }
    const rest = new Float32Array(N);
    for (let i = 0; i < N - 1; i++) rest[i] = Math.hypot(K1[i*3+3]-K1[i*3], K1[i*3+4]-K1[i*3+1], K1[i*3+5]-K1[i*3+2]);
    const iA = Math.round(C.LEFT_LEN / DS), iH = Math.round((C.LEFT_LEN + C.HLEN) / DS);
    for (let i = 0; i <= iA; i++) cand.push(i);
    for (let i = iH - 4; i < N; i++) cand.push(i);
    const sim = createSim({ X, inv, free, cand, rest });
    sim.damp = AIR / SUB_HZ;
    // velocidade do fim da animação (diferença entre os dois últimos frames)
    const a = anim.data, f1 = (anim.nF - 1) * anim.nV * 3, f0 = (anim.nF - 2) * anim.nV * 3, per = SUB_HZ / anim.fps;
    for (let v = 0; v < anim.nV; v++) for (let c = 0; c < 3; c++) {
      sim.Xp[anim.idx[v] * 3 + c] = X[anim.idx[v] * 3 + c] - (a[f1 + v * 3 + c] - a[f0 + v * 3 + c]) / 16000 / per;
    }
    sim.roots = [{ b: bL, inward: 1, n: ROOT_N, k: ROOT_K }, { b: bR, inward: -1, n: ROOT_N, k: ROOT_K }];
    for (const r of sim.roots) r.dir = sim.rootDir(r);                 // o nó mantém o ângulo de saída
    live.sim = sim; live.acc = 0; live.n = 0; live.still = 0; ptr.fx = ptr.x; ptr.fy = ptr.y;
  }

  // O rato é uma mão que roça no cinto: a fita perto do cursor (até HAND m, com força a desvanecer-se) é levada
  // para a velocidade da mão. É uma força contínua, sem choques, por isso a fita não treme.
  // A mão segue o cursor com a velocidade de uma mão real (no máximo HAND_V alturas da tela por segundo, ~0,5 m/s).
  const HAND = 0.045, HAND_K = 0.1, HAND_V = 0.9;   // toque leve: as pontas mexem ~1,5 cm
  const ptr = { on: false, x: 0, y: 0, fx: 0, fy: 0 };
  const ray0 = new THREE.Vector3(), ray1 = new THREE.Vector3();
  const rayAt = (out, x, y) => out.set(x / root.clientWidth * 2 - 1, 1 - y / root.clientHeight * 2, 0.5).unproject(camera).sub(camera.position).normalize();
  function hand(first) {
    if (!first) return;
    const h = root.clientHeight, dx = ptr.x - ptr.fx, dy = ptr.y - ptr.fy, dl = Math.hypot(dx, dy);
    if (dl < 1e-3) return;                                             // mão parada: não mexe
    rayAt(ray0, ptr.fx, ptr.fy);
    const max = HAND_V * h / 1440;
    if (dl > max) { ptr.fx += dx * max / dl; ptr.fy += dy * max / dl; } else { ptr.fx = ptr.x; ptr.fy = ptr.y; }
    rayAt(ray1, ptr.fx, ptr.fy);
    const { X, Xp, inv } = live.sim, ox = camera.position.x, oy = camera.position.y, oz = camera.position.z;
    for (let i = 0; i < N; i++) {
      if (!inv[i]) continue;
      const o = i * 3, wx = X[o] - ox, wy = X[o + 1] - oy, wz = X[o + 2] - oz;
      const t = wx * ray1.x + wy * ray1.y + wz * ray1.z;
      const d = Math.hypot(wx - ray1.x * t, wy - ray1.y * t, wz - ray1.z * t);
      if (d >= HAND) continue;
      const k = (1 - d / HAND) ** 2 * HAND_K;
      // deslocamento da mão neste passo, à profundidade deste ponto
      const hx = (ray1.x - ray0.x) * t, hy = (ray1.y - ray0.y) * t, hz = (ray1.z - ray0.z) * t;
      Xp[o] -= (hx - (X[o] - Xp[o])) * k; Xp[o + 1] -= (hy - (X[o + 1] - Xp[o + 1])) * k; Xp[o + 2] -= (hz - (X[o + 2] - Xp[o + 2])) * k;
    }
  }
  function stepLive(dt) {
    const sim = live.sim;
    live.acc += dt * SUB_HZ;
    const n = Math.min(48, Math.floor(live.acc));
    live.acc -= n;
    for (let s = 0; s < n; s++, live.n++) {
      const upd = live.n % 8 === 0;
      sim.step(1 / SUB_HZ, { iter: 3, frames: upd, pairs: upd, margin: 0.01, kin: ptr.on ? hand : null });
    }
    mesh.userData.update(0, sim.X);
    // parado? (velocidade máxima < 3 mm/s durante meio segundo)
    let vmax = 0;
    const { X, Xp, inv } = sim;
    for (let i = 0; i < N; i++) if (inv[i]) {
      const o = i * 3, v = Math.hypot(X[o] - Xp[o], X[o + 1] - Xp[o + 1], X[o + 2] - Xp[o + 2]);
      if (v > vmax) vmax = v;
    }
    live.still = vmax * SUB_HZ < 0.003 && (!ptr.on || (ptr.x === ptr.fx && ptr.y === ptr.fy)) ? live.still + dt : 0;
    return live.still < 0.5;
  }

  // Ciclo: só desenha enquanto há movimento.
  let raf = 0, last = 0, clock = 0;
  function request() { if (!raf && visible && ready) { last = performance.now(); raf = requestAnimationFrame(frame); } }
  function frame(now) {
    raf = 0;
    const dt = Math.min(0.05, (now - last) / 1000); last = now;
    let again = false;
    if (playing) {
      clock = Math.min(totalClock(), clock + dt);
      t = warp(clock);
      applyTime(t);
      if (clock >= totalClock()) { playing = false; startLive(); }
      again = true;
    } else if (live.sim) {
      again = stepLive(dt);
    }
    renderer.render(scene, camera);
    if (again) request();
  }
  function seek(x) {
    live.sim = null;
    t = Math.max(0, Math.min(anim.dur, x)); applyTime(t);
    clock = t >= anim.dur ? totalClock() : t;
    if (t >= anim.dur) startLive();
    if (ready) renderer.render(scene, camera);
  }
  function play() {
    if (!anim) return;
    if (reduce) { seek(anim.dur); return; }
    if (playing || live.sim) return;          // já correu: as pontas reagem ao rato
    clock = 0; t = 0; playing = true; request();
  }
  root.addEventListener('pointermove', (e) => {
    if (e.pointerType !== 'mouse') return;
    const r = canvas.getBoundingClientRect();
    ptr.x = e.clientX - r.left; ptr.y = e.clientY - r.top;
    if (!ptr.on) { ptr.on = true; ptr.fx = ptr.x; ptr.fy = ptr.y; }           // entrou: o dedo aparece aqui
    if (live.sim) { live.still = 0; request(); }
  });
  root.addEventListener('pointerleave', () => { ptr.on = false; });

  new ResizeObserver(() => { placeCamera(); if (ready && !playing) renderer.render(scene, camera); }).observe(root);
  new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (visible) request(); }).observe(root);
  document.addEventListener('visibilitychange', () => { visible = !document.hidden; if (visible) request(); });

  // Texturas e simulação; só depois se troca o SVG pelo 3D.
  const loader = new THREE.TextureLoader();
  const ld = (f, srgb) => new Promise((res, rej) => loader.load(base + f, (tx) => {
    tx.colorSpace = srgb ? THREE.SRGBColorSpace : THREE.NoColorSpace;
    tx.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
    res(tx);
  }, undefined, rej));
  // Kimono (modelo/kimono.glb, preparado por kimono.mjs). Se falhar, fica o manequim.
  // A trama de algodão repete-se ~a cada 1 cm: kimono.mjs guarda em cada peça de tecido quantas repetições
  // por unidade de UV (userData.weaveRepeat). As outras peças (bordado, t-shirt) ficam com o material do modelo.
  const kimono = root.dataset.kimono ? new GLTFLoader().setMeshoptDecoder(MeshoptDecoder).loadAsync(root.dataset.kimono).then((g) => {
    g.scene.traverse((o) => {
      if (!o.isMesh) return;
      const rep = o.userData.weaveRepeat || (o.parent && o.parent.userData.weaveRepeat);
      if (rep) o.material = fabricMaterial(o.material, renderer, rep);
      else o.material.metalness = 0;
    });
    return g.scene;
  }).catch(() => null) : Promise.resolve(null);
  const bin = fetch(root.dataset.anim || base + 'cinto_anim.bin')   // com ?v= da data do ficheiro: nunca vem da cache antiga
    .then((r) => { if (!r.ok) throw new Error(r.status); return r.arrayBuffer(); });
  Promise.all([ld('cinto_cor.webp', true), ld('cinto_normal.webp'), ld('cinto_rug.webp'), bin, kimono]).then(([c, n, r, buf, gi]) => {
    if (gi) { gi.traverse((o) => { if (o.isMesh) o.receiveShadow = true; }); scene.add(gi); body.visible = false; }          // com o kimono, o manequim deixa de ser preciso
    mat.color.set(0xffffff); mat.map = c; mat.normalMap = n; mat.roughnessMap = r; mat.roughness = 1; mat.needsUpdate = true;
    anim = parseAnim(buf);
    ready = true;
    root.hidden = false;
    if (belt) belt.classList.add('belt--3d');
    placeCamera();
    seek(reduce ? anim.dur : 0);
    // Se o cinto já foi "apertado" (rato por cima / visível) antes de isto carregar, começa já.
    if (belt && !belt.classList.contains('is-loose')) play();
  }).catch(() => { canvas.remove(); document.documentElement.classList.remove('gl3d'); });

  if (belt) belt.addEventListener('belt:tie', play);
  // ajustes do tecido (testes): força da trama, escala da trama e brilho
  function fabric(st, mul, sheen) {
    scene.traverse((o) => { const u = o.material && o.material.userData && o.material.userData.weave; if (!u) return;
      if (u.base == null) u.base = u.weaveRepeat.value;
      u.weaveStrength.value = st; u.weaveRepeat.value = u.base * mul; if (sheen != null) o.material.sheen = sheen; });
    if (ready) renderer.render(scene, camera);
  }
  // diagnóstico (testes): liga/desliga mapas do kimono e sombras
  function debug(o) {
    scene.traverse((m) => { if (!m.isMesh || m === mesh || !m.material.userData.weave) return; const mt = m.material;
      mt.userData.orig = mt.userData.orig || { map: mt.map, normalMap: mt.normalMap };
      mt.map = o.map === false ? null : mt.userData.orig.map; mt.normalMap = o.normal === false ? null : mt.userData.orig.normalMap; mt.needsUpdate = true; });
    renderer.shadowMap.enabled = o.shadow !== false; renderer.shadowMap.needsUpdate = true;
    scene.traverse((m) => { if (m.material) m.material.needsUpdate = true; });
    if (ready) renderer.render(scene, camera);
  }
  root.cinto = { debug, fabric, seek, play, get duration() { return anim ? anim.dur : 0; }, view(o) { Object.assign(CAM, o); placeCamera(); seek(t); } };
}

document.querySelectorAll('[data-cinto3d]').forEach(mount);
