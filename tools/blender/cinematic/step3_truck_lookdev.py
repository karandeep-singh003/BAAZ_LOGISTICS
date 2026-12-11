# Step 3 look-dev: the BAAZ truck alone on wet concrete under the SAME golden-hour sky as the cinematic,
# for close-up checks of the model and materials (fast: no forest, no compound).
#
#   /Applications/Blender.app/Contents/MacOS/Blender -b --factory-startup --python tools/blender/cinematic/step3_truck_lookdev.py -- preview front
#   angles: front (3/4 front), side (branding), rear (3/4 rear), wheel (close-up), all
#   BAAZ_GUI=1 (no -b) renders live in the Blender app. Output: cinematic/step3/step3_truck_<angle>_<mode>_<HHMM>.png
import bpy, bmesh, math, os, sys, time
from mathutils import Vector, Matrix

T0 = time.time()
HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, '..', '..', '..'))
CACHE = os.path.join(ROOT, 'tools', '.cache', 'cinematic')
OUTDIR = os.path.join(ROOT, 'cinematic', 'step3'); os.makedirs(OUTDIR, exist_ok=True)
ARGV = sys.argv[sys.argv.index('--') + 1:] if '--' in sys.argv else []
MODE = ARGV[0] if ARGV else 'preview'
ANGLE = ARGV[1] if len(ARGV) > 1 else 'front'
rad = math.radians
def B(x, y, z): return Vector((x, -z, y))
def log(*a): print(f'[STEP3 {time.time() - T0:6.1f}s]', *a, flush=True)

sc = bpy.context.scene
for o in list(bpy.data.objects): bpy.data.objects.remove(o, do_unlink=True)
for c in list(bpy.data.collections): bpy.data.collections.remove(c)
C = bpy.data.collections.new('Truck'); sc.collection.children.link(C)

# ---- sky: same HDRI and warm low sun as step 1 (sun from the front-left of the truck)
wo = bpy.data.worlds.new('World'); sc.world = wo; wo.use_nodes = True
nt = wo.node_tree; nt.nodes.clear()
tc = nt.nodes.new('ShaderNodeTexCoord'); mp = nt.nodes.new('ShaderNodeMapping'); env = nt.nodes.new('ShaderNodeTexEnvironment')
env.image = bpy.data.images.load(os.path.join(CACHE, 'kloppenheim_06_puresky_8k.hdr'))
SUN_AZ = rad(float(os.environ.get('BAAZ_SUN_AZ', '35')))       # Blender azimuth of the sun (0 = +X = truck front)
SUN_EL = rad(float(os.environ.get('BAAZ_SUN_EL', '9')))
def apply_sun(az, el):
    mp.inputs['Rotation'].default_value = (0, 0, az - rad(-38.8))
    dd = Vector((math.cos(el) * math.cos(az), math.cos(el) * math.sin(az), math.sin(el)))
    if 'Sun' in bpy.data.objects: bpy.data.objects['Sun'].rotation_euler = (-dd).to_track_quat('-Z', 'Y').to_euler()
bg = nt.nodes.new('ShaderNodeBackground'); bg.inputs['Strength'].default_value = 0.75
out = nt.nodes.new('ShaderNodeOutputWorld')
nt.links.new(tc.outputs['Generated'], mp.inputs['Vector']); nt.links.new(mp.outputs['Vector'], env.inputs['Vector'])
nt.links.new(env.outputs['Color'], bg.inputs['Color']); nt.links.new(bg.outputs['Background'], out.inputs['Surface'])
sun = bpy.data.lights.new('Sun', 'SUN'); sun.energy = 6.0; sun.color = (1.0, 0.72, 0.46); sun.angle = rad(0.55)
so = bpy.data.objects.new('Sun', sun); C.objects.link(so)
apply_sun(SUN_AZ, SUN_EL)
LIGHT_MODE = os.environ.get('BAAZ_LIGHT', 'scene')   # scene: sun 24 deg left of each camera's view, 7 deg up (like the cinematic)
def light_for(cam_obj):
    if LIGHT_MODE != 'scene': return
    fwd = cam_obj.rotation_euler.to_quaternion() @ Vector((0, 0, -1))
    apply_sun(math.atan2(fwd.y, fwd.x) + rad(24), rad(7))

# ---- ground: wet brushed concrete with puddles
def tex(set_id, kind):
    for ext in ('jpg', 'png'):
        p = os.path.join(CACHE, 'textures', set_id, f'{kind}.{ext}')
        if os.path.exists(p): return p
    return None
