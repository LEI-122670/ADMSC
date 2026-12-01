// Física do cinto, partilhada pela simulação pré-calculada (bake.mjs) e pelo balanço no site.
//
// O cinto é uma corrente de N pontos (dinâmica baseada em posições, PBD) com:
//  - comprimento fixo entre pontos vizinhos (não estica);
//  - rigidez à flexão (dobra pouco e tende a endireitar) e rigidez lateral (uma fita de 4 cm quase não
//    dobra de lado), em várias escalas;
//  - peso e resistência do ar;
//  - colisões com o corpo e com as voltas do cinto, com atrito;
//  - colisões do cinto consigo próprio com a largura da fita: cada parte lembra-se de que lado da outra
//    estava, por isso uma fita nunca atravessa a outra.
// Os pontos com peso inverso 0 (inv[i] = 0) não são mexidos pela física (presos ou guiados).
import { computeFrames, N, DS } from './belt.js';
import { C } from './constants.js';
import { KIMONO } from './kimonoSurface.js';

export const G = -9.8;
const RAD = 0.0033;                    // meia espessura + folga (colisão com superfícies)
const RPP = 0.0085;                    // distância mínima entre linhas centrais de duas partes do cinto
const PEN_MAX = 0.004;                 // correção máxima por iteração (sem impulsos bruscos)
const BEND_MIN = 1.5 * DS;             // dobra mais apertada permitida (~4 mm de raio)
const STRAIGHT = 0.04;                 // tendência a endireitar
const MU_S = 0.9, MU_K = 0.6;          // atrito cinto-cinto (estático / dinâmico)
const MU_BODY = 0.3;                   // atrito cinto-corpo
const K_LAT = 0.5;                     // rigidez lateral
const VISC = 0.3;                      // amortecimento interno do algodão: trava a vibração, não o balanço
const ROOT_MAX = 0.0002;               // correção máxima por iteração na saída do nó
const SPANS = [1, 2, 4, 8];
const HW = C.WIDTH / 2 * 0.92;         // meia largura útil da fita

// Corpo: perfil do manequim (raio por altura), cintura elíptica, e as voltas do cinto por cima.
const PROF = [[0, -0.34], [0.06, -0.336], [0.1, -0.32], [0.124, -0.28], [0.132, -0.2], [0.127, -0.11],
  [0.1215, -0.05], [0.1225, -0.02], [0.1238, 0.02], [0.128, 0.08], [0.138, 0.17], [0.147, 0.26], [0.149, 0.33]];
const SX = (C.A - 0.0045) / 0.1238;
const GO = 1 + 2 * C.DL / C.B;          // escala da volta exterior
function torsoR(y) {
  if (y <= PROF[0][1]) return 0;
  for (let k = 1; k < PROF.length; k++) if (y <= PROF[k][1]) {
    const [r0, y0] = PROF[k - 1], [r1, y1] = PROF[k];
    return r0 + (r1 - r0) * (y - y0) / (y1 - y0);
  }
  return PROF[PROF.length - 1][0];
}
const clamp = (v, a, b) => (v < a ? a : v > b ? b : v);

/**
 * @param X      posições (Float32Array N*3), alteradas no sítio
 * @param inv    peso inverso por ponto (1 livre, 0 preso/guiado)
 * @param free   pontos que a física integra (os que podem ficar livres)
 * @param cand   pontos que entram nas colisões do cinto consigo próprio
 * @param rest   comprimentos de repouso entre vizinhos
 */
