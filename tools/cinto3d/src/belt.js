// Geometria do cinto: poses ao longo do tempo + malha (fita com espessura)
import * as THREE from 'three';
import { C } from './constants.js';

const NT = 680;                       // amostras ao longo do comprimento da textura
const EXT = 0;                        // prolongamento da ponta direita (preto liso); 0 = pontas equilibradas no nó final
export const N = NT + EXT;            // amostras ao longo do cinto
const NW = 4;                         // subdivisões na largura
const RING = 2 * (NW + 1);
export const DS = C.LTOT / (NT - 1);
const S0 = C.LEFT_LEN;                // s do início das voltas (âncora)
export const FLOOR_Y = -1.0;
const TAU = Math.PI * 2;
const HINT = 0.12;

// ---------------------------------------------------------------- utilitários
const v = (x, y, z) => [x, y, z];

function crDense(ctrl, per = 14) {
  const c = new THREE.CatmullRomCurve3(ctrl.map(p => new THREE.Vector3(...p)), false, 'centripetal');
  return c.getPoints(Math.max(8, (ctrl.length - 1) * per)).map(p => [p.x, p.y, p.z]);
}

function sampler(pts) {
  const n = pts.length, cum = new Float64Array(n);
  for (let i = 1; i < n; i++) {
    const a = pts[i - 1], b = pts[i];
    cum[i] = cum[i - 1] + Math.hypot(b[0] - a[0], b[1] - a[1], b[2] - a[2]);
  }
  return { pts, cum, len: cum[n - 1] };
}

function sampleAt(S, d, out, o) {
  const { pts, cum, len } = S, n = pts.length;
  if (d >= len) {                      // prolonga na direção final
    const a = pts[n - 2], b = pts[n - 1];
    const L = Math.hypot(b[0] - a[0], b[1] - a[1], b[2] - a[2]) || 1, e = d - len;
    out[o] = b[0] + (b[0] - a[0]) / L * e;
    out[o + 1] = b[1] + (b[1] - a[1]) / L * e;
    out[o + 2] = b[2] + (b[2] - a[2]) / L * e;
    return;
  }
  let lo = 0, hi = n - 1;
  while (hi - lo > 1) { const m = (lo + hi) >> 1; if (cum[m] <= d) lo = m; else hi = m; }
  const k = (d - cum[lo]) / ((cum[hi] - cum[lo]) || 1), a = pts[lo], b = pts[hi];
  out[o] = a[0] + (b[0] - a[0]) * k;
  out[o + 1] = a[1] + (b[1] - a[1]) * k;
  out[o + 2] = a[2] + (b[2] - a[2]) * k;
}

// constrói pose (posições N*3) a partir do braço esquerdo e direito (ambos partem da âncora)
function buildPose(leftPts, rightPts, out = new Float32Array(N * 3)) {
  const L = sampler(leftPts), R = sampler(rightPts);
  for (let i = 0; i < N; i++) {
    const s = i * DS;
    if (s <= S0) sampleAt(L, S0 - s, out, i * 3);
    else sampleAt(R, s - S0, out, i * 3);
  }
  return out;
}

// ---------------------------------------------------------------- voltas
function helixPt(th) {
  const g = 1 + (C.DL / C.B) * th / TAU;
  return [C.A * g * Math.sin(th), 0, C.B * g * Math.cos(th)];
}
function helixPts(Th) {
  const n = Math.max(2, Math.ceil(Th / (C.TURNS * TAU) * 900) + 2), r = [];
  for (let i = 0; i < n; i++) r.push(helixPt(Th * i / (n - 1)));
  return r;
}
function helixTan(th) {
  const a = helixPt(th - 1e-3), b = helixPt(th + 1e-3);
  const d = [b[0] - a[0], 0, b[2] - a[2]], l = Math.hypot(d[0], d[2]);
  return [d[0] / l, 0, d[2] / l];
}
const add = (p, q, k = 1) => [p[0] + q[0] * k, p[1] + q[1] * k, p[2] + q[2] * k];

const ANCHOR = helixPt(0);
// parte da ponta esquerda que fica presa por baixo das voltas
const LEFT_UNDER = [ANCHOR, v(-0.018, 0, 0.127), v(-0.03, -0.012, 0.1235), v(-0.03, -0.038, 0.1235)];

// braço esquerdo pendurado (durante as voltas)
const LEFT_HANG = crDense([...LEFT_UNDER, v(-0.034, -0.056, 0.138), v(-0.04, -0.1, 0.15), v(-0.046, -0.2, 0.153), v(-0.052, -0.3, 0.154)]);

