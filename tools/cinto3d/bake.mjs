// Simulação do aperto do nó (passos 3 e 4), calculada uma vez e gravada em binário.
//
// - O nó (a parte do cinto dentro e à volta do nó) segue o desenho do modelo: do laço largo (K2) ao nó
//   apertado (K3). As voltas do desenho não se atravessam.
// - As pontas são física (src/physics.js): peso, inércia, rigidez de fita, atrito e colisões com o corpo,
//   com o nó e uma com a outra. Uma fita nunca atravessa a outra.
// - As mãos seguram as pontas e puxam-nas para os lados enquanto o nó aperta. Nunca ficam mais longe do
//   nó do que o comprimento da ponta (o cinto não estica). Depois abrem aos poucos e as pontas caem com o peso.
//
// O fim desta animação é o ponto de partida do balanço no site, que usa a mesma física.
//
// Uso: node bake.mjs  ->  ../../public_html/assets/img/cinto3d/cinto_anim.bin   (DEBUG=1 mostra medições)
import { writeFileSync } from 'node:fs';
import { poseAt, N, DS } from './src/belt.js';
import { C } from './src/constants.js';
import { createSim } from './src/physics.js';

const FPS = 30, SUB = 48, DT = 1 / (FPS * SUB), ITER = 3;
const AIR = 3.0;                       // resistência do ar (1/s)

// ---------------------------------------------------------------- tempos (s)
// Preparação (não gravada): a partir da pose do modelo (K2), as mãos levam as pontas em arco para os lados e
// o nó fica folgado (KS). A gravação começa aí: só se vê o nó a apertar e as mãos a largar.
const PRE = 1.4, PREP = [-1.4, -0.6];
const LOOSE = +(process.env.LOOSE || 0.5);   // o nó já está feito, folgado: começa a meio caminho entre K2 e K3
const TIGHT = [0.15, 1.35];            // o nó aperta (até K3)
const RELEASE = 1.5, HAND_OPEN = 0.08, REL_DUR = 0.3;   // as mãos abrem (depressa); o nó trava (REL_DUR)
const END = 3.9;                       // fim da gravação
const PULL_ANGLE = 0.85;               // ângulo do puxão, a partir da vertical (rad)
const SLACK = 1.0;                     // as mãos seguram as pontas esticadas (no comprimento exato: puxam sem esticar)

// ---------------------------------------------------------------- poses do modelo
const pose = (t) => Float32Array.from(poseAt(t, new Float32Array(N * 3)));
const K1 = pose(15), K2 = pose(17.8), K3 = pose(20.5);
const rest = new Float32Array(N);
for (let i = 0; i < N - 1; i++) rest[i] = Math.hypot(K1[i*3+3]-K1[i*3], K1[i*3+4]-K1[i*3+1], K1[i*3+5]-K1[i*3+2]);

// pontos que mudam em relação a K1 (o resto do cinto fica como está)
const moving = [];
for (let i = 0; i < N; i++) {
  let m = 0;
  for (let c = 0; c < 3; c++) m = Math.max(m, Math.abs(K2[i*3+c] - K1[i*3+c]), Math.abs(K3[i*3+c] - K1[i*3+c]));
  if (m > 1e-5) moving.push(i);
}
// pontas livres: a parte que fica pendurada abaixo do nó no desenho final
let bL = 0; while (K3[bL * 3 + 1] < -0.07) bL++;              // 0..bL-1 livre; bL = fronteira (no nó)
let bR = N - 1; while (K3[bR * 3 + 1] < -0.07) bR--;          // bR+1..N-1 livre
const inv = new Float32Array(N), free = [];
for (let i = 0; i < bL; i++) { inv[i] = 1; free.push(i); }
for (let i = bR + 1; i < N; i++) { inv[i] = 1; free.push(i); }
const core = moving.filter((i) => !inv[i]);                  // nó: segue o desenho
const stored = [...new Set([...moving, ...free])].sort((a, b) => a - b);

const iA = Math.round(C.LEFT_LEN / DS), iH = Math.round((C.LEFT_LEN + C.HLEN) / DS);
const cand = [];
for (let i = 0; i <= iA; i++) cand.push(i);
for (let i = iH - 4; i < N; i++) cand.push(i);

const KS = K2.map((v, i) => v + (K3[i] - v) * LOOSE);
const X = Float32Array.from(K2);
const sim = createSim({ X, inv, free, cand, rest });
sim.damp = AIR * DT;
const ROOT_N = 20, ROOT_K = 0.3, SETTLE_T = 0.9, SETTLE_A = 0.7;   // saída do nó: comprimento, rigidez, quanto assenta
sim.roots = [{ b: bL, inward: 1, n: ROOT_N, k: 0, dir: null }, { b: bR, inward: -1, n: ROOT_N, k: 0, dir: null }];
const { Xp } = sim;

