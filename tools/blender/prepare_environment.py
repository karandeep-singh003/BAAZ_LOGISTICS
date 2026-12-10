# Environment asset preparation (run once, or whenever the sun / camera changes):
#   blender -b --factory-startup --python tools/blender/prepare_environment.py -- [sky] [trees]
#
# sky   : rotates the Poly Haven HDRI so its sun sits at the sun azimuth from world.json, writes
#         public/assets/hdri/sky_rotated_1k.hdr (lighting) and a sharp sky backplate cropped to exactly
#         what the fixed camera can see: public/assets/sky/backplate.jpg + backplate.json
# trees : renders the CC0 tree / shrub models as pre-lit sprites (alpha WebP) under the same golden-hour
#         sun, at 3 sun angles relative to the view (the camera is fixed, so sprites look correct):
#         public/assets/trees/*.webp + trees.json

import bpy, json, math, os, sys
import numpy as np
from mathutils import Vector

ROOT = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..'))
W = json.load(open(os.path.join(ROOT, 'src', 'config', 'world.json'), encoding='utf-8'))
ARGS = sys.argv[sys.argv.index('--') + 1:] if '--' in sys.argv else ['sky', 'trees']
HDRI = 'evening_road_01_puresky'
rad, deg = math.radians, math.degrees

def sun_target_azimuth():
    """three.js azimuth (atan2(z, x)) of the direction TOWARDS the sun, from world.json."""
    sa = rad(W['sun']['azimuthFromRoadDeg'])
    return math.atan2(-math.sin(sa), -math.cos(sa))

def find_sun(img):
    w, h = img.size
    px = np.empty(w * h * 4, dtype=np.float32); img.pixels.foreach_get(px)
    px = px.reshape(h, w, 4)                      # row 0 = BOTTOM in Blender
    lum = px[..., 0] * 0.2126 + px[..., 1] * 0.7152 + px[..., 2] * 0.0722
    r, c = np.unravel_index(np.argmax(lum), lum.shape)
    return px, (c + 0.5) / w, (r + 0.5) / h          # u, v (v measured from bottom = three.js v)

def save_image(arr, w, h, path, fmt, quality=90):
    img = bpy.data.images.new(os.path.basename(path), w, h, alpha=True, float_buffer=(fmt == 'HDR'))
    img.pixels.foreach_set(arr.astype(np.float32).ravel())
    img.filepath_raw = path; img.file_format = fmt
    if fmt == 'JPEG':
        bpy.context.scene.render.image_settings.quality = quality
    img.save()
    bpy.data.images.remove(img)