gm = bpy.data.materials.new('WetConcrete'); gm.use_nodes = True
N = gm.node_tree.nodes; L = gm.node_tree.links; p = N['Principled BSDF']
tcg = N.new('ShaderNodeTexCoord'); mg = N.new('ShaderNodeMapping'); mg.inputs['Scale'].default_value = (1 / 3, 1 / 3, 1 / 3)
L.new(tcg.outputs['Object'], mg.inputs['Vector'])
dif = N.new('ShaderNodeTexImage'); dif.image = bpy.data.images.load(tex('brushed_concrete_03', 'diff')); L.new(mg.outputs['Vector'], dif.inputs['Vector'])
tint = N.new('ShaderNodeMix'); tint.data_type = 'RGBA'; tint.blend_type = 'MULTIPLY'; tint.inputs['Factor'].default_value = 1
tint.inputs['B'].default_value = (0.75, 0.85, 1.05, 1); L.new(dif.outputs['Color'], tint.inputs['A'])
pz = N.new('ShaderNodeTexNoise'); pz.inputs['Scale'].default_value = 0.12; pz.inputs['Detail'].default_value = 6; L.new(tcg.outputs['Object'], pz.inputs['Vector'])
pr = N.new('ShaderNodeMapRange'); pr.inputs['From Min'].default_value = 0.55; pr.inputs['From Max'].default_value = 0.6; L.new(pz.outputs['Fac'], pr.inputs['Value'])
rr = N.new('ShaderNodeMapRange'); rr.inputs['To Min'].default_value = 0.42; rr.inputs['To Max'].default_value = 0.02; L.new(pr.outputs['Result'], rr.inputs['Value'])
L.new(rr.outputs['Result'], p.inputs['Roughness'])
dk = N.new('ShaderNodeMix'); dk.data_type = 'RGBA'; dk.blend_type = 'MULTIPLY'; dk.inputs['B'].default_value = (0.55, 0.55, 0.55, 1)
L.new(pr.outputs['Result'], dk.inputs['Factor']); L.new(tint.outputs['Result'], dk.inputs['A']); L.new(dk.outputs['Result'], p.inputs['Base Color'])
bm = bmesh.new(); bmesh.ops.create_grid(bm, x_segments=1, y_segments=1, size=120); me = bpy.data.meshes.new('Ground'); bm.to_mesh(me); bm.free()
me.materials.append(gm); g = bpy.data.objects.new('Ground', me); C.objects.link(g)

# ---- the truck (straight, parked; front wheels a touch steered for life)
exec(open(os.path.join(HERE, 'truck_model.py'), encoding='utf-8').read())
parts = build_truck('Hero', C)
parts['tractor'].location = (0, 0, 0)
parts['trailer'].location = (-(T_TL - T_KP), 0, 0)          # kingpin over the fifth wheel
parts['wheels']['FL'].rotation_euler = (0, 0, rad(8)); parts['wheels']['FR'].rotation_euler = (0, 0, rad(8))
log('truck built:', len([o for o in C.objects if o.type == 'MESH']), 'mesh objects')

# ---- cameras
SHOTS = {   # name: (location, look-at, lens mm)
    'front': ((13.5, -9.5, 1.6), (1.5, 0, 1.9), 35),
    'side':  ((-4.0, -19.0, 1.7), (-4.3, 0, 2.0), 35),
    'rear':  ((-20.0, -8.0, 1.8), (-9.0, 0, 1.9), 35),
    'wheel': ((5.6, -3.2, 0.7), (3.9, -1.1, 0.75), 50),
    'tyre':  ((1.9, -2.6, 0.62), (0.0, -1.15, 0.53), 50),
    'cab':   ((10.0, -5.2, 1.7), (4.6, 0, 1.75), 40),
}
def camera(name):
    loc, at, lens = SHOTS[name]
    cd = bpy.data.cameras.new(name); cd.lens = lens; cd.sensor_width = 36; cd.clip_start = 0.05; cd.clip_end = 3000
    co = bpy.data.objects.new(name, cd); C.objects.link(co); co.location = loc
    co.rotation_euler = (Vector(at) - Vector(loc)).to_track_quat('-Z', 'Y').to_euler()
    return co

# ---- render settings
sc.render.engine = 'CYCLES'
cp = bpy.context.preferences.addons['cycles'].preferences
try:
    cp.compute_device_type = 'METAL'; cp.get_devices()
    for dv in cp.devices: dv.use = (dv.type == 'METAL')
    sc.cycles.device = 'GPU'
except TypeError:
    sc.cycles.device = 'CPU'
sc.cycles.use_denoising = True; sc.cycles.denoiser = 'OPENIMAGEDENOISE'; sc.cycles.use_adaptive_sampling = True
sc.cycles.max_bounces = 10; sc.cycles.glossy_bounces = 5; sc.cycles.transmission_bounces = 8
sc.cycles.caustics_reflective = False; sc.cycles.caustics_refractive = False
sc.view_settings.view_transform = 'AgX'; sc.view_settings.look = 'AgX - Base Contrast'
sc.view_settings.exposure = float(os.environ.get('BAAZ_EXPOSURE', '1.0'))
if MODE == 'final': sc.render.resolution_x, sc.render.resolution_y = 1920, 1080; sc.cycles.samples = 192
else: sc.render.resolution_x, sc.render.resolution_y = 960, 540; sc.cycles.samples = int(os.environ.get('BAAZ_SAMPLES', '48'))
sc.render.image_settings.file_format = 'PNG'
stamp = time.strftime('%H%M')
angles = list(SHOTS) if ANGLE == 'all' else ANGLE.split(',')
cams = {a: camera(a) for a in angles}

if os.environ.get('BAAZ_GUI'):
    sc.render.use_lock_interface = True
    queue = list(angles)
    def next_shot():
        if bpy.app.is_job_running('RENDER'): return 1.0
        if not queue: return None
        a = queue.pop(0); sc.camera = cams[a]; light_for(cams[a])
        sc.render.filepath = os.path.join(OUTDIR, f'step3_truck_{a}_{MODE}_{stamp}.png')
        log('rendering (live in the Render window)', sc.render.filepath)
        bpy.ops.render.render('INVOKE_DEFAULT', write_still=True)
        return 2.0
    bpy.app.timers.register(next_shot, first_interval=3.0)
else:
    for a in angles:
        sc.camera = cams[a]; light_for(cams[a]); sc.render.filepath = os.path.join(OUTDIR, f'step3_truck_{a}_{MODE}_{stamp}.png')
        log('rendering', sc.render.filepath); bpy.ops.render.render(write_still=True); log('saved', sc.render.filepath)
