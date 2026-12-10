# Re-encodes the website textures as WebP at sizes matched to how close each surface gets to the
# fixed camera (big savings in download size, no visible loss).
#   blender -b --factory-startup --python tools/blender/optimize_textures.py
import bpy, os, glob

ROOT = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..'))
TEX = os.path.join(ROOT, 'public', 'assets', 'textures')
# max size per texture set (the road is close to the viewer; most other surfaces are 25 m+ away)
SIZE = {'clean_asphalt': 2048}
DEFAULT = 1024
QUALITY = {'diff': 82, 'nor': 88, 'rough': 80}

scene = bpy.context.scene
DONE = os.path.join(TEX, '.optimized')
for path in sorted(glob.glob(os.path.join(TEX, '*', '*.jpg'))):
    if os.path.exists(DONE) and path.endswith('rough.jpg'):
        continue
    set_id = os.path.basename(os.path.dirname(path))
    kind = os.path.splitext(os.path.basename(path))[0]
    img = bpy.data.images.load(path)
    if kind != 'diff':
        img.colorspace_settings.name = 'Non-Color'   # set before touching pixels (it reloads the image)
    target = SIZE.get(set_id, DEFAULT)
    w, h = img.size
    if max(w, h) > target:
        img.scale(target, int(h * target / w))
    # Image.save writes the raw pixels (no view transform), so normal / roughness data stays exact.
    # Greyscale roughness maps stay JPEG (Blender cannot write single-channel WebP).
    before = os.path.getsize(path)
    if kind == 'rough':
        out = path[:-4] + '.tmp.jpg'
        img.file_format = 'JPEG'
    else:
        out = path[:-4] + '.webp'
        img.file_format = 'WEBP'
    img.filepath_raw = out
    img.save(quality=QUALITY.get(kind, 82))
    after = os.path.getsize(out)
    os.remove(path)
    if kind == 'rough':
        os.replace(out, path)
    print(f'[BAAZ] {set_id}/{kind}: {before / 1e6:.2f} MB -> {after / 1e6:.2f} MB')
    bpy.data.images.remove(img)

open(DONE, 'w').write('rough maps already recompressed')
