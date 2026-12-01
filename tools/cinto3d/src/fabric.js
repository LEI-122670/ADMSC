// Tecido do kimono: trama de algodão e brilho de tecido, sem descarregar imagens.
//  - weaveNormal(): textura de relevo de "grão de arroz" (a trama dos gis de judo / ju-jitsu), gerada aqui;
//  - fabricMaterial(): troca o material do modelo por um MeshPhysicalMaterial com "sheen" (o brilho aveludado do
//    algodão em luz rasante) e junta a trama por cima do relevo do modelo (pregas), sem o substituir.
import * as THREE from 'three';

let weave = null;
export function weaveNormal(renderer) {
  if (weave) return weave;
  const S = 64, h = new Float32Array(S * S);
  // grãos ovais em fiadas desencontradas (como tijolos): 4 grãos por bloco de 64 px
  for (let y = 0; y < S; y++) for (let x = 0; x < S; x++) {
    let v = 0;
    for (let row = -1; row <= 2; row++) for (let col = -1; col <= 2; col++) {
      const cx = col * 32 + (row & 1 ? 16 : 0) + 16, cy = row * 32 + 16;
      const dx = (((x - cx) % S) + S + S / 2) % S - S / 2, dy = (((y - cy) % S) + S + S / 2) % S - S / 2;
      const r = Math.hypot(dx / 13, dy / 8);
      if (r < 1) v = Math.max(v, Math.cos(r * Math.PI / 2) ** 1.5);
    }
    h[y * S + x] = v + 0.06 * Math.sin(x * 0.8) * Math.sin(y * 0.8);   // fio fino por cima do grão
  }
  const data = new Uint8Array(S * S * 4), at = (x, y) => h[((y + S) % S) * S + ((x + S) % S)];
  for (let y = 0; y < S; y++) for (let x = 0; x < S; x++) {
    const nx = (at(x - 1, y) - at(x + 1, y)) * 1.6, ny = (at(x, y - 1) - at(x, y + 1)) * 1.6, l = Math.hypot(nx, ny, 1);
    const o = (y * S + x) * 4;
    data[o] = (nx / l * 0.5 + 0.5) * 255; data[o + 1] = (ny / l * 0.5 + 0.5) * 255; data[o + 2] = (1 / l * 0.5 + 0.5) * 255; data[o + 3] = 255;
  }
  weave = new THREE.DataTexture(data, S, S, THREE.RGBAFormat);
  weave.wrapS = weave.wrapT = THREE.RepeatWrapping;
  weave.magFilter = THREE.LinearFilter; weave.minFilter = THREE.LinearMipmapLinearFilter; weave.generateMipmaps = true;
  weave.anisotropy = Math.min(8, renderer.capabilities.getMaxAnisotropy());
  weave.needsUpdate = true;
  return weave;
}

/** @param src material do GLB; repeat: quantas vezes a trama se repete por unidade de UV; strength: força do relevo */
export function fabricMaterial(src, renderer, repeat, strength = 1.2) {
  const m = new THREE.MeshPhysicalMaterial({
    map: src.map, normalMap: src.normalMap, roughnessMap: src.roughnessMap,
    color: src.color, roughness: 1, metalness: 0, side: src.side,
    sheen: 1, sheenRoughness: 0.7, sheenColor: new THREE.Color(0x24221f),
    vertexColors: src.vertexColors,
  });
  // cor por vértice (kimono.mjs): compensação do tom junto ao cinto, guardada a dividir por 3
  if (src.vertexColors) m.color.multiplyScalar(3);
  m.color.multiplyScalar(0.8);                                 // algodão preto tingido: mais escuro do que a textura sozinha
  if (src.normalMap) m.normalScale.copy(src.normalScale);
  m.name = src.name;
  if (!src.normalMap) return m;                                // sem relevo no modelo: fica só o sheen
  const tex = weaveNormal(renderer);
  const u = { weaveMap: { value: tex }, weaveRepeat: { value: repeat }, weaveStrength: { value: strength } };
  m.userData.weave = u;
  m.onBeforeCompile = (sh) => {
    Object.assign(sh.uniforms, u);
    sh.fragmentShader = sh.fragmentShader
      .replace('#include <common>', '#include <common>\nuniform sampler2D weaveMap;\nuniform float weaveRepeat;\nuniform float weaveStrength;')
      .replace('#include <normal_fragment_maps>', `
        vec3 mapN = texture2D( normalMap, vNormalMapUv ).xyz * 2.0 - 1.0;
        mapN.xy *= normalScale;
        vec3 wv = texture2D( weaveMap, vNormalMapUv * weaveRepeat ).xyz * 2.0 - 1.0;
        mapN = normalize( vec3( mapN.xy + wv.xy * weaveStrength, mapN.z ) );   // trama por cima das pregas
        normal = normalize( tbn * mapN );`);
  };
  m.customProgramCacheKey = () => 'tecido';
  return m;
}
