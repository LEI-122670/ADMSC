// Estandarte 黒石流武術 — ADMSC (faixa do hero)
// Tecido com física (Verlet + restrições). Por omissão sem vento (estático); data-vento="1" liga o vento.
// Adaptado do estandarte.js original para o site:
// - malha mais leve (15 × 53 partículas, ≈2 cm): o estandarte ocupa ~100 px no ecrã;
// - sem chão nem mapa de sombras (a faixa do hero é preta); fundo transparente;
// - câmara justa ao estandarte; desenho limitado a ~60 imagens/s e parado fora do ecrã;
// - só aparece (por cima do PNG do pendão) depois de as texturas carregarem: classe «is-live» na raiz.
import * as THREE from 'three';
import { RoomEnvironment } from 'three/examples/jsm/environments/RoomEnvironment.js';

const FW = 0.30, FH = 1.12;            // tecido (m)
const NX = 15, NY = 53;                // partículas
const N = NX * NY;
const ROD_L = 0.38, ROD_R = 0.0085;
const HOOK_Y = 0.20;
const DT = 1 / 60;                     // passo fixo (1/60 comporta-se como 1/120 e custa metade)
const ITER = 8;
const MASS = FW * FH * 0.30;           // 300 g/m²
const HEM_EXTRA = 0.018;               // bainha de baixo mais pesada
// enquadramento (m): da argola à bainha, com folga para o balanço
const VIEW = { y: -0.455, h: 1.46, w: 0.46 };