export function createSim({ X, inv, free, cand, rest }) {
  const Xp = Float32Array.from(X);
  const T = new Float32Array(N * 3), NN = new Float32Array(N * 3), LW = new Float32Array(N * 3), V = new Float32Array(N * 3);
  const arm = (i) => (i < N / 2 ? 0 : 1);
  let pairs = [];
  // só as restrições que tocam em pontos que podem mexer-se (o resto do cinto está preso)
  const can = new Uint8Array(N); for (const i of free) can[i] = 1;
  const pick = (lo, hi, f) => { const a = []; for (let i = lo; i < hi; i++) if (f(i)) a.push(i); return Int32Array.from(a); };
  const SEG = pick(0, N - 1, (i) => can[i] || can[i + 1]);
  const BEND = pick(0, N - 2, (i) => can[i] || can[i + 2]);
  const LAT = SPANS.map((sp) => pick(sp, N - sp, (i) => can[i] || can[i - sp] || can[i + sp]));
  const sim = { X, Xp, inv, T, NN, mu: 1, kLat: K_LAT, kLong: K_LAT, body: true, visc: VISC, damp: 0.003, crossings: 0 };

  function frames() {
    computeFrames(X, T, NN);
    for (let i = 0; i < N; i++) {
      const o = i * 3, tx = T[o], ty = T[o + 1], tz = T[o + 2], nx = NN[o], ny = NN[o + 1], nz = NN[o + 2];
      LW[o] = ny * tz - nz * ty; LW[o + 1] = nz * tx - nx * tz; LW[o + 2] = nx * ty - ny * tx;
    }
  }

  // pares de partes do cinto próximas (grelha espacial); margin alarga a procura quando se reutiliza
  function buildPairs(margin = 0) {
    const cell = 0.05, grid = new Map(), key = (a, b, c) => (a * 73856093) ^ (b * 19349663) ^ (c * 83492791);
    for (const i of cand) {
      const o = i * 3, k = key(Math.floor(X[o] / cell), Math.floor(X[o + 1] / cell), Math.floor(X[o + 2] / cell));
      (grid.get(k) || grid.set(k, []).get(k)).push(i);
    }
    pairs = [];
    const lim = (2 * HW + RPP + margin) ** 2;
    for (const i of cand) {
      const o = i * 3, cx = Math.floor(X[o] / cell), cy = Math.floor(X[o + 1] / cell), cz = Math.floor(X[o + 2] / cell);
      for (let a = -1; a <= 1; a++) for (let b = -1; b <= 1; b++) for (let c = -1; c <= 1; c++) {
        const lst = grid.get(key(cx + a, cy + b, cz + c));
        if (!lst) continue;
        for (const j of lst) {
          if (j <= i || (!inv[i] && !inv[j])) continue;
          if (arm(i) === arm(j) && j - i < 12) continue;
          const q = j * 3, d2 = (X[q] - X[o]) ** 2 + (X[q + 1] - X[o + 1]) ** 2 + (X[q + 2] - X[o + 2]) ** 2;
          if (d2 < lim) pairs.push(i, j);
        }
      }
    }
  }

  function solveDist(i, j, L, k = 1) {
    const wi = inv[i], wj = inv[j], w = wi + wj;
    if (!w) return;
    const a = i * 3, b = j * 3;
    const dx = X[b] - X[a], dy = X[b + 1] - X[a + 1], dz = X[b + 2] - X[a + 2];
    const d = Math.hypot(dx, dy, dz) || 1e-9, c = (d - L) / d / w * k;
    X[a] += dx * c * wi; X[a + 1] += dy * c * wi; X[a + 2] += dz * c * wi;
    X[b] -= dx * c * wj; X[b + 1] -= dy * c * wj; X[b + 2] -= dz * c * wj;
  }

  function pushOut(o, ax, az) {
    const s = Math.hypot(X[o] / ax, X[o + 2] / az);
    if (s < 1 && s > 1e-6) {
      const px = X[o], pz = X[o + 2];
      X[o] /= s; X[o + 2] /= s;
      const pen = Math.hypot(X[o] - px, X[o + 2] - pz);
      let nx = X[o] / (ax * ax), nz = X[o + 2] / (az * az); const nl = Math.hypot(nx, nz) || 1; nx /= nl; nz /= nl;
      const dx = X[o] - Xp[o], dy = X[o + 1] - Xp[o + 1], dz = X[o + 2] - Xp[o + 2], dn = dx * nx + dz * nz;
      const tx = dx - dn * nx, tz = dz - dn * nz, tl = Math.hypot(tx, dy, tz);
      const k = tl > 1e-9 ? Math.min(1, MU_BODY * pen / tl) : 0;      // atrito de Coulomb
      X[o] -= tx * k; X[o + 1] -= dy * k; X[o + 2] -= tz * k;
    }
  }
  // Frente do kimono (mapa de alturas): um ponto à frente do corpo não pode ficar dentro do tecido.
  function kimonoZ(x, y) {
    const K = KIMONO, fx = (x - K.x0) / K.d, fy = (y - K.y0) / K.d;
    const gx = Math.floor(fx), gy = Math.floor(fy);
    if (gx < 0 || gy < 0 || gx >= K.nx - 1 || gy >= K.ny - 1) return -1;
    const a = K.z[gy * K.nx + gx], b = K.z[gy * K.nx + gx + 1], c = K.z[(gy + 1) * K.nx + gx], d = K.z[(gy + 1) * K.nx + gx + 1];
    if (a < 0 || b < 0 || c < 0 || d < 0) return Math.max(a, b, c, d) / 1000;
    const u = fx - gx, v = fy - gy;
    return ((a * (1 - u) + b * u) * (1 - v) + (c * (1 - u) + d * u) * v) / 1000;
  }
  function collideKimono(o) {
    const zf = kimonoZ(X[o], X[o + 1]);
    if (zf <= 0) return;
    const pen = zf + RAD - X[o + 2];
    if (pen <= 0 || pen > 0.05) return;                            // só quem está à frente (ou acabou de entrar)
    X[o + 2] += pen;
    const dx = X[o] - Xp[o], dy = X[o + 1] - Xp[o + 1], tl = Math.hypot(dx, dy);  // atrito no tecido
    const k = tl > 1e-9 ? Math.min(1, MU_BODY * pen / tl) : 0;
    X[o] -= dx * k; X[o + 1] -= dy * k;
  }
  function collideBody(i) {
    const o = i * 3, y = X[o + 1];
    const r = torsoR(y);
    if (r > 0) pushOut(o, SX * r + RAD, r + RAD);
    collideKimono(o);
    if (y > -C.WIDTH / 2 - 0.004 && y < C.WIDTH / 2 + 0.012) pushOut(o, C.A * GO + C.THICK / 2 + RAD, C.B * GO + C.THICK / 2 + RAD);
  }

  // Duas partes do cinto como segmentos transversais (a largura da fita) a pelo menos RPP uma da outra.
  function sepRibbon(i, j) {
    const wi = inv[i], wj = inv[j], w = wi + wj;
    if (!w) return;
    const a = i * 3, b = j * 3;
    const ux = LW[a], uy = LW[a + 1], uz = LW[a + 2], vx = LW[b], vy = LW[b + 1], vz = LW[b + 2];
    const dx = X[a] - X[b], dy = X[a + 1] - X[b + 1], dz = X[a + 2] - X[b + 2];
    const bb = ux * vx + uy * vy + uz * vz, e = ux * dx + uy * dy + uz * dz, f = vx * dx + vy * dy + vz * dz;
    const den = 1 - bb * bb;
    let s = den > 1e-6 ? clamp((bb * f - e) / den, -HW, HW) : 0;
    const r = clamp(bb * s + f, -HW, HW);
    s = clamp(bb * r - e, -HW, HW);
    let cx = dx + ux * s - vx * r, cy = dy + uy * s - vy * r, cz = dz + uz * s - vz * r;
    let d = Math.hypot(cx, cy, cz);
    // lado em que estavam no passo anterior: se trocaram de lado, volta a pô-las como estavam
    const qx = Xp[a] - Xp[b] + ux * s - vx * r, qy = Xp[a + 1] - Xp[b + 1] + uy * s - vy * r, qz = Xp[a + 2] - Xp[b + 2] + uz * s - vz * r;
    const ql = Math.hypot(qx, qy, qz);
    let depth;
    if (ql > 1e-5 && cx * qx + cy * qy + cz * qz < 0) {
      cx = qx / ql; cy = qy / ql; cz = qz / ql;
      depth = RPP + d;
      sim.crossings++;
    } else {
      if (d >= RPP) return;
      if (d < 1e-6) {
        const pn = (Xp[a] - Xp[b]) * NN[b] + (Xp[a + 1] - Xp[b + 1]) * NN[b + 1] + (Xp[a + 2] - Xp[b + 2]) * NN[b + 2];
        const sg = pn >= 0 ? 1 : -1; cx = NN[b] * sg; cy = NN[b + 1] * sg; cz = NN[b + 2] * sg; d = 1e-6;
      } else { cx /= d; cy /= d; cz /= d; }
      depth = RPP - d;
    }
    const pen = Math.min(depth, PEN_MAX), c = pen / w;
    X[a] += cx * c * wi; X[a + 1] += cy * c * wi; X[a + 2] += cz * c * wi;
    X[b] -= cx * c * wj; X[b + 1] -= cy * c * wj; X[b + 2] -= cz * c * wj;
    // atrito
    let rx = (X[a] - Xp[a]) - (X[b] - Xp[b]), ry = (X[a + 1] - Xp[a + 1]) - (X[b + 1] - Xp[b + 1]), rz = (X[a + 2] - Xp[a + 2]) - (X[b + 2] - Xp[b + 2]);
    const rn = rx * cx + ry * cy + rz * cz; rx -= rn * cx; ry -= rn * cy; rz -= rn * cz;
    const rt = Math.hypot(rx, ry, rz);
    if (rt < 1e-9) return;
    const k = (rt < MU_S * sim.mu * pen ? 1 : Math.min(1, MU_K * sim.mu * pen / rt)) / w;
    X[a] -= rx * k * wi; X[a + 1] -= ry * k * wi; X[a + 2] -= rz * k * wi;
    X[b] += rx * k * wj; X[b + 1] += ry * k * wj; X[b + 2] += rz * k * wj;
  }

  function lateral() {
    const kLong = sim.kLong;
    for (let si = 0; si < SPANS.length; si++) for (const i of LAT[si]) {
      const sp = SPANS[si];
      if (sp > 1 && !kLong) break;
      const wi = inv[i], wa = inv[i - sp], wb = inv[i + sp];
      if (sp > 1 ? !(wi && wa && wb) : (!wi && !wa && !wb)) continue;   // escalas longas: só em partes livres
      const o = i * 3, a = o - 3 * sp, b = o + 3 * sp;
      if (sp > 1 && T[a] * T[b] + T[a + 1] * T[b + 1] + T[a + 2] * T[b + 2] < -0.3) continue;   // dobras em U
      const tx = T[o], ty = T[o + 1], tz = T[o + 2], nx = NN[o], ny = NN[o + 1], nz = NN[o + 2];
      const lx = ny * tz - nz * ty, ly = nz * tx - nx * tz, lz = nx * ty - ny * tx;
      const lat = (X[o] - (X[a] + X[b]) / 2) * lx + (X[o + 1] - (X[a + 1] + X[b + 1]) / 2) * ly + (X[o + 2] - (X[a + 2] + X[b + 2]) / 2) * lz;
      const den = wi + 0.25 * (wa + wb);
      if (!den) continue;
      const l = -lat / den * (sp > 1 ? kLong : sim.kLat);
      X[o] += lx * l * wi; X[o + 1] += ly * l * wi; X[o + 2] += lz * l * wi;
      X[a] -= lx * l * wa / 2; X[a + 1] -= ly * l * wa / 2; X[a + 2] -= lz * l * wa / 2;
      X[b] -= lx * l * wb / 2; X[b + 1] -= ly * l * wb / 2; X[b + 2] -= lz * l * wb / 2;
    }
  }

  // Saída do nó: o nó apertado prende a fita e fixa o ângulo com que ela sai (r.dir). Nos primeiros pontos
  // livres, a fita resiste a dobrar de lado em relação a essa direção (cada vez menos ao longo da ponta).
  // Só no plano da fita: para a frente e para trás dobra livremente.
  function roots() {
    for (const r of sim.roots) {
      if (!r.dir || !r.k) continue;
      const b = r.b * 3, [tx, ty, tz] = r.dir;
      let along = 0;
      for (let m = 1; m <= r.n; m++) {
        const i = r.b - m * r.inward, o = i * 3;
        along += rest[Math.min(i, i + r.inward)];
        if (!inv[i]) continue;
        const ex = X[o] - (X[b] + tx * along), ey = X[o + 1] - (X[b + 1] + ty * along), ez = X[o + 2] - (X[b + 2] + tz * along);
        const lat = ex * LW[o] + ey * LW[o + 1] + ez * LW[o + 2], k = r.k * (1 - m / (r.n + 1));
        const c = clamp(lat * k, -ROOT_MAX, ROOT_MAX) / (lat || 1);   // correção pequena: sem dar velocidade à fita
        X[o] -= LW[o] * lat * c; X[o + 1] -= LW[o + 1] * lat * c; X[o + 2] -= LW[o + 2] * lat * c;
      }
    }
  }
  // direção de saída atual (corda dos primeiros n pontos livres): é o ângulo que o nó fixa ao travar
  sim.rootDir = (r) => {
    const b = r.b * 3, e = (r.b - r.n * r.inward) * 3;
    const d = [X[e] - X[b], X[e + 1] - X[b + 1], X[e + 2] - X[b + 2]], l = Math.hypot(...d) || 1;
    return d.map((v) => v / l);
  };
  sim.roots = [];

  /**
   * Um passo de tempo.
   * opts.kin(first)  põe os pontos guiados (mãos, nó) na posição deste instante; first: início do passo
   * opts.iter        iterações do solver
   * opts.frames      recalcular a orientação da fita neste passo (caro)
   * opts.pairs       recalcular os pares de colisão neste passo
   */
  sim.step = function step(dt, { kin = null, iter = 3, frames: doFrames = true, pairs: doPairs = true, margin = 0 } = {}) {
    const g = G * dt * dt, keep = 1 - sim.damp, c = sim.visc;
    // velocidades; o amortecimento interno aproxima a velocidade de cada ponto da dos vizinhos
    for (let i = 0; i < N; i++) { const o = i * 3; V[o] = X[o] - Xp[o]; V[o + 1] = X[o + 1] - Xp[o + 1]; V[o + 2] = X[o + 2] - Xp[o + 2]; }
    for (const i of free) {
      if (!inv[i]) continue;
      const o = i * 3, a = (i > 0 ? i - 1 : i) * 3, b = (i < N - 1 ? i + 1 : i) * 3;
      const vx = (V[o] + c * ((V[a] + V[b]) / 2 - V[o])) * keep;
      const vy = (V[o + 1] + c * ((V[a + 1] + V[b + 1]) / 2 - V[o + 1])) * keep;
      const vz = (V[o + 2] + c * ((V[a + 2] + V[b + 2]) / 2 - V[o + 2])) * keep;
      Xp[o] = X[o]; Xp[o + 1] = X[o + 1]; Xp[o + 2] = X[o + 2];
      X[o] += vx; X[o + 1] += vy + g; X[o + 2] += vz;
    }
    if (kin) kin(true);
    if (doFrames) frames();
    if (doPairs) buildPairs(margin);
    for (let it = 0; it < iter; it++) {
      lateral();
      roots();
      for (let k = 0; k < SEG.length; k++) { const i = SEG[k]; if (inv[i] || inv[i + 1]) solveDist(i, i + 1, rest[i]); }
      for (let k = SEG.length - 1; k >= 0; k--) { const i = SEG[k]; if (inv[i] || inv[i + 1]) solveDist(i, i + 1, rest[i]); }
      for (const i of BEND) if (inv[i] || inv[i + 2]) {
        const a = i * 3, b = (i + 2) * 3;
        const d = Math.hypot(X[b] - X[a], X[b + 1] - X[a + 1], X[b + 2] - X[a + 2]);
        if (d < BEND_MIN) solveDist(i, i + 2, BEND_MIN, 0.6);
        else solveDist(i, i + 2, rest[i] + rest[i + 1], STRAIGHT / 4);
      }
      if (sim.body) for (const i of free) if (inv[i]) collideBody(i);
      for (let p = 0; p < pairs.length; p += 2) sepRibbon(pairs[p], pairs[p + 1]);
    }
    if (kin) kin(false);
  };
  sim.frames = frames;
  return sim;
}