// cauda livre que vai sendo enrolada: segura na mão, cai e assenta no chão
function tail(th) {
  const P = helixPt(th), t = helixTan(th);
  const out = [P[0] / (C.A * C.A), 0, P[2] / (C.B * C.B)], ol = Math.hypot(out[0], out[2]);
  const o = [out[0] / ol, 0, out[2] / ol];
  const fy = FLOOR_Y + C.THICK / 2;
  const at = (k, y, ko = 0) => { const q = add(add(P, t, k), o, ko); q[1] = y; return q; };
  return crDense([P, add(add(P, t, 0.07), o, 0.006), at(0.15, -0.035, 0.03), at(0.2, -0.2, 0.05),
    at(0.22, fy + 0.07, 0.06), at(0.3, fy, 0.07), at(0.5, fy, 0.08), at(0.8, fy, 0.09)], 10);
}

export function wrapPose(Th, out) {
  return buildPose(LEFT_HANG, [...helixPts(Th), ...tail(Th).slice(1)], out);
}

// ---------------------------------------------------------------- poses fixas
const HFULL = () => helixPts(C.TURNS * TAU);
const PE = helixPt(C.TURNS * TAU);
const TUCK = [add(PE, [0.009, 0, 0.002]), v(0.014, -0.018, 0.153), v(0.012, -0.038, 0.1475),
  v(0.01, -0.044, 0.128), v(0.008, -0.014, 0.1215), v(0.006, 0.02, 0.1215), v(0.004, 0.041, 0.13),
  v(0.002, 0.045, 0.149), v(0, 0.022, 0.161), v(0, -0.018, 0.1625)];

// 1) Cinto segurado à frente, pela zona que vai à barriga
function poseA() {
  const H = v(0, 0.06, 0.42), fy = FLOOR_Y + C.THICK / 2;
  const left = crDense([H, v(-0.028, 0.03, 0.42), v(-0.034, -0.08, 0.42), v(-0.036, -0.4, 0.421)]);
  const right = crDense([H, v(0.028, 0.03, 0.42), v(0.034, -0.08, 0.42), v(0.036, -0.86, 0.421),
    v(0.05, fy + 0.04, 0.43), v(0.12, fy, 0.44), v(0.5, fy, 0.47), v(1.2, fy, 0.5)], 10);
  return buildPose(left, right);
}

// 2b) ponta direita puxada para baixo, à frente
function poseK0b() {
  const right = [...HFULL(), ...crDense([PE, add(PE, [0.01, 0, 0.003]), v(0.018, -0.02, 0.16),
    v(0.022, -0.07, 0.18), v(0.024, -0.16, 0.19), v(0.026, -0.4, 0.195)]).slice(1)];
  return buildPose(LEFT_HANG, right);
}
// 2c) metida por baixo das duas voltas e a cair à frente
function poseK1() {
  const right = [...HFULL(), ...crDense([PE, ...TUCK, v(0.002, -0.1, 0.168), v(0.004, -0.3, 0.172)]).slice(1)];
  return buildPose(LEFT_HANG, right);
}
// 3a) laço largo com a ponta esquerda
function poseK2() {
  const left = crDense([...LEFT_UNDER, v(-0.022, -0.05, 0.134), v(-0.002, -0.047, 0.149),
    v(0.002, -0.02, 0.1525), v(0.002, 0.03, 0.154), v(0, 0.085, 0.172), v(-0.004, 0.075, 0.208),
    v(-0.008, 0.02, 0.218), v(-0.02, -0.04, 0.222), v(-0.06, -0.15, 0.24), v(-0.1, -0.3, 0.25)]);
  const right = [...HFULL(), ...crDense([PE, ...TUCK, v(0.003, -0.08, 0.168), v(0.01, -0.3, 0.172)]).slice(1)];
  return buildPose(left, right);
}
// 3b) nó apertado (final)
function poseK3() {
  const left = crDense([...LEFT_UNDER, v(-0.022, -0.05, 0.134), v(-0.002, -0.047, 0.149),
    v(0.002, -0.02, 0.1525), v(0.002, 0.022, 0.1535), v(0, 0.042, 0.164), v(-0.003, 0.024, 0.176),
    v(-0.006, -0.004, 0.178), v(-0.012, -0.026, 0.174), v(-0.035, -0.075, 0.169), v(-0.065, -0.18, 0.167),
    v(-0.1, -0.33, 0.165)]);
  const right = [...HFULL(), ...crDense([PE, ...TUCK, v(0.006, -0.035, 0.1635), v(0.03, -0.075, 0.168),
    v(0.065, -0.18, 0.167), v(0.1, -0.33, 0.165)]).slice(1)];
  return buildPose(left, right);
}

// ---------------------------------------------------------------- linha temporal
export const STEPS = [
  { t0: 0, t1: 4 }, { t0: 4, t1: 15 }, { t0: 15, t1: 20.5 }, { t0: 20.5, t1: 27 },
];
export const T_END = 27;

