"""Where is the hero truck in each web frame? -> manifest.json "focusX" (0..1 of the frame width).

    python3 tools/frame_focus.py <ungraded_frames_dir>      (the 360-frame Blender output, e.g. cinematic/step4/final)

Phones show a tall crop of the wide frame; the site centres that crop on focusX so the truck never leaves it.
While the camera is still (until it starts following, frame 138 of 360) the truck is found by differencing each
frame against frame 1 (empty road). Once the camera follows the truck it keeps it near the centre, so focus eases
to 0.5. The result is smoothed so the phone crop glides instead of jumping.
"""
import json, os, sys
from PIL import Image, ImageChops

src = sys.argv[1]
FOLLOW0, FOLLOW1, TOTAL = 138, 178, 360            # must match step4_animation.py (BAAZ_FOLLOW) and frames.json
DEFAULT = 0.42                                       # empty road: keep the tree + the long road
man_p = os.path.join('public', 'frames', 'manifest.json'); man = json.load(open(man_p))
N = man['count']
avail = sorted(int(f[:4]) for f in os.listdir(src) if f.endswith('.png') and f[:4].isdigit() and os.path.getsize(os.path.join(src, f)) > 2048)
def small(n): return Image.open(os.path.join(src, f'{n:04d}.png')).convert('L').resize((192, 108), Image.BILINEAR)
base = small(avail[0])
raw = []
for i in range(N):
    f = round(i / (N - 1) * (TOTAL - 1)) + 1                     # story frame shown by web frame i
    f = min(avail, key=lambda a: abs(a - f))
    if f >= FOLLOW0:
        raw.append(None); continue
    d = ImageChops.difference(small(f), base).point(lambda v: 255 if v > 28 else 0)
    px = d.load(); xs = [x for y in range(30, 100) for x in range(192) if px[x, y]]
    raw.append(sum(xs) / len(xs) / 192 if len(xs) > 12 else None)
# fill: before the truck shows up -> default; camera following -> blend to centre
out, last = [], DEFAULT
for i, v in enumerate(raw):
    f = i / (N - 1) * (TOTAL - 1) + 1
    t = min(1.0, max(0.0, (f - FOLLOW0) / (FOLLOW1 - FOLLOW0))); t = t * t * (3 - 2 * t)
    if f < FOLLOW0: last = v if v is not None else last
    out.append(last * (1 - t) + 0.5 * t)
# smooth (gaussian, sigma ~ 2% of the story)
sig = max(1.0, N * 0.02); R = int(3 * sig)
import math
sm = []
for i in range(N):
    ws = [(math.exp(-0.5 * (k / sig) ** 2), out[min(N - 1, max(0, i + k))]) for k in range(-R, R + 1)]
    sm.append(round(sum(w * x for w, x in ws) / sum(w for w, _ in ws), 3))
man['focusX'] = sm
json.dump(man, open(man_p, 'w'))
print('focusX', N, 'frames; samples:', [sm[int(N * q)] for q in (0, 0.2, 0.3, 0.38, 0.45, 0.6, 0.99)])