// ---------------------------------------------------------------- mãos
const ease = (x) => (x <= 0 ? 0 : x >= 1 ? 1 : x * x * (3 - 2 * x));
const arc = (i0, i1) => { let s = 0; for (let i = i0; i < i1; i++) s += rest[i]; return s; };
// Cada mão segura os últimos GRIP pontos da ponta. Com 1, o pulso acompanha a fita (sem dobra junto à mão).
const GRIP = 1;
const unit = (d) => { const l = Math.hypot(...d) || 1; return d.map((v) => v / l); };
const hands = [
  { tip: 0, inward: 1, b: bL, sg: -1, len: arc(0, bL), from: [K2[0], K2[1], K2[2]] },
  { tip: N - 1, inward: -1, b: bR, sg: 1, len: arc(bR, N - 1), from: [K2[(N - 1) * 3], K2[(N - 1) * 3 + 1], K2[(N - 1) * 3 + 2]] },
];
for (const h of hands) {
  h.dir = unit([h.sg * Math.sin(PULL_ANGLE), -Math.cos(PULL_ANGLE), 0.12]);
  const B0 = [K2[h.b * 3], K2[h.b * 3 + 1], K2[h.b * 3 + 2]], f = h.from.map((x, c) => x - B0[c]);
  h.d0 = Math.min(Math.hypot(...f), h.len * SLACK); h.v0 = unit(f);
  const o = (h.tip + h.inward) * 3, q = h.tip * 3;
}
// A mão leva a ponta num arco à volta do nó (a fita fica sempre direita), da posição inicial até ao puxão.
// Devolve a posição da mão e a direção do nó para a ponta.
// A mão leva a ponta num arco à volta do nó (a fita fica sempre direita) até à direção do puxão, e segura-a aí.
function handPos(h, t) {
  const o = h.b * 3, B = [X[o], X[o + 1], X[o + 2]];
  const u = ease((t - PREP[0]) / (PREP[1] - PREP[0]));
  const v = unit(h.v0.map((x, c) => x + (h.dir[c] - x) * u));
  const dist = h.d0 + (h.len * SLACK - h.d0) * u;
  return [B.map((x, c) => x + v[c] * dist), v];
}

let t = -PRE;
function kin(first) {
  // nó: K2 -> folgado (KS) na preparação; folgado -> apertado (K3) na gravação
  const A = t < 0 ? K2 : KS, Bk = t < 0 ? KS : K3;
  const k = t < 0 ? ease((t - PREP[0]) / (PREP[1] - PREP[0])) : ease((t - TIGHT[0]) / (TIGHT[1] - TIGHT[0]));
  for (const i of core) {
    const o = i * 3;
    if (first) { Xp[o] = X[o]; Xp[o + 1] = X[o + 1]; Xp[o + 2] = X[o + 2]; }
    for (let c = 0; c < 3; c++) X[o + c] = A[o + c] + (Bk[o + c] - A[o + c]) * k;
  }
  // mãos: seguram até RELEASE e depois abrem
  const grip = 1 - ease((t - RELEASE) / HAND_OPEN);
  // ao abrir as mãos o nó trava: fica com o ângulo de saída que as pontas tinham
  for (const r of sim.roots) {
    if (t >= RELEASE && !r.d0) {
      // ao largar, o nó assenta um pouco: a saída passa aos poucos da direção do puxão para meio caminho da vertical
      const d = sim.rootDir(r), m = [d[0] * (1 - SETTLE_A), d[1] * (1 - SETTLE_A) - SETTLE_A, d[2] * (1 - SETTLE_A)], l = Math.hypot(...m);
      r.d0 = d; r.d1 = m.map((v) => v / l);
    }
    if (r.d0) {
      const u = ease((t - RELEASE) / SETTLE_T), m = r.d0.map((v, c) => v + (r.d1[c] - v) * u), l = Math.hypot(...m);
      r.dir = m.map((v) => v / l);
    }
    r.k = r.dir ? ROOT_K * ease((t - RELEASE) / REL_DUR) : 0;
  }
  for (const h of hands) {
    const o = h.tip * 3;
    if (grip <= 0) { for (let m = 0; m < GRIP; m++) inv[h.tip + m * h.inward] = 1; continue; }
    const [p, v] = handPos(h, t), od = v.map((x) => -x);                 // a mão segura a fita virada para o nó
    for (let m = 0; m < GRIP; m++) {
      const i = h.tip + m * h.inward, q = i * 3;
      const g = [p[0] + od[0] * m * DS, p[1] + od[1] * m * DS, p[2] + od[2] * m * DS];
      if (grip >= 1) {
        inv[i] = 0;
        if (first) { Xp[q] = X[q]; Xp[q + 1] = X[q + 1]; Xp[q + 2] = X[q + 2]; }
        X[q] = g[0]; X[q + 1] = g[1]; X[q + 2] = g[2];
      } else {
        inv[i] = 1;
        const s = grip * grip * 0.5;
        for (let c = 0; c < 3; c++) X[q + c] += (g[c] - X[q + c]) * s;
      }
    }
  }
}