// ------------------------------------------------------------------ tecido
function createCloth() {
  const p = new Float32Array(N * 3), q = new Float32Array(N * 3), w = new Float32Array(N);
  const dx = FW / (NX - 1), dy = FH / (NY - 1), dy0 = dy;
  const m = MASS / N;
  for (let j = 0; j < NY; j++) for (let i = 0; i < NX; i++) {
    const k = j * NX + i;
    p[k * 3] = -FW / 2 + i * dx; p[k * 3 + 1] = -0.006 - j * dy; p[k * 3 + 2] = -0.004;
    w[k] = j === 0 ? 0 : 1 / (m + (j === NY - 1 ? HEM_EXTRA / NX : 0));
  }
  q.set(p);
  const C = [];
  const add = (a, b, s) => {
    const ax = p[a * 3] - p[b * 3], ay = p[a * 3 + 1] - p[b * 3 + 1], az = p[a * 3 + 2] - p[b * 3 + 2];
    C.push(a, b, Math.sqrt(ax * ax + ay * ay + az * az), s);
  };
  for (let j = 0; j < NY; j++) for (let i = 0; i < NX; i++) {
    const k = j * NX + i;
    if (i < NX - 1) add(k, k + 1, 1);
    if (j < NY - 1) add(k, k + NX, 1);
    if (i < NX - 1 && j < NY - 1) { add(k, k + NX + 1, 0.55); add(k + 1, k + NX, 0.55); }
    if (i < NX - 2) add(k, k + 2, 0.18);
    if (j < NY - 2) add(k, k + 2 * NX, 0.18);
  }
  // índices em Int32Array (índices em Float32Array obrigam o V8 a um caminho lento)
  const NC = C.length / 4, ci = new Int32Array(NC * 2), cr = new Float32Array(NC * 2);
  for (let c = 0; c < NC; c++) { ci[c * 2] = C[c * 4]; ci[c * 2 + 1] = C[c * 4 + 1]; cr[c * 2] = C[c * 4 + 2]; cr[c * 2 + 1] = C[c * 4 + 3]; }
  const acc = new Float32Array(N * 3);
  const tris = [];
  for (let j = 0; j < NY - 1; j++) for (let i = 0; i < NX - 1; i++) {
    const a = j * NX + i, b = a + 1, c = a + NX, d = c + 1;
    tris.push(a, c, b, b, c, d);
  }
  const T = new Uint32Array(tris);

  // vento: direção suave a rodar devagar, rajadas lentas e ondulação que desce o tecido.
  // A rajada e a direção só dependem do tempo (calculadas uma vez por passo); a ondulação depende do sítio.
  function step(t, windOn) {
    const g = 0.55 + 0.25 * Math.sin(t * 0.31) * Math.sin(t * 0.17 + 1.3) + 0.12 * Math.sin(t * 0.83 + 0.4);
    const ang = 0.35 * Math.sin(t * 0.07) + 0.15 * Math.sin(t * 0.19 + 2.0);
    const u0 = windOn ? 0.62 * g : 0, wx0 = Math.sin(ang) * u0 * 0.6, wz0 = Math.cos(ang) * u0;
    const ph1 = t * 2.1, ph2 = t * 3.3;
    acc.fill(0);
    // gravidade
    for (let k = 0; k < N; k++) acc[k * 3 + 1] = -9.81;
    // aerodinâmica por triângulo (pressão ∝ componente normal da velocidade relativa)
    const K = 1.15;
    for (let f = 0; f < T.length; f += 3) {
      const a = T[f] * 3, b = T[f + 1] * 3, c = T[f + 2] * 3;
      const e1x = p[b] - p[a], e1y = p[b + 1] - p[a + 1], e1z = p[b + 2] - p[a + 2];
      const e2x = p[c] - p[a], e2y = p[c + 1] - p[a + 1], e2z = p[c + 2] - p[a + 2];
      let nx = e1y * e2z - e1z * e2y, ny = e1z * e2x - e1x * e2z, nz = e1x * e2y - e1y * e2x;
      const n2 = Math.sqrt(nx * nx + ny * ny + nz * nz); if (n2 < 1e-12) continue;
      const area = n2 * 0.5; nx /= n2; ny /= n2; nz /= n2;
      const vx = (p[a] - q[a] + p[b] - q[b] + p[c] - q[c]) / (3 * DT);
      const vy = (p[a + 1] - q[a + 1] + p[b + 1] - q[b + 1] + p[c + 1] - q[c + 1]) / (3 * DT);
      const vz = (p[a + 2] - q[a + 2] + p[b + 2] - q[b + 2] + p[c + 2] - q[c + 2]) / (3 * DT);
      const cx = (p[a] + p[b] + p[c]) / 3, cy = (p[a + 1] + p[b + 1] + p[c + 1]) / 3;
      const rip = 1 + 0.22 * Math.sin(ph1 + cy * 5.5 + cx * 3.0) + 0.1 * Math.sin(ph2 - cy * 9.0);
      const rel = (wx0 * rip - vx) * nx - vy * ny + (wz0 * rip - vz) * nz;
      const F = K * rel * area / 3;
      const fx = F * nx, fy = F * ny, fz = F * nz;
      let im = w[T[f]]; if (im) { acc[a] += fx * im; acc[a + 1] += fy * im; acc[a + 2] += fz * im; }
      im = w[T[f + 1]]; if (im) { acc[b] += fx * im; acc[b + 1] += fy * im; acc[b + 2] += fz * im; }
      im = w[T[f + 2]]; if (im) { acc[c] += fx * im; acc[c + 1] += fy * im; acc[c + 2] += fz * im; }
    }
    // Verlet
    const damp = 0.996, dt2 = DT * DT;
    for (let k = 0; k < N; k++) {
      if (!w[k]) continue;
      const o = k * 3;
      for (let a = 0; a < 3; a++) {
        const x = p[o + a];
        p[o + a] = x + (x - q[o + a]) * damp + acc[o + a] * dt2;
        q[o + a] = x;
      }
    }
    // restrições
    for (let it = 0; it < ITER; it++) {
      for (let c = 0; c < NC * 2; c += 2) {
        const ia = ci[c], ib = ci[c + 1], i = ia * 3, j = ib * 3, rest = cr[c], s = cr[c + 1];
        const wi = w[ia], wj = w[ib], ws = wi + wj; if (!ws) continue;
        const dx = p[j] - p[i], dy = p[j + 1] - p[i + 1], dz = p[j + 2] - p[i + 2];
        const L = Math.sqrt(dx * dx + dy * dy + dz * dz) || 1e-9;
        const k = (L - rest) / L * s / ws;
        p[i] += dx * k * wi; p[i + 1] += dy * k * wi; p[i + 2] += dz * k * wi;
        p[j] -= dx * k * wj; p[j + 1] -= dy * k * wj; p[j + 2] -= dz * k * wj;
      }
      // comprimento máximo até à vara (o tecido não estica com o peso)
      for (let k = NX; k < N; k++) {
        const o = k * 3, a = (k % NX) * 3, maxL = Math.floor(k / NX) * dy0;
        const dx = p[o] - p[a], dy = p[o + 1] - p[a + 1], dz = p[o + 2] - p[a + 2];
        const L2 = dx * dx + dy * dy + dz * dz;
        if (L2 > maxL * maxL) { const f = maxL / Math.sqrt(L2); p[o] = p[a] + dx * f; p[o + 1] = p[a + 1] + dy * f; p[o + 2] = p[a + 2] + dz * f; }
      }
      // não passar para trás da parede imaginária nem atravessar a vara
      for (let k = NX; k < NX * 3; k++) {
        const o = k * 3; if (p[o + 2] > 0.004 && p[o + 1] > -0.03) p[o + 2] = 0.004;
      }
    }
  }
  return { p, T, step };
}

