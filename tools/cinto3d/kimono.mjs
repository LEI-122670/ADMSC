// Prepara o kimono (modelo/kimono.glb) para o site:
//  1. cintura: o tecido debaixo do cinto encosta à face interior do cinto (sem ranhura entre o cinto e o pano),
//     com uma transição suave para cima e para baixo, como pano franzido pelo cinto;
//  2. normais calculadas no ficheiro, tecido sem metal;
//  3. otimização: malha simplificada (as pregas finas estão na textura de relevo), texturas WebP de 1024 px,
//     geometria quantizada e comprimida (meshopt);
//  4. gera src/kimonoSurface.js: a frente do tecido como mapa de alturas, para a física das pontas do cinto.
//
// Uso: node kimono.mjs   (depois: node bake.mjs && npm run build)
import { writeFileSync, statSync } from 'node:fs';
import { NodeIO } from '@gltf-transform/core';
import { ALL_EXTENSIONS } from '@gltf-transform/extensions';
import { weld, simplify, textureCompress, quantize, meshopt, dedup, prune, compactPrimitive } from '@gltf-transform/functions';
import { MeshoptEncoder, MeshoptSimplifier } from 'meshoptimizer';
import sharp from 'sharp';
import { C } from './src/constants.js';

const SRC = new URL('./modelo/kimono.glb', import.meta.url);
const OUT_GLB = new URL('../../public_html/assets/img/cinto3d/kimono.glb', import.meta.url);
const OUT_JS = new URL('./src/kimonoSurface.js', import.meta.url);

await MeshoptEncoder.ready;
await MeshoptSimplifier.ready;
const io = new NodeIO().registerExtensions(ALL_EXTENSIONS).registerDependencies({ 'meshopt.encoder': MeshoptEncoder });
const doc = await io.read(SRC.pathname.replace(/^\/([A-Za-z]:)/, '$1'));
// Peças: as do tronco são apertadas pelo cinto e servem de superfície para as pontas; mangas e punhos ficam como estão.
const ARMS = ['mangas', 'punhos', 'bracos'];
const SURFACE = ['tronco', 'tampas', 'lapela_gola', 'bainha', 'casaco', 'orla'];
const OVER = { lapela_gola: 0.006, orla: 0.006, bordado: 0.004 };   // peças por cima do tronco: ficam por cima
const isBody = (n) => !ARMS.includes(n);

// ---------------------------------------------------------------- 0. sem a parte de trás
// A câmara é fixa, de frente: os triângulos de trás (todos os vértices com z < BACK) nunca se veem.
const BACK = -0.04;
let cutTris = 0;
for (const mesh of doc.getRoot().listMeshes()) for (const prim of mesh.listPrimitives()) {
  const pos = prim.getAttribute('POSITION'), idx = prim.getIndices();
  if (!idx) continue;
  const keep = [], a = idx.getArray(), p = [0, 0, 0], z = (i) => (pos.getElement(i, p), p[2]);
  for (let t = 0; t < a.length; t += 3) {
    if (z(a[t]) < BACK && z(a[t + 1]) < BACK && z(a[t + 2]) < BACK) { cutTris++; continue; }
    keep.push(a[t], a[t + 1], a[t + 2]);
  }
  idx.setArray(new Uint32Array(keep));
  compactPrimitive(prim);                                    // tira os vértices que deixaram de ser usados
}

