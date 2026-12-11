# CINEMATIC STEP 4 - the animation: the hero truck drives the validated route, frame by frame, in the approved shot.
# Builds the Step 2b scene with the real fleet (step2_detail.py as a library, no hero), adds the hero truck and
# keyframes it from cinematic/data/frames.json (scripts/export-frames.ts <- src/sim/timeline.ts):
#   tractor + trailer pose, steering, wheel spin from the rolled distance, boom barrier, lamps
#   (headlights + tail lamps on, brake / reverse / left indicator from the timeline; the indicator blinks).
# Real motion blur: for every frame the truck is keyed at frame -/+ 0.25 with its pose 1/100 s before/after, and the
# shutter (0.5 frame, centred) spans exactly those keys -> blur = a real 1/50 s exposure at the truck's real speed.
#
#   BAAZ_GUI=1 blender --factory-startup --python tools/blender/cinematic/step4_animation.py -- <test|final> [first-last]
#     test : 640x360, 16 spp + denoise, no motion blur  -> cinematic/step4/test/####.png
#     final: 1920x1080, BAAZ_SAMPLES (default 128) + denoise, motion blur -> cinematic/step4/final/####.png
# Frames already on disk are skipped (placeholders + no overwrite), so a stopped render just continues.

import os, sys, json, math

_ARGV = sys.argv[sys.argv.index('--') + 1:] if '--' in sys.argv else []
STEP4_MODE = _ARGV[0] if _ARGV else 'test'
os.environ['BAAZ_TRUCKS'] = 'real'; os.environ['BAAZ_HERO'] = 'none'; os.environ['BAAZ_STEP2_LIB'] = '1'
if STEP4_MODE == 'final': os.environ.setdefault('BAAZ_SAMPLES', '128')
sys.argv = sys.argv[:sys.argv.index('--') + 1] + ['final' if STEP4_MODE == 'final' else 'preview'] if '--' in sys.argv else sys.argv
_STEP2 = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'step2_detail.py')
exec(compile(open(_STEP2, encoding='utf-8').read(), _STEP2, 'exec'))   # environment + compound + parked fleet

def log4(*a): print(f'[STEP4 {time.time() - T0:6.1f}s]', *a, flush=True)
FR = json.load(open(os.path.join(ROOT, 'cinematic', 'data', 'frames.json'), encoding='utf-8'))
FRAMES = FR['frames']
BLUR = STEP4_MODE == 'final' and not os.environ.get('BAAZ_NO_BLUR')

# ------------------------------------------------------------------ hero truck with its own lamp materials
hero = build_truck('Hero', C_TRK)
LAMP_KEYS = ('head', 'tail', 'brake', 'reverse', 'indL', 'indR')
hero_lamps = {k: TRUCK_MATS[k].copy() for k in LAMP_KEYS}
for m_ in hero_lamps.values(): m_.name = 'Hero_' + m_.name.split('.')[0]
src_to_hero = {TRUCK_MATS[k]: hero_lamps[k] for k in LAMP_KEYS}
def _desc(o):
    yield o
    for c in o.children: yield from _desc(c)
for root in (hero['tractor'], hero['trailer']):
    for o in _desc(root):
        if o.type == 'MESH' and o.data.materials and o.data.materials[0] in src_to_hero:
            o.data = o.data.copy(); o.data.materials[0] = src_to_hero[o.data.materials[0]]
# wheel meshes are shared with the fleet but carry no lamps; hero lamps only live on tractor/trailer bodies
# (copies already carry the haze nodes of their source materials)
for m_ in hero_lamps.values(): m_.cycles.emission_sampling = 'AUTO'   # these really light up
def lamp(k): return hero_lamps[k].node_tree.nodes['Principled BSDF'].inputs['Emission Strength']

# headlight beams: two warm spots in the cab-corner lamps (they light the wet road a little at golden hour)
for s in (1, -1):
    ld = bpy.data.lights.new(f'Hero_Beam{"L" if s > 0 else "R"}', 'SPOT')
    ld.energy = 250.0; ld.color = (1.0, 0.93, 0.82); ld.spot_size = math.radians(55); ld.spot_blend = 0.6
    ld.shadow_soft_size = 0.08
    lo = bpy.data.objects.new(ld.name, ld); C_TRK.objects.link(lo); lo.parent = hero['tractor']
    lo.location = (X_BUMPER + 0.05, s * 0.95, 1.2); lo.rotation_euler = (0, math.radians(-90 + 7), 0)   # -Z -> +X, 7 deg down
    hero.setdefault('beams', []).append(lo)

# ------------------------------------------------------------------ boom arm pivot
_arm = bpy.data.objects['BoomArm']
_piv = bpy.data.objects.new('BoomPivot', None); _arm.users_collection[0].objects.link(_piv)
_piv.location = B(pivot_x, 1.04, pivot_z)
_arm.parent = _piv; _arm.matrix_parent_inverse = _piv.matrix_world.inverted()

# ------------------------------------------------------------------ keyframes
def unwrap(prev, a):
    if prev is None: return a
    return prev + math.atan2(math.sin(a - prev), math.cos(a - prev))