# ================================================================== SKY
if 'sky' in ARGS:
    hdr = bpy.data.images.load(os.path.join(ROOT, 'public', 'assets', 'hdri', f'{HDRI}_1k.hdr'))
    hpx, us, vs = find_sun(hdr)
    sun_az = (us - 0.5) * 2 * math.pi          # three.js equirect: u = atan2(z, x) / 2pi + 0.5
    sun_el = (vs - 0.5) * math.pi
    target = sun_target_azimuth()
    shift_u = ((target - sun_az) / (2 * math.pi)) % 1.0
    print(f'[BAAZ] HDRI sun at az {deg(sun_az):.1f} el {deg(sun_el):.1f}; target az {deg(target):.1f}; shift {shift_u:.4f}')
    hw, hh = hdr.size
    rolled = np.roll(hpx, int(round(shift_u * hw)), axis=1)
    os.makedirs(os.path.join(ROOT, 'public', 'assets', 'hdri'), exist_ok=True)
    save_image(rolled, hw, hh, os.path.join(ROOT, 'public', 'assets', 'hdri', 'sky_rotated_1k.hdr'), 'HDR')

    # backplate: high-res tonemapped JPG, same rotation, cropped to the camera's view
    tm = bpy.data.images.load(os.path.join(ROOT, 'tools', '.cache', f'{HDRI}_tonemapped.jpg'))
    tw, th = tm.size
    tpx = np.empty(tw * th * 4, dtype=np.float32); tm.pixels.foreach_get(tpx); tpx = tpx.reshape(th, tw, 4)
    tpx = np.roll(tpx, int(round(shift_u * tw)), axis=1)
    cam = W['camera']
    beta = rad(cam['lookAngleFromRoadDeg'])
    fwd_az = math.atan2(-math.sin(beta), -math.cos(beta))
    half_h = math.atan(math.tan(rad(cam['verticalFovDeg'] / 2)) * cam['aspect'])
    az0, az1 = fwd_az - half_h - rad(14), fwd_az + half_h + rad(14)   # margin covers the sun glow + wide screens
    el0, el1 = rad(-4), rad(42)
    cols = [int(((a / (2 * math.pi) + 0.5) % 1.0) * tw) for a in np.linspace(az0, az1, int((az1 - az0) / (2 * math.pi) * tw))]
    r0, r1 = int((el0 / math.pi + 0.5) * th), int((el1 / math.pi + 0.5) * th)
    crop = tpx[r0:r1][:, cols]
    ch, cw = crop.shape[:2]
    os.makedirs(os.path.join(ROOT, 'public', 'assets', 'sky'), exist_ok=True)
    save_image(crop, cw, ch, os.path.join(ROOT, 'public', 'assets', 'sky', 'backplate.jpg'), 'JPEG', 88)
    sun_dir = [math.cos(target) * math.cos(sun_el), math.sin(sun_el), math.sin(target) * math.cos(sun_el)]
    json.dump({'az0': az0, 'az1': az1, 'el0': el0, 'el1': el1, 'width': cw, 'height': ch,
               'sunDirection': sun_dir, 'sunElevationDeg': deg(sun_el), 'source': HDRI},
              open(os.path.join(ROOT, 'public', 'assets', 'sky', 'backplate.json'), 'w'), indent=2)
    json.dump(json.load(open(os.path.join(ROOT, 'public', 'assets', 'sky', 'backplate.json'))), open(os.path.join(ROOT, 'src', 'config', 'sky.json'), 'w'), indent=2)
    print(f'[BAAZ] backplate {cw}x{ch}, sun dir {sun_dir}')