// ---------------------------------------------------------------- 1. cintura junto ao cinto
// Face interior da primeira volta do cinto (elipse) e meia largura do cinto.
const IA = C.A - C.THICK / 2, IB = C.B - C.THICK / 2, HALF = C.WIDTH / 2;
const smooth = (x) => (x <= 0 ? 0 : x >= 1 ? 1 : x * x * (3 - 2 * x));
// O cinto aperta o pano. Raio do tecido (em unidades da face interior do cinto, por distância ao centro do cinto):
//  - debaixo do cinto: comprimido até à face interior (fica escondido pelo cinto);
//  - junto às bordas: encostado ao cinto (EDGE, ~5 mm para dentro da face exterior, que continua saliente);
//  - em ~4 cm volta à forma do modelo (franzido suave, sem rolos nem ranhuras).
// A mudança é monótona no raio, por isso as peças por cima (lapela) continuam por cima, com um mínimo de espessura.
const UNDER = 0.997, EDGE = 1.04;
function cinch(e, ay, over) {
  const step = smooth((ay - (HALF - 0.003)) / 0.006);          // degrau escondido pela borda do cinto
  const w = 1 - smooth((ay - HALF) / 0.04);                    // 1 junto à borda, 0 a ~4 cm
  const outside = e + (EDGE + over / IB - e) * w;               // puxa (para dentro ou para fora) até encostar ao cinto
  return UNDER + (outside - UNDER) * step;
}
for (const node of doc.getRoot().listNodes()) {
  if (!isBody(node.getName()) || !node.getMesh()) continue;
  const over = OVER[node.getName()] || 0;
  for (const prim of node.getMesh().listPrimitives()) {
    const pos = prim.getAttribute('POSITION'), p = [0, 0, 0];
    for (let i = 0; i < pos.getCount(); i++) {
      pos.getElement(i, p);
      const ay = Math.abs(p[1]);
      if (ay > HALF + 0.045) continue;
      const e = Math.hypot(p[0] / IA, p[2] / IB);              // 1 = face interior do cinto
      if (e < 1e-6) continue;
      const k = cinch(e, ay, over) / e;
      pos.setElement(i, [p[0] * k, p[1], p[2] * k]);
    }
  }
}

// ---------------------------------------------------------------- 1b. tom do tecido junto ao cinto
// A textura do modelo tem uma faixa mais escura pintada à volta da cintura (sombra de um cinto). Com o nosso cinto
// essa faixa sobra acima e abaixo dele e parece um buraco. Compensa-se com uma cor por vértice (só nessa zona),
// para o tecido ficar com o tom do resto do casaco; o franzido e as pregas ficam.
{
  const lin = (c) => { c /= 255; return c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; };
  for (const node of doc.getRoot().listNodes()) {
    if (!['casaco', 'tronco'].includes(node.getName()) || !node.getMesh()) continue;
    for (const prim of node.getMesh().listPrimitives()) {
      const tex = prim.getMaterial() && prim.getMaterial().getBaseColorTexture();
      if (!tex) continue;
      const { data, info } = await sharp(Buffer.from(tex.getImage())).removeAlpha().blur(6).raw().toBuffer({ resolveWithObject: true });
      const pos = prim.getAttribute('POSITION'), uv = prim.getAttribute('TEXCOORD_0'), n = pos.getCount(), p = [0, 0, 0], t = [0, 0];
      if (uv.getMax([0, 0]).some((v) => v > 1.001) || uv.getMin([0, 0]).some((v) => v < -0.001)) continue;   // textura repetida (trama): não tem sombra pintada
      const L = new Float32Array(n), Y = new Float32Array(n), Z = new Float32Array(n);
      for (let i = 0; i < n; i++) {
        pos.getElement(i, p); uv.getElement(i, t);
        const x = Math.min(info.width - 1, Math.max(0, Math.round(t[0] * info.width))), y = Math.min(info.height - 1, Math.max(0, Math.round(t[1] * info.height)));
        const o = (y * info.width + x) * 3;
        L[i] = 0.2126 * lin(data[o]) + 0.7152 * lin(data[o + 1]) + 0.0722 * lin(data[o + 2]); Y[i] = p[1]; Z[i] = p[2];
      }
      // tom de referência: o casaco à frente, longe do cinto (acima e abaixo)
      const ref = [];
      for (let i = 0; i < n; i++) if (Z[i] > 0 && Math.abs(Y[i]) > 0.08 && Math.abs(Y[i]) < 0.2) ref.push(L[i]);
      ref.sort((a, b) => a - b);
      const R = ref[Math.floor(ref.length / 2)];
      const col = new Float32Array(n * 3);
      let maxF = 1;
      for (let i = 0; i < n; i++) {
        const w = 1 - smooth((Math.abs(Y[i]) - 0.045) / 0.035);          // zona do cinto (até ~8 cm do centro)
        const f = 1 + (Math.min(3, Math.max(1, R / Math.max(L[i], 1e-4))) - 1) * w;
        col[i * 3] = col[i * 3 + 1] = col[i * 3 + 2] = Math.min(1, f / 3);   // guardado /3 (cores vão de 0 a 1)
        maxF = Math.max(maxF, f);
      }
      prim.setAttribute('COLOR_0', doc.createAccessor().setType('VEC3').setArray(col).setBuffer(pos.getBuffer()));
      console.log(`tom junto ao cinto: compensação até x${maxF.toFixed(2)}`);
    }
  }
}