const ease = x => x <= 0 ? 0 : x >= 1 ? 1 : x * x * (3 - 2 * x);
const ease2 = x => x <= 0 ? 0 : x >= 1 ? 1 : x < 0.5 ? 4 * x * x * x : 1 - Math.pow(-2 * x + 2, 3) / 2;

let P = null;
function lerpInto(out, a, b, k) {
  for (let i = 0; i < a.length; i++) out[i] = a[i] + (b[i] - a[i]) * k;
}

export function poseAt(t, out) {
  if (!P) P = { A: poseA(), B: wrapPose(0), K0: wrapPose(C.TURNS * TAU), K0b: poseK0b(), K1: poseK1(), K2: poseK2(), K3: poseK3() };
  const seg = (t0, t1, a, b, e = ease) => lerpInto(out, a, b, e((t - t0) / (t1 - t0)));
  if (t < 0.8) out.set(P.A);
  else if (t < 4) seg(0.8, 4, P.A, P.B);
  else if (t < 12) wrapPose(C.TURNS * TAU * ease2((t - 4) / 8), out);
  else if (t < 13.3) seg(12, 13.3, P.K0, P.K0b);
  else if (t < 15) seg(13.3, 15, P.K0b, P.K1);
  else if (t < 17.8) seg(15, 17.8, P.K1, P.K2);
  else if (t < 20.5) seg(17.8, 20.5, P.K2, P.K3);
  else out.set(P.K3);
  return out;
}

// ---------------------------------------------------------------- frames
// Tangentes (T) e normal da face (Nn) ao longo do cinto, a partir das posições (P3).
export function computeFrames(P3, T, Nn) {
  // tangentes
  for (let i = 0; i < N; i++) {
    const a = Math.max(0, i - 1) * 3, b = Math.min(N - 1, i + 1) * 3, o = i * 3;
    let x = P3[b] - P3[a], y = P3[b + 1] - P3[a + 1], z = P3[b + 2] - P3[a + 2];
    const l = Math.hypot(x, y, z) || 1; T[o] = x / l; T[o + 1] = y / l; T[o + 2] = z / l;
  }
  // normal da face: transporte paralelo a partir da âncora (início das voltas), para os dois lados
  const iA = Math.round(S0 / DS);
  const transport = (i, p) => {
    const o = i * 3, q = p * 3, tx = T[o], ty = T[o + 1], tz = T[o + 2];
    const ax = T[q], ay = T[q + 1], az = T[q + 2], vx = Nn[q], vy = Nn[q + 1], vz = Nn[q + 2];
    const kx = ay * tz - az * ty, ky = az * tx - ax * tz, kz = ax * ty - ay * tx;
    const c = ax * tx + ay * ty + az * tz;
    let nx = vx, ny = vy, nz = vz;
    if (c > -0.95) {
      const cx = ky * vz - kz * vy, cy = kz * vx - kx * vz, cz = kx * vy - ky * vx;
      const dx = ky * cz - kz * cy, dy = kz * cx - kx * cz, dz = kx * cy - ky * cx;
      const f = 1 / (1 + c);
      nx += cx + dx * f; ny += cy + dy * f; nz += cz + dz * f;
    }
    // puxa suavemente a face para fora do corpo (sem inverter o lado)
    const px = P3[o], pz = P3[o + 2];
    let hx = px / (C.A * C.A), hz = pz / (C.B * C.B);
    const hl = Math.hypot(hx, hz) || 1; hx /= hl; hz /= hl;
    const ht_ = hx * tx + hz * tz;
    let gx = hx - tx * ht_, gy = -ty * ht_, gz = hz - tz * ht_;
    const gl = Math.hypot(gx, gy, gz);
    if (gl > 0.6) {
      const sg = (gx * nx + gy * ny + gz * nz) >= 0 ? 1 : -1, k = HINT * (gl - 0.6) / 0.4;
      nx += (sg * gx / gl - nx) * k; ny += (sg * gy / gl - ny) * k; nz += (sg * gz / gl - nz) * k;
    }
    // assentar no chão
    const fy = P3[o + 1] - FLOOR_Y;
    if (fy < 0.06 && 1 - ty * ty > 0.2) {
      const k = Math.min(1, (0.06 - fy) / 0.05) * 0.35, sgn = ny >= 0 ? 1 : -1;
      nx += (-ty * tx * sgn - nx) * k; ny += ((1 - ty * ty) * sgn - ny) * k; nz += (-ty * tz * sgn - nz) * k;
    }
    const d = nx * tx + ny * ty + nz * tz;
    nx -= tx * d; ny -= ty * d; nz -= tz * d;
    const l = Math.hypot(nx, ny, nz) || 1;
    Nn[o] = nx / l; Nn[o + 1] = ny / l; Nn[o + 2] = nz / l;
  };
  {
    const o = iA * 3, tx = T[o], ty = T[o + 1], tz = T[o + 2];
    let nx = P3[o] / (C.A * C.A), ny = 0, nz = P3[o + 2] / (C.B * C.B);
    const d = nx * tx + nz * tz; nx -= tx * d; ny -= ty * d; nz -= tz * d;
    const l = Math.hypot(nx, ny, nz) || 1; Nn[o] = nx / l; Nn[o + 1] = ny / l; Nn[o + 2] = nz / l;
  }
  for (let i = iA + 1; i < N; i++) transport(i, i - 1);
  for (let i = iA - 1; i >= 0; i--) transport(i, i + 1);
}