# ================================================================== TREES
if 'trees' in ARGS:
    sc = bpy.context.scene
    sc.render.engine = 'CYCLES'; sc.cycles.device = 'CPU'
    sc.cycles.samples = 64; sc.cycles.use_denoising = True
    sc.render.film_transparent = True
    sc.render.image_settings.file_format = 'WEBP'
    sc.render.image_settings.color_mode = 'RGBA'
    sc.render.image_settings.quality = 88
    try:
        sc.view_settings.view_transform = 'Standard'   # sprites get the final tone mapping in the website
    except Exception:
        pass
    meta = json.load(open(os.path.join(ROOT, 'public', 'assets', 'sky', 'backplate.json')))
    sun_el = rad(max(4.0, meta['sunElevationDeg']))
    ANGLES = [15, 45, 75]           # sun ahead-left of the view direction by this much (degrees)
    MODELS = [('jacaranda_tree', 1024, 1), ('island_tree_01', 1024, 1), ('island_tree_02', 1024, 1), ('tree_small_02', 1024, 1),
              ('searsia_lucida', 512, 3), ('searsia_burchellii', 512, 3)]
    out_dir = os.path.join(ROOT, 'public', 'assets', 'trees'); os.makedirs(out_dir, exist_ok=True)
    manifest = []

    def reset():
        for o in list(bpy.data.objects):
            bpy.data.objects.remove(o, do_unlink=True)

    for model, res, max_parts in MODELS:
        reset()
        bpy.ops.import_scene.gltf(filepath=os.path.join(ROOT, 'tools', '.cache', 'models', model, f'{model}.gltf'))
        meshes = [o for o in bpy.data.objects if o.type == 'MESH']
        # group meshes into separate plants by their root parent (shrub files contain several plants)
        roots = {}
        for o in meshes:
            r = o
            while r.parent: r = r.parent
            roots.setdefault(r.name, []).append(o)
        groups = list(roots.values())
        if len(groups) == 1 and max_parts > 1:
            groups = [[o] for o in meshes]          # several plants as separate objects
        groups.sort(key=lambda g: -sum(len(o.data.polygons) for o in g))
        groups = groups[:max_parts]
        for gi, grp in enumerate(groups):
            for o in meshes: o.hide_render = o not in grp
            pts = [o.matrix_world @ Vector(c) for o in grp for c in o.bound_box]
            mn = Vector((min(p.x for p in pts), min(p.y for p in pts), min(p.z for p in pts)))
            mx = Vector((max(p.x for p in pts), max(p.y for p in pts), max(p.z for p in pts)))
            size = mx - mn
            centre = (mn + mx) / 2
            span = max(size.x, size.y, size.z) * 1.04
            cam_d = bpy.data.cameras.new('c'); cam_d.type = 'ORTHO'; cam_d.ortho_scale = span; cam_d.clip_end = 1000
            co = bpy.data.objects.new('c', cam_d); sc.collection.objects.link(co); sc.camera = co
            base_margin = span * 0.02
            co.location = (centre.x, centre.y - 200, mn.z - base_margin + span / 2)
            co.rotation_euler = (rad(90), 0, 0)    # looking +Y
            sc.render.resolution_x = sc.render.resolution_y = res
            for a in ANGLES:
                for o in list(bpy.data.objects):
                    if o.type == 'LIGHT': bpy.data.objects.remove(o, do_unlink=True)
                to_sun = Vector((-math.sin(rad(a)) * math.cos(sun_el), math.cos(rad(a)) * math.cos(sun_el), math.sin(sun_el)))
                sun = bpy.data.lights.new('sun', 'SUN'); sun.energy = 4.2; sun.color = (1.0, 0.68, 0.42); sun.angle = rad(1)
                so = bpy.data.objects.new('sun', sun); sc.collection.objects.link(so)
                so.rotation_euler = (-to_sun).to_track_quat('-Z', 'Y').to_euler()
                wo = bpy.data.worlds.new('w'); sc.world = wo; wo.use_nodes = True
                nt = wo.node_tree; nt.nodes.clear()
                sky = nt.nodes.new('ShaderNodeTexSky'); sky.sky_type = 'MULTIPLE_SCATTERING'
                sky.sun_elevation = sun_el; sky.sun_rotation = math.atan2(to_sun.x, to_sun.y); sky.sun_disc = False
                bg = nt.nodes.new('ShaderNodeBackground'); bg.inputs['Strength'].default_value = 0.35
                out = nt.nodes.new('ShaderNodeOutputWorld')
                nt.links.new(sky.outputs['Color'], bg.inputs['Color']); nt.links.new(bg.outputs['Background'], out.inputs['Surface'])
                name = f'{model}_{gi}_a{a}.webp'
                sc.render.filepath = os.path.join(out_dir, name)
                bpy.ops.render.render(write_still=True)
                print(f'[BAAZ] sprite {name}', flush=True)
            manifest.append({'id': f'{model}_{gi}', 'kind': 'shrub' if model.startswith('searsia') else 'tree',
                             'files': {str(a): f'{model}_{gi}_a{a}.webp' for a in ANGLES},
                             'span': span, 'height': size.z, 'width': max(size.x, size.y), 'baseMargin': base_margin})
            bpy.data.objects.remove(co, do_unlink=True)
    json.dump({'angles': ANGLES, 'sprites': manifest}, open(os.path.join(out_dir, 'trees.json'), 'w'), indent=2)
    print('[BAAZ] trees done')