// ---------------------------------------------------------------- simulação
const frames = [];
let maxStretch = 0, worstAt = 0;
const nFrames = Math.round(END * FPS) + 1;
for (let f = -Math.round(PRE * FPS); f < nFrames; f++) {
  if (f >= 0) {
    const rec = new Float32Array(stored.length * 3);
    stored.forEach((i, k) => { rec[k * 3] = X[i * 3]; rec[k * 3 + 1] = X[i * 3 + 1]; rec[k * 3 + 2] = X[i * 3 + 2]; });
    frames.push(rec);
    // esticamento nas pontas (onde há física)
    let fs = 0;
    for (const i of free) for (const j of [i - 1, i]) {
      if (j < 0 || j >= N - 1) continue;
      const a = j * 3, s = Math.hypot(X[a + 3] - X[a], X[a + 4] - X[a + 1], X[a + 5] - X[a + 2]) / rest[j] - 1;
      if (s > fs) fs = s;
    }
    if (fs > maxStretch) { maxStretch = fs; worstAt = t; }
    if (process.env.DEBUG && f % 6 === 0) {
      const p = (i) => [X[i * 3], X[i * 3 + 1], X[i * 3 + 2]].map((v) => v.toFixed(3)).join(',');
      console.log(t.toFixed(2), 'esticamento', (fs * 100).toFixed(2) + '%', 'pontas', p(0), p(N - 1), 'atravessamentos', sim.crossings);
    }
  }
  if (f === nFrames - 1) break;
  for (let s = 0; s < SUB; s++) { t += DT; sim.step(DT, { kin, iter: ITER }); }
}

// ---------------------------------------------------------------- suavização no tempo
// Filtro binomial (1 4 6 4 1) em cada trajetória: tira o tremor das pequenas correções de contacto.
{
  const W = [1, 4, 6, 4, 1], n = frames.length, m = frames[0].length, src = frames.map((fr) => Float32Array.from(fr));
  for (let f = 0; f < n; f++) for (let v = 0; v < m; v++) {
    let acc = 0, ws = 0;
    for (let k = -2; k <= 2; k++) { const g = Math.min(n - 1, Math.max(0, f + k)); acc += src[g][v] * W[k + 2]; ws += W[k + 2]; }
    frames[f][v] = acc / ws;
  }
}
let worst = 0, wf = 0;
for (let f = 1; f < frames.length - 1; f++) for (let v = 0; v < frames[f].length; v++) {
  const acc = Math.abs(frames[f + 1][v] - 2 * frames[f][v] + frames[f - 1][v]) * 1000;
  if (acc > worst) { worst = acc; wf = f; }
}

// ---------------------------------------------------------------- gravação
// Int16: [nFrames, nPontos, FPS, ...índices, ...frames (x,y,z * 16000)]
const Q = 16000;
const out = new Int16Array(3 + stored.length + frames.length * stored.length * 3);
out[0] = frames.length; out[1] = stored.length; out[2] = FPS;
stored.forEach((i, k) => { out[3 + k] = i; });
let o = 3 + stored.length;
for (const fr of frames) for (const v of fr) out[o++] = Math.max(-32767, Math.min(32767, Math.round(v * Q)));
const file = new URL('../../public_html/assets/img/cinto3d/cinto_anim.bin', import.meta.url);
writeFileSync(file, Buffer.from(out.buffer));
console.log(`pontas livres: esq. 0..${bL - 1}, dir. ${bR + 1}..${N - 1}; nó guiado: ${core.length} pontos; frames: ${frames.length}`);
console.log(`esticamento máx. nas pontas: ${(maxStretch * 100).toFixed(2)}% (${worstAt.toFixed(2)} s); atravessamentos corrigidos: ${sim.crossings}; maior aceleração: ${worst.toFixed(2)} mm/frame² (${(wf / FPS).toFixed(2)} s); ${(out.byteLength / 1024).toFixed(0)} KB`);