// ---------------------------------------------------------------- 4. superfície da frente (antes de comprimir)
const X0 = -0.25, Y0 = -0.45, D = 0.01, NX = 51, NY = 61;
const zf = new Float32Array(NX * NY).fill(-1);
for (const node of doc.getRoot().listNodes()) {
  if (!SURFACE.includes(node.getName()) || !node.getMesh()) continue;
  for (const prim of node.getMesh().listPrimitives()) {
    const pos = prim.getAttribute('POSITION'), p = [0, 0, 0];
    for (let i = 0; i < pos.getCount(); i++) {
      pos.getElement(i, p);
      const [x, y, z] = p;
      if (z <= 0) continue;
      const gx = Math.round((x - X0) / D), gy = Math.round((y - Y0) / D);
      if (gx < 0 || gx >= NX || gy < 0 || gy >= NY) continue;
      const k = gy * NX + gx;
      if (z > zf[k]) zf[k] = z;
    }
  }
}
const surf = new Float32Array(zf);                            // tapa buracos: máximo das vizinhas
for (let gy = 0; gy < NY; gy++) for (let gx = 0; gx < NX; gx++) {
  let m = -1;
  for (let a = -1; a <= 1; a++) for (let c = -1; c <= 1; c++) {
    const x = gx + a, y = gy + c;
    if (x >= 0 && x < NX && y >= 0 && y < NY) m = Math.max(m, zf[y * NX + x]);
  }
  surf[gy * NX + gx] = m;
}
writeFileSync(OUT_JS, `// Gerado por kimono.mjs a partir de modelo/kimono.glb. Não editar à mão.
// Superfície da frente do kimono: z (mm) por célula de 1 cm; -1 = sem tecido.
export const KIMONO = { x0: ${X0}, y0: ${Y0}, d: ${D}, nx: ${NX}, ny: ${NY}, z: [${Array.from(surf, (v) => (v < 0 ? -1 : Math.round(v * 1000))).join(',')}] };
`);

// ---------------------------------------------------------------- 2. material: tecido
for (const m of doc.getRoot().listMaterials()) m.setMetallicFactor(0);

