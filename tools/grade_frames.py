"""Photographic finishing grade applied to rendered PNG frames (after Cycles + AgX), identical for every frame.

    python3 tools/grade_frames.py <look> <in.png> [<in2.png> ...]      -> writes <name>_<look>.png next to each input
    looks: natural | warm | film      (see LOOKS below)

Done on the display-referred frames on purpose: it can be re-tuned at any time without re-rendering anything.
Steps: halation/bloom from the highlights, slight lateral chromatic aberration, colour (saturation + warmth),
gentle S-curve, soft vignette, fine grain (seeded per frame so it moves in the animation).
"""
import os, sys, math, random
from PIL import Image, ImageChops, ImageEnhance, ImageFilter

LOOKS = {
    #           sat   contrast warm(r,g,b gains)      lift   bloom  CA(px)  vignette grain
    'natural': (0.97, 0.06, (1.00, 1.00, 0.985),     0.012, 0.10, 0.8,    0.10,    3.0),
    'warm':    (0.95, 0.10, (1.035, 1.0, 0.95),      0.018, 0.16, 1.0,    0.16,    3.5),
    'film':    (0.90, 0.14, (1.03, 1.0, 0.96),       0.03,  0.20, 1.2,    0.20,    5.0),
}

def s_curve(c):
    """per-channel LUT: gentle S around mid-grey, strength c."""
    lut = []
    for i in range(256):
        x = i / 255
        y = x + c * math.sin(2 * math.pi * x) * -0.5 / math.pi * 1.0 if False else x + c * (x - 0.5) * (1 - abs(2 * x - 1)) * 1.0
        lut.append(max(0, min(255, round(y * 255))))
    return lut

def grade(path, look, seed=0):
    sat, con, warm, lift, bloom, ca, vig, grain = LOOKS[look]
    im = Image.open(path).convert('RGB'); W, H = im.size
    # 1) halation / bloom: bright parts, blurred wide, screened back (warm tint like real film halation)
    hi = im.convert('L').point(lambda v: max(0, v - 200) * 4)
    glow = Image.merge('RGB', [hi.point(lambda v, k=k: min(255, int(v * k))) for k in (1.0, 0.8, 0.6)])
    glow = glow.filter(ImageFilter.GaussianBlur(W / 80))
    im = ImageChops.screen(im, ImageEnhance.Brightness(glow).enhance(bloom))
    # 2) lateral chromatic aberration: red slightly larger, blue slightly smaller (grows towards the edges)
    if ca:
        r, g, b = im.split()
        def scale(ch, px):
            f = 1 + 2 * px / W; w2, h2 = round(W * f), round(H * f)
            big = ch.resize((w2, h2), Image.BICUBIC)
            return big.crop(((w2 - W) // 2, (h2 - H) // 2, (w2 - W) // 2 + W, (h2 - H) // 2 + H))
        r = scale(r, ca); b = scale(b, -ca) if False else b.resize((W, H))
        bb = Image.new('L', (W, H)); bs = b.resize((round(W * (1 - 2 * ca / W)), round(H * (1 - 2 * ca / W))), Image.BICUBIC)
        bb.paste(b); bb.paste(bs, ((W - bs.size[0]) // 2, (H - bs.size[1]) // 2)); b = bb
        im = Image.merge('RGB', (r, g, b))
    # 3) colour: saturation, warmth gains, black lift
    im = ImageEnhance.Color(im).enhance(sat)
    lut = []
    for k in warm:
        lut += [max(0, min(255, round((lift + (1 - lift) * (i / 255)) * k * 255))) for i in range(256)]
    im = im.point(lut)
    # 4) gentle S-curve
    sc = s_curve(con); im = im.point(sc * 3)
    # 5) vignette (soft radial falloff)
    if vig:
        m = Image.radial_gradient('L').resize((W, H), Image.BICUBIC)       # 0 centre -> 255 edge
        m = m.point(lambda v: 255 - int(vig * 255 * max(0.0, (v / 255 - 0.45) / 0.55) ** 1.6))
        im = ImageChops.multiply(im, Image.merge('RGB', (m, m, m)))
    # 6) fine grain, different every frame
    if grain:
        random.seed(seed)
        n = Image.effect_noise((W, H), grain * 6).point(lambda v: 128 + (v - 128) // 3)
        im = ImageChops.overlay(im, Image.merge('RGB', (n, n, n)))
    return im

if __name__ == '__main__':
    look = sys.argv[1]
    if len(sys.argv) == 3 and os.path.isdir(sys.argv[2]):      # a frames folder -> <folder>_<look>/ (same names)
        src = sys.argv[2].rstrip('/'); dst = f'{src}_{look}'; os.makedirs(dst, exist_ok=True)
        names = sorted(f for f in os.listdir(src) if f.endswith('.png') and os.path.getsize(os.path.join(src, f)) > 1024)
        for i, f in enumerate(names):
            if not os.path.exists(os.path.join(dst, f)): grade(os.path.join(src, f), look, seed=i).save(os.path.join(dst, f))
        print('graded', len(names), 'frames ->', dst); sys.exit(0)
    for i, pth in enumerate(sys.argv[2:]):
        out = pth.replace('.png', f'_{look}.png')
        grade(pth, look, seed=i).save(out); print('graded', look, '->', out)
