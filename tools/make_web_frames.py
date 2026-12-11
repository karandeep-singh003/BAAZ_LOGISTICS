"""Turn the graded cinematic frames into the website's scroll image sequence.

    python3 tools/make_web_frames.py <graded_frames_dir> [--label final|placeholder]

Writes public/frames/<size>/NNNN.webp for each size not larger than the source (lg = 1920 wide for desktops,
sm = 960 wide for phones / small screens) and public/frames/manifest.json, which the site reads at start-up:
    { "count": N, "sizes": {"lg": [1920, 1080], "sm": [960, 540]}, "ext": "webp", "label": "..." }
Frame i (0-based) shows scroll progress i / (N - 1) of the story (same mapping as scripts/export-frames.ts).
"""
import json, os, shutil, sys
from PIL import Image

SIZES = {'lg': (1920, 76), 'sm': (960, 72)}          # width, WebP quality
src = sys.argv[1]
label = sys.argv[sys.argv.index('--label') + 1] if '--label' in sys.argv else 'final'
names = sorted(f for f in os.listdir(src) if f.endswith('.png') and os.path.getsize(os.path.join(src, f)) > 2048)
first = Image.open(os.path.join(src, names[0])); sw, sh = first.size
out_root = os.path.join('public', 'frames')
if os.path.isdir(out_root): shutil.rmtree(out_root)
sizes = {}
for key, (w, q) in SIZES.items():
    if w > sw and key != 'sm': continue                  # never upscale the big set
    w = min(w, sw); h = round(w * sh / sw)
    os.makedirs(os.path.join(out_root, key)); sizes[key] = [w, h]
    total = 0
    for i, n in enumerate(names):
        im = Image.open(os.path.join(src, n)).convert('RGB')
        if im.size != (w, h): im = im.resize((w, h), Image.LANCZOS)
        p = os.path.join(out_root, key, f'{i + 1:04d}.webp'); im.save(p, 'WEBP', quality=q, method=6)
        total += os.path.getsize(p)
    print(f'{key}: {len(names)} frames {w}x{h}, {total / 1e6:.1f} MB')
json.dump({'count': len(names), 'sizes': sizes, 'ext': 'webp', 'label': label}, open(os.path.join(out_root, 'manifest.json'), 'w'))
print('manifest:', len(names), 'frames', sizes, label)