// ------------------------------------------------------------------ cena
export function mount(root) {
  if (root.__estandarte) return root.__estandarte;
  const base = (root.dataset.base || '').replace(/\/?$/, '/').replace(/^\/$/, '');
  const manual = root.dataset.manual === '1';
  const reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  const canvas = document.createElement('canvas');
  canvas.setAttribute('aria-hidden', 'true');
  canvas.style.cssText = 'display:block;width:100%;height:100%';
  let renderer;
  try {
    renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'low-power' });
  } catch (e) {
    document.documentElement.classList.remove('flag3d');   // sem 3D: volta o PNG do pendão
    return null;
  }
  root.appendChild(canvas);
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
  renderer.setClearColor(0x000000, 0);
  renderer.toneMapping = THREE.ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.12;

  const scene = new THREE.Scene();
  const pm = new THREE.PMREMGenerator(renderer);
  scene.environment = pm.fromScene(new RoomEnvironment(), 0.04).texture;
  scene.environmentIntensity = 0.42;
  pm.dispose();

  const key = new THREE.DirectionalLight(0xfff0e4, 2.5);
  key.position.set(-0.55, 2.4, 1.5);
  key.target.position.set(0, -0.6, 0);
  const rim = new THREE.DirectionalLight(0xbfd0ff, 0.7); rim.position.set(1.2, 0.6, -1.5);
  scene.add(key, key.target, rim);

  // texturas: o estandarte só aparece quando estiverem todas carregadas
  const manager = new THREE.LoadingManager();
  const loader = new THREE.TextureLoader(manager);
  const aniso = Math.min(8, renderer.capabilities.getMaxAnisotropy());
  const tex = (f, srgb) => { const t = loader.load(base + f); t.colorSpace = srgb ? THREE.SRGBColorSpace : THREE.NoColorSpace; t.anisotropy = aniso; return t; };

  // tecido
  const cloth = createCloth();
  const g = new THREE.BufferGeometry();
  const pos = new THREE.BufferAttribute(new Float32Array(N * 3), 3).setUsage(THREE.DynamicDrawUsage);
  const uv = new Float32Array(N * 2);
  for (let j = 0; j < NY; j++) for (let i = 0; i < NX; i++) { const k = j * NX + i; uv[k * 2] = i / (NX - 1); uv[k * 2 + 1] = 1 - j / (NY - 1); }
  g.setAttribute('position', pos); g.setAttribute('uv', new THREE.BufferAttribute(uv, 2));
  g.setIndex(new THREE.BufferAttribute(cloth.T, 1));
  const fabric = new THREE.MeshPhysicalMaterial({
    map: tex('tecido_cor.webp', true), normalMap: tex('tecido_normal.webp'), roughnessMap: tex('tecido_rug.webp'),
    roughness: 1, metalness: 0, side: THREE.DoubleSide,
    sheen: 0.35, sheenRoughness: 0.6, sheenColor: new THREE.Color(0x4a4038),
  });
  const banner = new THREE.Mesh(g, fabric);
  banner.frustumCulled = false;
  scene.add(banner);

  // vara, remates, cordão e argola
  const brass = new THREE.MeshStandardMaterial({ color: 0xb48a3c, metalness: 1, roughness: 0.3 });
  const woodTex = tex('madeira_cor.webp', true); woodTex.wrapS = woodTex.wrapT = THREE.RepeatWrapping;
  const rod = new THREE.Mesh(new THREE.CylinderGeometry(ROD_R, ROD_R, ROD_L, 16, 1),
    new THREE.MeshStandardMaterial({ map: woodTex, roughness: 0.55, metalness: 0 }));
  rod.rotation.z = Math.PI / 2; rod.position.z = 0.004;
  scene.add(rod);
  for (const s of [-1, 1]) {
    const ball = new THREE.Mesh(new THREE.SphereGeometry(0.0125, 16, 12), brass);
    ball.position.set(s * (ROD_L / 2 + 0.011), 0, 0.004);
    const collar = new THREE.Mesh(new THREE.CylinderGeometry(0.0098, 0.0098, 0.008, 16), brass);
    collar.rotation.z = Math.PI / 2; collar.position.set(s * (ROD_L / 2 - 0.002), 0, 0.004);
    scene.add(ball, collar);
  }
  const ring = new THREE.Mesh(new THREE.TorusGeometry(0.010, 0.0022, 8, 24), brass);
  ring.position.set(0, HOOK_Y + 0.010, 0.002);
  scene.add(ring);
  const cord = new THREE.MeshStandardMaterial({ color: 0xb9a98a, roughness: 0.85 });
  for (const s of [-1, 1]) {
    const a = new THREE.Vector3(s * (ROD_L / 2 - 0.012), ROD_R * 0.6, 0.004), b = new THREE.Vector3(0, HOOK_Y + 0.001, 0.002);
    const mid = a.clone().lerp(b, 0.5); mid.y -= 0.004;
    scene.add(new THREE.Mesh(new THREE.TubeGeometry(new THREE.QuadraticBezierCurve3(a, mid, b), 16, 0.0013, 6), cord));
  }

  // câmara: justa ao estandarte (da argola à bainha)
  const camera = new THREE.PerspectiveCamera(26, 1, 0.05, 20);
  const target = new THREE.Vector3(0, VIEW.y, 0);
  function fit(aspect) {
    const vf = THREE.MathUtils.degToRad(camera.fov) / 2;
    const d = Math.max(VIEW.h / 2 / Math.tan(vf), VIEW.w / 2 / (Math.tan(vf) * aspect));
    camera.position.set(0.18 * d / 3.6, target.y + 0.18 * d / 3.6, d);
    camera.lookAt(target);
  }

  function upload() {
    pos.array.set(cloth.p); pos.needsUpdate = true;
    g.computeVertexNormals();
  }

  // simulação
  let t = 0, acc = 0;
  function advance(sec) {
    acc += sec;
    let n = 0;
    while (acc >= DT && n < 4) { cloth.step(t, true); t += DT; acc -= DT; n++; }
    if (n === 4) acc = 0;
  }
  // Sem vento (predefinição): o tecido assenta, é desenhado uma vez e não há ciclo nenhum (custo zero).
  // Com data-vento="1" (e sem «reduzir movimento») a física corre continuamente.
  const windy = root.dataset.vento === '1' && !reduce;
  // pré-aquecer: começa já assente
  for (let i = 0; i < 60; i++) cloth.step(t, windy), t += DT;   // 1 s, curto para não bloquear a página
  upload();

  // ciclo (no máximo ~60 imagens/s, mesmo em ecrãs de 120 Hz)
  let raf = 0, last = 0, drawn = 0, visible = true, ready = false;
  function frame(now) {
    raf = 0;
    if (!visible) return;
    if (now - drawn >= 15) {
      const dt = Math.min(0.05, (now - last) / 1000); last = now; drawn = now;
      if (windy) { advance(dt); upload(); }
      renderer.render(scene, camera);
    }
    if (windy && !manual) raf = requestAnimationFrame(frame);
  }
  function request() {
    if (!windy || !ready || raf || manual || !visible) return;
    last = performance.now(); drawn = 0; raf = requestAnimationFrame(frame);
  }

  manager.onLoad = () => {
    ready = true;
    renderer.render(scene, camera);
    root.classList.add('is-live');
    request();
  };
  manager.onError = () => { root.classList.remove('is-live'); document.documentElement.classList.remove('flag3d'); };

  const ro = new ResizeObserver(() => {
    const w = root.clientWidth, h = root.clientHeight; if (!w || !h) return;
    renderer.setSize(w, h, false); camera.aspect = w / h; camera.updateProjectionMatrix(); fit(camera.aspect);
    if (ready) renderer.render(scene, camera);
  });
  ro.observe(root);
  let onScreen = true;
  new IntersectionObserver(([e]) => { onScreen = e.isIntersecting; visible = onScreen && !document.hidden; request(); }).observe(root);
  document.addEventListener('visibilitychange', () => { visible = onScreen && !document.hidden; request(); });

  const api = {
    // para testes: avança a simulação e desenha um frame
    step(sec) { for (let i = 0; i < Math.round(sec / DT); i++) { cloth.step(t, windy); t += DT; } upload(); renderer.render(scene, camera); },
    render() { renderer.render(scene, camera); },
    tip() { const k = (NY - 1) * NX + (NX >> 1); return [cloth.p[k * 3], cloth.p[k * 3 + 1], cloth.p[k * 3 + 2]]; },
  };
  root.__estandarte = api;
  return api;
}

function boot() { document.querySelectorAll('[data-estandarte3d]').forEach(mount); }
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
