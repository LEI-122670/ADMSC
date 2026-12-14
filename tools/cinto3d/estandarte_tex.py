"""Texturas do estandarte 黒石流武術 (tecido escuro com bordado vermelho) e da vara de madeira.

Baseado no gen_tex.py original. Diferenças:
- o bordado usa a caligrafia do pendão do site (public_html/assets/img/pendao.png) em vez de uma fonte;
- texturas a metade da resolução (o estandarte ocupa pouco mais de 100 px no ecrã);
- grava em public_html/assets/img/estandarte/.

Correr a partir desta pasta:  python estandarte_tex.py   (precisa de numpy, opencv-python-headless e pillow)
"""
import os
import numpy as np
import cv2
from PIL import Image

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.normpath(os.path.join(HERE, "..", ".."))
OUT = os.path.join(ROOT, "public_html", "assets", "img", "estandarte")
SRC = os.path.join(ROOT, "public_html", "assets", "img", "pendao.png")

W_M, H_M = 0.30, 1.12                 # tamanho do tecido (m)
TW, TH = 512, 1912                    # textura (≈ 0,59 mm/px)
PX = TW / W_M                         # px por metro
RNG = np.random.default_rng(21)
os.makedirs(OUT, exist_ok=True)


def pnoise(h, w, s):
    """ruído suave (escala s px)."""
    sh, sw = max(2, h // s), max(2, w // s)
    n = RNG.standard_normal((sh, sw)).astype(np.float32)
    n = cv2.resize(n, (w, h), interpolation=cv2.INTER_CUBIC)
    return (n - n.mean()) / (n.std() + 1e-6)


yy, xx = np.mgrid[0:TH, 0:TW].astype(np.float32)
mm = PX / 1000.0                       # px por mm

# ---------------------------------------------------------------- bordado (máscara a partir da caligrafia)
cal = np.asarray(Image.open(SRC).convert("RGBA"))[..., 3].astype(np.float32) / 255
ch, cw = cal.shape
top_m, bot_m, max_w = 0.075, 1.060, 0.235          # entre a manga da vara e a bainha de baixo
scale = min((bot_m - top_m) * PX / ch, max_w * PX / cw)
nw, nh = int(round(cw * scale)), int(round(ch * scale))
cal = cv2.resize(cal, (nw, nh), interpolation=cv2.INTER_AREA)
K = np.zeros((TH, TW), np.float32)
x0 = (TW - nw) // 2
y0 = int(round((top_m + bot_m) / 2 * PX - nh / 2))
K[y0:y0 + nh, x0:x0 + nw] = cal
Kb = cv2.GaussianBlur(K, (0, 0), 0.9)

# ---------------------------------------------------------------- tecido
grain = pnoise(TH, TW, 2) * 0.5 + pnoise(TH, TW, 4) * 0.5
slub = pnoise(TH, TW // 8, 3)                                      # fios mais grossos (horizontais)
slub = cv2.resize(slub, (TW, TH), interpolation=cv2.INTER_LINEAR)
low = pnoise(TH, TW, 110)
twill = np.sin(2 * np.pi * (xx + yy) / max(1.6 * mm, 3.2))
x_mm, y_mm = xx / mm, yy / mm
Wmm, Hmm = W_M * 1000, H_M * 1000

# bainhas: laterais 8 mm, em baixo 18 mm; manga da vara em cima (30 mm)
SW = 0.55                                                          # largura do pesponto (mm)
side = np.minimum(x_mm, Wmm - x_mm)
fold_side = np.exp(-((side - 8) / 0.9) ** 2)
stitch_side = np.exp(-((side - 5.5) / SW) ** 2) * (((y_mm / 3.2) % 1) < 0.62)
bot = Hmm - y_mm
fold_bot = np.exp(-((bot - 18) / 1.0) ** 2)
stitch_bot = np.exp(-((bot - 14) / SW) ** 2) * (((x_mm / 3.2) % 1) < 0.62)
fold_top = np.exp(-((y_mm - 30) / 1.1) ** 2)
stitch_top = np.exp(-((y_mm - 26) / SW) ** 2) * (((x_mm / 3.2) % 1) < 0.62)
edge_round = np.clip(np.minimum(side, bot) / 1.2, 0, 1)
stitch = np.clip(stitch_side + stitch_bot + stitch_top, 0, 1)
fold = np.clip(fold_side + fold_bot + fold_top, 0, 1)

# relevo
satin = np.sin(2 * np.pi * (xx * 0.55 + yy * 0.83) / max(0.9 * mm, 3.0))
H = (0.10 * twill + 0.08 * grain + 0.10 * slub
     - 0.9 * fold + 0.45 * stitch - 0.6 * (1 - edge_round)
     + 1.3 * Kb + 0.22 * satin * K)

# cor (sRGB 0..1)
BASE = np.array([33, 28, 25], np.float32) / 255
RED = np.array([168, 20, 26], np.float32) / 255
THREAD = np.array([52, 46, 42], np.float32) / 255
shade = 1 + 0.06 * grain + 0.05 * twill + 0.06 * slub + 0.05 * low
col = BASE * shade[..., None]
col *= (1 - 0.45 * fold - 0.3 * (1 - edge_round))[..., None]
col = col * (1 - stitch[..., None]) + THREAD * stitch[..., None]
top_shadow = np.exp(-np.clip(y_mm - 2, 0, None) / 22) * 0.55       # sombra da vara
col *= (1 - top_shadow)[..., None]
emb = RED * (0.80 + 0.14 * (satin * 0.5 + 0.5) + 0.04 * grain)[..., None]
emb *= (0.72 + 0.28 * np.clip(Kb * 1.5, 0, 1))[..., None]
col = col * (1 - K[..., None]) + emb * K[..., None]
halo = np.clip(Kb - K, 0, 1) * 0.5                                  # sombra à volta do bordado
col *= (1 - halo)[..., None]

rough = np.clip(0.92 - 0.38 * K - 0.08 * stitch + 0.03 * grain, 0.35, 1)

# normal map (tangente, OpenGL)
amp = 0.00022
gx = cv2.Sobel(H, cv2.CV_32F, 1, 0, ksize=3) / 8 * PX * amp
gy = cv2.Sobel(H, cv2.CV_32F, 0, 1, ksize=3) / 8 * PX * amp
n = np.dstack([-gx, gy, np.ones_like(H)])
n /= np.linalg.norm(n, axis=2, keepdims=True)

to8 = lambda a: np.clip(a * 255 + 0.5, 0, 255).astype(np.uint8)
Image.fromarray(to8(col)).save(os.path.join(OUT, "tecido_cor.webp"), quality=84, method=6)
Image.fromarray(to8(n * 0.5 + 0.5)).resize((TW // 2, TH // 2), Image.LANCZOS).save(os.path.join(OUT, "tecido_normal.webp"), quality=86, method=6)
r8 = to8(rough)
Image.fromarray(r8).resize((TW // 2, TH // 2), Image.BILINEAR).convert("RGB").save(os.path.join(OUT, "tecido_rug.webp"), quality=78, method=6)

# ---------------------------------------------------------------- madeira da vara (256 x 32, ao longo da vara)
ww, wh = 256, 32
y2, x2 = np.mgrid[0:wh, 0:ww].astype(np.float32)
g = pnoise(wh, ww, 3) * 0.4
rings = np.sin(2 * np.pi * (y2 / 4.5 + 0.35 * np.sin(x2 / 35.0) + g * 0.25))
fib = cv2.resize(pnoise(wh, ww // 16, 2), (ww, wh)) * 0.5
wood = np.array([108, 70, 42], np.float32) / 255
wc = wood * (1 + 0.16 * rings + 0.10 * fib + 0.05 * g)[..., None]
Image.fromarray(to8(wc)).save(os.path.join(OUT, "madeira_cor.webp"), quality=82)

for f in sorted(os.listdir(OUT)):
    print(f, os.path.getsize(os.path.join(OUT, f)) // 1024, "KB")