// ---------------------------------------------------------------- 3. otimização
// Normais suaves (as pregas ficam com volume; normais planas fazem o tecido facetado). Os vértices repetidos nas
// costuras das UV partilham a mesma normal, para não aparecerem riscas.
function smoothNormals(document) {
  for (const mesh of document.getRoot().listMeshes()) for (const prim of mesh.listPrimitives()) {
    if (prim.getAttribute('NORMAL') && !RECOMPUTE_NORMALS) continue;   // o modelo já traz normais (com os vincos)
    const pos = prim.getAttribute('POSITION'), idx = prim.getIndices(), n = pos.getCount();
    const P = new Float32Array(n * 3), p = [0, 0, 0];
    for (let i = 0; i < n; i++) { pos.getElement(i, p); P.set(p, i * 3); }
    const key = (i) => P.slice(i * 3, i * 3 + 3).map((v) => Math.round(v * 1e5)).join(',');
    const group = new Map(), gid = new Int32Array(n);
    for (let i = 0; i < n; i++) { const k = key(i); if (!group.has(k)) group.set(k, group.size); gid[i] = group.get(k); }
    const acc = new Float32Array(group.size * 3), a = idx ? idx.getArray() : Array.from({ length: n }, (_, i) => i);
    for (let t = 0; t < a.length; t += 3) {
      const i = a[t] * 3, j = a[t + 1] * 3, k = a[t + 2] * 3;
      const ux = P[j] - P[i], uy = P[j + 1] - P[i + 1], uz = P[j + 2] - P[i + 2], vx = P[k] - P[i], vy = P[k + 1] - P[i + 1], vz = P[k + 2] - P[i + 2];
      const nx = uy * vz - uz * vy, ny = uz * vx - ux * vz, nz = ux * vy - uy * vx;   // área x normal
      for (const q of [a[t], a[t + 1], a[t + 2]]) { const g = gid[q] * 3; acc[g] += nx; acc[g + 1] += ny; acc[g + 2] += nz; }
    }
    const N = new Float32Array(n * 3);
    for (let i = 0; i < n; i++) {
      const g = gid[i] * 3, l = Math.hypot(acc[g], acc[g + 1], acc[g + 2]) || 1;
      N[i * 3] = acc[g] / l; N[i * 3 + 1] = acc[g + 1] / l; N[i * 3 + 2] = acc[g + 2] / l;
    }
    const old = prim.getAttribute('NORMAL');
    const acc2 = document.createAccessor().setType('VEC3').setArray(N).setBuffer(pos.getBuffer());
    prim.setAttribute('NORMAL', acc2);
    if (old && !old.listParents().some((x) => x !== document.getRoot())) old.dispose();
  }
}
const RECOMPUTE_NORMALS = false;
// Tamanho da trama de algodão (src/fabric.js) em cada peça de tecido: quantas repetições por unidade de UV para um
// grão de ~1 cm. Calcula-se pela relação entre as medidas da peça e as suas UV; fica nos extras do nó (userData no site).
const WEAVE_PARTS = ['tronco', 'mangas', 'tampas', 'lapela_gola', 'bainha', 'punhos', 'casaco', 'orla'];
for (const node of doc.getRoot().listNodes()) {
  if (!WEAVE_PARTS.includes(node.getName()) || !node.getMesh()) continue;
  const prim = node.getMesh().listPrimitives()[0], pos = prim.getAttribute('POSITION'), uv = prim.getAttribute('TEXCOORD_0'), idx = prim.getIndices();
  if (!uv || !idx) continue;
  const a = idx.getArray(), r = [], p = [0, 0, 0], q = [0, 0, 0], s = [0, 0], t = [0, 0];
  for (let k = 0; k < a.length; k += 3 * 7) {
    pos.getElement(a[k], p); pos.getElement(a[k + 1], q); uv.getElement(a[k], s); uv.getElement(a[k + 1], t);
    const dw = Math.hypot(p[0] - q[0], p[1] - q[1], p[2] - q[2]), du = Math.hypot(s[0] - t[0], s[1] - t[1]);
    if (du > 1e-6 && dw > 1e-5) r.push(dw / du);
  }
  r.sort((x, y) => x - y);
  const metersPerUV = r[Math.floor(r.length / 2)];
  node.setExtras({ ...node.getExtras(), weaveRepeat: +(metersPerUV / 0.01).toFixed(2) });
}
const SIMPLIFY = 0.8;                                          // a frente fica com mais detalhe (a de trás já saiu)
const trisBefore = doc.getRoot().listMeshes().reduce((s, m) => s + m.listPrimitives().reduce((t, p) => t + (p.getIndices() ? p.getIndices().getCount() : p.getAttribute("POSITION").getCount()) / 3, 0), 0);
await doc.transform(
  dedup(),
  weld(),
  simplify({ simplifier: MeshoptSimplifier, ratio: SIMPLIFY, error: 0.0002 }),
  smoothNormals,
  // relevo a 512 px (as texturas de tecido repetem-se: chega e sobra); cor e rugosidade a 1024 px
  textureCompress({ encoder: sharp, targetFormat: 'webp', slots: /^normalTexture$/, resize: [512, 512], quality: 85 }),
  textureCompress({ encoder: sharp, targetFormat: 'webp', slots: /^(?!normalTexture$)/, resize: [1024, 1024], quality: 82 }),
  prune(),
  quantize(),
  meshopt({ encoder: MeshoptEncoder, level: 'high' }),
);
const trisAfter = doc.getRoot().listMeshes().reduce((s, m) => s + m.listPrimitives().reduce((t, p) => t + (p.getIndices() ? p.getIndices().getCount() : p.getAttribute("POSITION").getCount()) / 3, 0), 0);
await io.write(OUT_GLB.pathname.replace(/^\/([A-Za-z]:)/, '$1'), doc);

const kb = (u) => (statSync(u).size / 1024).toFixed(0);
console.log(`kimono: ${kb(SRC)} KB -> ${kb(OUT_GLB)} KB; triângulos de trás apagados: ${cutTris}; triângulos ${trisBefore} -> ${trisAfter}; superfície ${NX}x${NY}`);