// ---------------------------------------------------------------- malha
export function createBeltMesh(material) {
  const g = new THREE.BufferGeometry();
  const pos = new Float32Array(N * RING * 3), nor = new Float32Array(N * RING * 3), uv = new Float32Array(N * RING * 2);
  const prof = [];
  for (let k = 0; k <= NW; k++) prof.push([1 - 2 * k / NW, 1]);
  for (let k = 0; k <= NW; k++) prof.push([-1 + 2 * k / NW, -1]);
  const V0 = C.FRONT_V0;
  for (let i = 0; i < N; i++) for (let k = 0; k < RING; k++) {
    const [sw, sn] = prof[k], o = (i * RING + k) * 2;
    uv[o] = i / (NT - 1);               // > 1 no prolongamento: a textura repete a última coluna (preto)
    uv[o + 1] = sn > 0 ? V0 + (1 - V0) * (0.5 + 0.5 * sw) : V0 * (0.5 + 0.5 * sw);
  }
  const idx = [];
  for (let i = 0; i < N - 1; i++) for (let k = 0; k < RING; k++) {
    const k2 = (k + 1) % RING, a = i * RING, b = (i + 1) * RING;
    idx.push(a + k, a + k2, b + k2, a + k, b + k2, b + k);
  }
  for (const [base, flip] of [[0, true], [(N - 1) * RING, false]])
    for (let k = 1; k < RING - 1; k++) flip ? idx.push(base, base + k + 1, base + k) : idx.push(base, base + k, base + k + 1);
  g.setIndex(idx);
  const pa = new THREE.BufferAttribute(pos, 3).setUsage(THREE.DynamicDrawUsage);
  const na = new THREE.BufferAttribute(nor, 3).setUsage(THREE.DynamicDrawUsage);
  g.setAttribute('position', pa); g.setAttribute('normal', na); g.setAttribute('uv', new THREE.BufferAttribute(uv, 2));
  g.boundingSphere = new THREE.Sphere(new THREE.Vector3(0, -0.3, 0), 3);
  const mesh = new THREE.Mesh(g, material);
  mesh.frustumCulled = false;

  const P3 = new Float32Array(N * 3), T = new Float32Array(N * 3), Nn = new Float32Array(N * 3);
  const hw = C.WIDTH / 2, ht = C.THICK / 2;

  mesh.userData.frames = () => ({ P3, T, Nn });
  // update(t): pose da linha temporal; update(t, src): posições dadas (ex.: simulação pré-calculada)
  mesh.userData.update = (t, src) => {
    if (src) P3.set(src); else poseAt(t, P3);
    computeFrames(P3, T, Nn);
    // vértices
    for (let i = 0; i < N; i++) {
      const o = i * 3;
      const px = P3[o], py = P3[o + 1], pz = P3[o + 2];
      const tx = T[o], ty = T[o + 1], tz = T[o + 2], nx = Nn[o], ny = Nn[o + 1], nz = Nn[o + 2];
      const wx = ny * tz - nz * ty, wy = nz * tx - nx * tz, wz = nx * ty - ny * tx;   // w = n × t
      for (let k = 0; k < RING; k++) {
        const [sw, sn] = prof[k], q = (i * RING + k) * 3;
        const bul = 1 - 0.3 * sw * sw;
        pos[q] = px + wx * sw * hw + nx * sn * ht * bul;
        pos[q + 1] = py + wy * sw * hw + ny * sn * ht * bul;
        pos[q + 2] = pz + wz * sw * hw + nz * sn * ht * bul;
        const e = sw * Math.abs(sw) * 0.9, fn = sn * (1 - 0.45 * sw * sw);
        let ax = nx * fn + wx * e, ay = ny * fn + wy * e, az = nz * fn + wz * e;
        const al = Math.hypot(ax, ay, az) || 1;
        nor[q] = ax / al; nor[q + 1] = ay / al; nor[q + 2] = az / al;
      }
    }
    pa.needsUpdate = true; na.needsUpdate = true;
  };
  return mesh;
}