_last = {'h': None, 't': None}
def key_pose(p, roll, f):
    h = unwrap(_last['h'], p['heading']); t = unwrap(_last['t'], p['tHeading']); _last['h'], _last['t'] = h, t
    tr, tl = hero['tractor'], hero['trailer']
    tr.location = B(p['x'], 0.0, p['z']); tr.rotation_euler = (0, 0, -h)
    tl.location = B(p['tx'], 0.0, p['tz']); tl.rotation_euler = (0, 0, -t)
    for o in (tr, tl):
        o.keyframe_insert('location', frame=f); o.keyframe_insert('rotation_euler', frame=f)
    spin = roll / T_WR
    for k, w in hero['wheels'].items():
        w.rotation_euler = (0, spin, -p['steer'] if k in ('FL', 'FR') else 0.0)
        w.keyframe_insert('rotation_euler', frame=f)

BLINK = 10                       # indicator: 5 frames on, 5 off
for fr in FRAMES:
    f = fr['frame']
    if BLUR:
        key_pose(fr['poseA'], fr['rollA'], f - 0.25); key_pose(fr['poseB'], fr['rollB'], f + 0.25)
    else:
        key_pose(fr['pose'], fr['roll'], f)
    _piv.rotation_euler = (0, math.radians(84) * fr['barrier'], 0); _piv.keyframe_insert('rotation_euler', frame=f)
    blink = fr['indicatorLeft'] and (f % BLINK) < BLINK // 2
    vals = {'head': 9.0, 'tail': 2.5, 'brake': 30.0 if fr['brake'] else 0.0, 'reverse': 20.0 if fr['reverse'] else 0.0,
            'indL': 40.0 if blink else 0.0, 'indR': 0.0}
    if os.environ.get('BAAZ_NO_LAMPKEYS'): continue
    for k, v in vals.items():
        lamp(k).default_value = v; lamp(k).keyframe_insert('default_value', frame=f)

def _fcurves(idb):
    ad = idb.animation_data
    if not ad or not ad.action: return []
    try: return list(ad.action.fcurves)
    except AttributeError:   # Blender 5 layered actions
        out = []
        for layer in ad.action.layers:
            for strip in layer.strips:
                for cb in strip.channelbags: out += list(cb.fcurves)
        return out
for idb in [hero['tractor'], hero['trailer'], _piv, *hero['wheels'].values()] + [m_.node_tree for m_ in hero_lamps.values()]:
    for fc in _fcurves(idb):
        for kp in fc.keyframe_points:
            kp.interpolation = 'LINEAR' if (BLUR and idb not in [m_.node_tree for m_ in hero_lamps.values()]) else 'CONSTANT'
if os.environ.get('BAAZ_DEBUG_EMIT'):
    exec(open(os.environ['BAAZ_DEBUG_EMIT']).read()) if os.path.isfile(os.environ['BAAZ_DEBUG_EMIT']) else None
    from collections import Counter
    print('EMIT', Counter(getattr(m_.cycles, 'emission_sampling', '?') for m_ in bpy.data.materials))
    for m_ in bpy.data.materials:
        if getattr(m_.cycles, 'emission_sampling', '') != 'NONE': print('EMIT', m_.name, m_.cycles.emission_sampling, m_.users)
    sys.exit(0)
log4('hero keyed:', len(FRAMES), 'frames, motion blur' if BLUR else 'no motion blur')

# ------------------------------------------------------------------ render settings
sc.frame_start, sc.frame_end = 1, len(FRAMES)
if len(_ARGV) > 1 and '-' in _ARGV[1]:
    a_, b_ = _ARGV[1].split('-'); sc.frame_start, sc.frame_end = int(a_), int(b_)
sc.frame_set(sc.frame_start)
if STEP4_MODE == 'final':
    sc.render.resolution_x, sc.render.resolution_y = 1920, 1080
else:
    sc.render.resolution_x, sc.render.resolution_y = 640, 360
    sc.cycles.samples = int(os.environ.get('BAAZ_TEST_SAMPLES', '16'))
sc.cycles.use_denoising = True
sc.render.use_motion_blur = BLUR
if BLUR:
    sc.render.motion_blur_shutter = 0.5
    try: sc.cycles.motion_blur_position = 'CENTER'
    except Exception: pass
sc.render.use_overwrite = False; sc.render.use_placeholder = True
OUT4 = os.environ.get('BAAZ_OUT4') or os.path.join(ROOT, 'cinematic', 'step4', STEP4_MODE); os.makedirs(OUT4, exist_ok=True)
sc.render.filepath = os.path.join(OUT4, '')
sc.render.image_settings.file_format = 'PNG'
log4('frames', sc.frame_start, '-', sc.frame_end, '->', OUT4, f'{sc.render.resolution_x}x{sc.render.resolution_y}', sc.cycles.samples, 'spp')

if os.environ.get('BAAZ_GUI'):
    sc.render.use_lock_interface = True
    for lc in bpy.context.view_layer.layer_collection.children:
        if lc.name == 'Instances': lc.hide_viewport = True
    for o in sc.objects:
        for md in o.modifiers:
            if md.type == 'NODES': md.show_viewport = False
    def _go():
        for win in bpy.context.window_manager.windows:
            for area in win.screen.areas:
                if area.type == 'VIEW_3D':
                    area.spaces[0].region_3d.view_perspective = 'CAMERA'; area.spaces[0].shading.type = 'SOLID'
        log4('rendering animation (live in the Render window)')
        bpy.ops.render.render('INVOKE_DEFAULT', animation=True)
        return None
    bpy.app.timers.register(_go, first_interval=3.0)
else:
    bpy.ops.render.render(animation=True)
    log4('done')
