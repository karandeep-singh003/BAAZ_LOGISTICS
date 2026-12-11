# CINEMATIC STEP 1 - the opening shot environment only (wet highway, roadside verges, forest, sky).
# Photoreal path-traced render in Blender Cycles from the SAME fixed camera as world.json.
# No warehouse / trucks yet - those are later steps, added only after this frame is approved.
#
#   blender -b --factory-startup --python tools/blender/cinematic/step1_environment.py -- preview
#   blender -b --factory-startup --python tools/blender/cinematic/step1_environment.py -- final
#
# Coordinates: world.json is three.js style (Y up). Blender is Z up.  config (x, y, z) -> Blender (x, -z, y)

import bpy, bmesh, json, math, os, random, sys, time
from mathutils import Vector

T0 = time.time()
HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, '..', '..', '..'))
CACHE = os.path.join(ROOT, 'tools', '.cache', 'cinematic')
OUTDIR = os.path.join(ROOT, 'cinematic', 'step1')
os.makedirs(OUTDIR, exist_ok=True)
ARGV = sys.argv[sys.argv.index('--') + 1:] if '--' in sys.argv else []
MODE = ARGV[0] if ARGV else 'preview'
VARIANT = ARGV[1] if len(ARGV) > 1 else 'A'
# lighting variants: sun bearing relative to the camera's view direction (negative = left) and elevation
LIGHT = {'A': (-24.0, 7.0), 'B': (-100.0, 16.0)}[VARIANT]
HDRI = ARGV[2] if len(ARGV) > 2 else 'kloppenheim_06_puresky'
W = json.load(open(os.path.join(ROOT, 'src', 'config', 'world.json'), encoding='utf-8'))
SKY = json.load(open(os.path.join(ROOT, 'src', 'config', 'sky.json'), encoding='utf-8'))
rad = math.radians
def B(x, y, z): return Vector((x, -z, y))
def log(*a): print(f'[STEP1 {time.time() - T0:6.1f}s]', *a, flush=True)

# ------------------------------------------------------------------ clean
sc = bpy.context.scene
for o in list(bpy.data.objects): bpy.data.objects.remove(o, do_unlink=True)
for c in list(bpy.data.collections): bpy.data.collections.remove(c)
def coll(name, link=True):
    c = bpy.data.collections.new(name)
    if link: sc.collection.children.link(c)
    return c
C_ENV = coll('Environment')
C_INST = coll('Instances')
C_SRC = coll('_sources', link=False)

# ------------------------------------------------------------------ material helpers
def tex_path(set_id, kind):
    for ext in ('jpg', 'png'):
        p = os.path.join(CACHE, 'textures', set_id, f'{kind}.{ext}')
        if os.path.exists(p): return p
    return None

def pbr(name, set_id, scale_m, tint=(1, 1, 1), rough_mul=1.0, normal_strength=1.0, bump_disp=0.0):
    """Poly Haven PBR set, mapped in world metres (texture covers scale_m metres)."""
    m = bpy.data.materials.new(name); m.use_nodes = True
    nt = m.node_tree; N = nt.nodes; L = nt.links
    p = N['Principled BSDF']
    tc = N.new('ShaderNodeTexCoord'); mp = N.new('ShaderNodeMapping')
    mp.inputs['Scale'].default_value = (1 / scale_m, 1 / scale_m, 1 / scale_m)
    L.new(tc.outputs['Object'], mp.inputs['Vector'])
    def img(kind, noncolor):
        path = tex_path(set_id, kind)
        if not path: return None
        t = N.new('ShaderNodeTexImage'); t.image = bpy.data.images.load(path, check_existing=True)
        if noncolor: t.image.colorspace_settings.name = 'Non-Color'
        L.new(mp.outputs['Vector'], t.inputs['Vector'])
        return t
    d = img('diff', False)
    if d:
        mix = N.new('ShaderNodeMix'); mix.data_type = 'RGBA'; mix.blend_type = 'MULTIPLY'
        mix.inputs['Factor'].default_value = 1.0; mix.inputs['B'].default_value = (*tint, 1)
        L.new(d.outputs['Color'], mix.inputs['A']); L.new(mix.outputs['Result'], p.inputs['Base Color'])
    r = img('rough', True)
    if r:
        mm = N.new('ShaderNodeMath'); mm.operation = 'MULTIPLY'; mm.inputs[1].default_value = rough_mul
        L.new(r.outputs['Color'], mm.inputs[0]); L.new(mm.outputs[0], p.inputs['Roughness'])
    n = img('nor', True)
    if n:
        nm = N.new('ShaderNodeNormalMap'); nm.inputs['Strength'].default_value = normal_strength
        L.new(n.outputs['Color'], nm.inputs['Color']); L.new(nm.outputs['Normal'], p.inputs['Normal'])
    return m

def plane(name, x0, x1, z0, z1, y, material, cuts=0):
    """Rectangle in config coords (x0..x1 along road, z0..z1 across), at height y."""
    bm = bmesh.new()
    a, b2, c, d = B(x0, y, z0), B(x1, y, z0), B(x1, y, z1), B(x0, y, z1)
    vs = [bm.verts.new(v) for v in (a, b2, c, d)]
    f = bm.faces.new(vs)
    if f.normal.z < 0: f.normal_flip()
    if cuts: bmesh.ops.subdivide_edges(bm, edges=bm.edges[:], cuts=cuts, use_grid_fill=True)
    me = bpy.data.meshes.new(name); bm.to_mesh(me); bm.free()
    me.materials.append(material)
    o = bpy.data.objects.new(name, me); C_ENV.objects.link(o)
    return o

# ------------------------------------------------------------------ SKY: 8k HDRI rotated so its sun matches world.json
# three.js azimuth of the HDRI sun was measured at 38.8 deg; target is from sky.json. Blender azimuth = -three azimuth.
_cam = W['camera']; _b = rad(_cam['lookAngleFromRoadDeg'])
_F = (-math.cos(_b), -math.sin(_b))          # camera forward in config (x, z)
_L = (_F[1], -_F[0])                          # camera left in config (x, z)
_th, _el = rad(-LIGHT[0]), rad(LIGHT[1])       # bearing to the left, sun elevation
_hx = math.cos(_th) * _F[0] + math.sin(_th) * _L[0]
_hz = math.cos(_th) * _F[1] + math.sin(_th) * _L[1]
sun3 = Vector((_hx * math.cos(_el), math.sin(_el), _hz * math.cos(_el)))   # config coords, towards the sun
target_az3 = math.atan2(sun3.z, sun3.x)
import numpy as np
def hdri_sun(name):
    """Find the sun in the 1k version of the HDRI: returns (three.js azimuth, elevation) in radians."""
    im = bpy.data.images.load(os.path.join(CACHE, f'{name}_1k.hdr'))
    w, h = im.size; px = np.empty(w * h * 4, np.float32); im.pixels.foreach_get(px); px = px.reshape(h, w, 4)
    lum = px[..., 0] * 0.2126 + px[..., 1] * 0.7152 + px[..., 2] * 0.0722
    r, c = np.unravel_index(np.argmax(lum), lum.shape)
    bpy.data.images.remove(im)
    return ((c + 0.5) / w - 0.5) * 2 * math.pi, ((r + 0.5) / h - 0.5) * math.pi
HDRI_SUN_AZ3, HDRI_SUN_EL = hdri_sun(HDRI)
if VARIANT == 'A':     # sun visible in frame: use the sky's real sun height so glow, glint and shadows agree
    _el = HDRI_SUN_EL
    sun3 = Vector((_hx * math.cos(_el), math.sin(_el), _hz * math.cos(_el)))
    target_az3 = math.atan2(sun3.z, sun3.x)
log('HDRI', HDRI, 'sun az', round(math.degrees(HDRI_SUN_AZ3), 1), 'el', round(math.degrees(HDRI_SUN_EL), 1))
wo = bpy.data.worlds.new('World'); sc.world = wo; wo.use_nodes = True
nt = wo.node_tree; nt.nodes.clear()
tc = nt.nodes.new('ShaderNodeTexCoord'); mp = nt.nodes.new('ShaderNodeMapping')
env = nt.nodes.new('ShaderNodeTexEnvironment')
env.image = bpy.data.images.load(os.path.join(CACHE, f'{HDRI}_8k.hdr'))
# lookup vector is rotated about Z; rotating the lookup by -(target-hdri) in Blender azimuth puts the sun at target
mp.inputs['Rotation'].default_value = (0, 0, (target_az3 - HDRI_SUN_AZ3))
bg = nt.nodes.new('ShaderNodeBackground'); bg.inputs['Strength'].default_value = 0.75
out = nt.nodes.new('ShaderNodeOutputWorld')
nt.links.new(tc.outputs['Generated'], mp.inputs['Vector']); nt.links.new(mp.outputs['Vector'], env.inputs['Vector'])
nt.links.new(env.outputs['Color'], bg.inputs['Color']); nt.links.new(bg.outputs['Background'], out.inputs['Surface'])
HAZE_DIST = float(os.environ.get('BAAZ_HAZE_DIST', '3800'))      # metres for ~63% haze
HAZE_COL = tuple(float(v) for v in os.environ.get('BAAZ_HAZE_COL', '0.80,0.72,0.62').split(','))
# direct sunlight: the HDRI sun is behind haze, so a physical sun lamp along the SAME direction gives the
# warm golden-hour key light and crisp long shadows (angle 0.55 deg = real sun disc size)
sun_b = Vector((sun3.x, -sun3.z, sun3.y)).normalized()
sun = bpy.data.lights.new('Sun', 'SUN'); sun.energy = 6.0; sun.color = (1.0, 0.72, 0.46); sun.angle = rad(0.55)
so = bpy.data.objects.new('Sun', sun); C_ENV.objects.link(so)
so.rotation_euler = (-sun_b).to_track_quat('-Z', 'Y').to_euler()
log('sky ready, sun elevation', round(math.degrees(math.asin(sun_b.z)), 1))

# ------------------------------------------------------------------ ROAD (cambered, wet, puddles collect at the edges)
R = W['road']; HALF = R['carriagewayWidth'] / 2; SH = HALF + R['pavedShoulder']
X0, X1 = -2600, 400

def highway_asphalt(name, main_set, patch_set, scale_main, scale_patch, tint, rough_mul, tracks=True, bump=0.55, edge_water=0.09):
    """Real-world wet highway asphalt:
    - coarse stone aggregate (4k scan) with true surface relief (displacement map -> bump),
    - older repaired patches blended in irregularly,
    - polished tyre wheel-paths in each lane (darker, smoother, where water lies),
    - damp everywhere, standing water in low spots and along the cambered edges."""
    m = bpy.data.materials.new(name); m.use_nodes = True
    nt = m.node_tree; N = nt.nodes; L = nt.links; p = N['Principled BSDF']
    tc = N.new('ShaderNodeTexCoord')
    def mapping(scale_m, rot=0.0):
        mp = N.new('ShaderNodeMapping'); mp.inputs['Scale'].default_value = (1 / scale_m,) * 3
        mp.inputs['Rotation'].default_value = (0, 0, rot); L.new(tc.outputs['Object'], mp.inputs['Vector']); return mp
    def img(set_id, kind, mp, noncolor=True):
        path = tex_path(set_id, kind)
        t = N.new('ShaderNodeTexImage'); t.image = bpy.data.images.load(path, check_existing=True)
        if noncolor: t.image.colorspace_settings.name = 'Non-Color'
        L.new(mp.outputs['Vector'], t.inputs['Vector']); return t
    def fac_noise(scale, lo, hi, detail=5):
        n = N.new('ShaderNodeTexNoise'); n.inputs['Scale'].default_value = scale; n.inputs['Detail'].default_value = detail
        L.new(tc.outputs['Object'], n.inputs['Vector'])
        r = N.new('ShaderNodeMapRange'); r.inputs['From Min'].default_value = lo; r.inputs['From Max'].default_value = hi
        L.new(n.outputs['Fac'], r.inputs['Value']); return r.outputs['Result']
    def mix(kind, f, a_, b_, blend='MIX'):
        m_ = N.new('ShaderNodeMix'); m_.data_type = kind
        if kind == 'RGBA': m_.blend_type = blend
        L.new(f, m_.inputs['Factor'])
        for sock, v in (('A', a_), ('B', b_)):
            if isinstance(v, (int, float, tuple)): m_.inputs[sock].default_value = v if not isinstance(v, (int, float)) or kind == 'FLOAT' else v
            else: L.new(v, m_.inputs[sock])
        return m_.outputs['Result']
    mp1, mp2 = mapping(scale_main), mapping(scale_patch, 0.7)
    d1, d2 = img(main_set, 'diff', mp1, False), img(patch_set, 'diff', mp2, False)
    r1, r2 = img(main_set, 'rough', mp1), img(patch_set, 'rough', mp2)
    n1, n2 = img(main_set, 'nor', mp1), img(patch_set, 'nor', mp2)
    h1, h2 = img(main_set, 'disp', mp1), img(patch_set, 'disp', mp2)
    patch = fac_noise(0.045, 0.62, 0.66, 3)                    # ~25% of the road is older repair patches
    col = mix('RGBA', patch, d1.outputs['Color'], d2.outputs['Color'])
    rough = mix('FLOAT', patch, r1.outputs['Color'], r2.outputs['Color'])
    nor = mix('RGBA', patch, n1.outputs['Color'], n2.outputs['Color'])
    hgt = mix('FLOAT', patch, h1.outputs['Color'], h2.outputs['Color'])
    # macro tonal variation (wet blotches, oil, ageing) so the road never looks like one printed sheet
    blot = fac_noise(0.18, 0.3, 0.75, 4)
    col = mix('RGBA', blot, col, (0.78, 0.78, 0.8, 1), 'MULTIPLY')
    col = mix('RGBA', 1.0 if False else blot, col, (*tint, 1), 'MULTIPLY') if False else col
    tintn = N.new('ShaderNodeMix'); tintn.data_type = 'RGBA'; tintn.blend_type = 'MULTIPLY'; tintn.inputs['Factor'].default_value = 1
    L.new(col, tintn.inputs['A']); tintn.inputs['B'].default_value = (*tint, 1); col = tintn.outputs['Result']
    # tyre wheel-paths: 2 per lane, |y| = 1.75 +/- 0.9 (lane centres at +/-1.75 m)
    sep = N.new('ShaderNodeSeparateXYZ'); L.new(tc.outputs['Object'], sep.inputs['Vector'])
    ab = N.new('ShaderNodeMath'); ab.operation = 'ABSOLUTE'; L.new(sep.outputs['Y'], ab.inputs[0])
    track = None
    if tracks:
        t_sum = None
        for c in (0.85, 2.65):
            dd = N.new('ShaderNodeMath'); dd.operation = 'SUBTRACT'; dd.inputs[1].default_value = c; L.new(ab.outputs[0], dd.inputs[0])
            aa = N.new('ShaderNodeMath'); aa.operation = 'ABSOLUTE'; L.new(dd.outputs[0], aa.inputs[0])
            band = N.new('ShaderNodeMapRange'); band.inputs['From Min'].default_value = 0.42; band.inputs['From Max'].default_value = 0.12
            L.new(aa.outputs[0], band.inputs['Value'])
            if t_sum is None: t_sum = band.outputs['Result']
            else:
                mx = N.new('ShaderNodeMath'); mx.operation = 'MAXIMUM'; L.new(t_sum, mx.inputs[0]); L.new(band.outputs['Result'], mx.inputs[1]); t_sum = mx.outputs[0]
        brk = fac_noise(0.6, 0.2, 0.8, 6)                        # tracks are not perfect stripes
        tm = N.new('ShaderNodeMath'); tm.operation = 'MULTIPLY'; L.new(t_sum, tm.inputs[0]); L.new(brk, tm.inputs[1]); track = tm.outputs[0]
        col = mix('RGBA', track, col, (0.82, 0.82, 0.84, 1), 'MULTIPLY')
        tr_r = N.new('ShaderNodeMath'); tr_r.operation = 'MULTIPLY'; tr_r.inputs[1].default_value = -0.35; L.new(track, tr_r.inputs[0])
        tr_r2 = N.new('ShaderNodeMath'); tr_r2.operation = 'ADD'; tr_r2.inputs[1].default_value = 1.0; L.new(tr_r.outputs[0], tr_r2.inputs[0])
        rm = N.new('ShaderNodeMath'); rm.operation = 'MULTIPLY'; L.new(rough, rm.inputs[0]); L.new(tr_r2.outputs[0], rm.inputs[1]); rough = rm.outputs[0]
    rmul = N.new('ShaderNodeMath'); rmul.operation = 'MULTIPLY'; rmul.inputs[1].default_value = rough_mul; L.new(rough, rmul.inputs[0]); rough = rmul.outputs[0]
    # standing water: soft noise + camber edges (+ a little in the wheel-path ruts)
    nz = N.new('ShaderNodeTexNoise'); nz.inputs['Scale'].default_value = 0.09; nz.inputs['Detail'].default_value = 6; nz.inputs['Roughness'].default_value = 0.6
    L.new(tc.outputs['Object'], nz.inputs['Vector'])
    edge = N.new('ShaderNodeMapRange'); edge.inputs['From Min'].default_value = HALF - 1.4; edge.inputs['From Max'].default_value = HALF
    edge.inputs['To Min'].default_value = 0; edge.inputs['To Max'].default_value = edge_water; L.new(ab.outputs[0], edge.inputs['Value'])
    wsum = N.new('ShaderNodeMath'); wsum.operation = 'ADD'; L.new(nz.outputs['Fac'], wsum.inputs[0]); L.new(edge.outputs['Result'], wsum.inputs[1])
    if track is not None:
        tw = N.new('ShaderNodeMath'); tw.operation = 'MULTIPLY'; tw.inputs[1].default_value = 0.06; L.new(track, tw.inputs[0])
        ws2 = N.new('ShaderNodeMath'); ws2.operation = 'ADD'; L.new(wsum.outputs[0], ws2.inputs[0]); L.new(tw.outputs[0], ws2.inputs[1]); wsum = ws2
    water = N.new('ShaderNodeMapRange'); water.inputs['From Min'].default_value = 0.665; water.inputs['From Max'].default_value = 0.70
    L.new(wsum.outputs[0], water.inputs['Value']); W_ = water.outputs['Result']
    # final channels
    L.new(mix('RGBA', W_, col, (0.5, 0.5, 0.5, 1), 'MULTIPLY'), p.inputs['Base Color'])
    L.new(mix('FLOAT', W_, rough, 0.03), p.inputs['Roughness'])
    nm = N.new('ShaderNodeNormalMap'); nm.inputs['Strength'].default_value = 1.0; L.new(nor, nm.inputs['Color'])
    bp = N.new('ShaderNodeBump'); bp.inputs['Strength'].default_value = bump; bp.inputs['Distance'].default_value = 0.006
    L.new(hgt, bp.inputs['Height']); L.new(nm.outputs['Normal'], bp.inputs['Normal'])
    geo = N.new('ShaderNodeNewGeometry')
    L.new(mix('VECTOR', W_, bp.outputs['Normal'], geo.outputs['Normal']), p.inputs['Normal'])
    p.inputs['Specular IOR Level'].default_value = 0.45
    return m

M_ROAD = highway_asphalt('HighwayAsphalt', 'asphalt_02', 'asphalt_01', 2.2, 2.6, (0.56, 0.56, 0.58), 1.12, bump=1.1)
M_SHOULDER = highway_asphalt('TarChipShoulder', 'tarred_gravel', 'asphalt_01', 1.8, 2.4, (0.85, 0.82, 0.78), 1.15, tracks=False, bump=1.2, edge_water=0.0)
# carriageway with a 2.5% camber (crown in the middle) so water lies along the edges
bm = bmesh.new()
segs_w = 8
rows = []
for xi, x in enumerate((X0, X1)):
    row = []
    for j in range(segs_w + 1):
        z = -HALF + 2 * HALF * j / segs_w
        crown = 0.025 * (HALF - abs(z))
        row.append(bm.verts.new(B(x, 0.03 + crown, z)))
    rows.append(row)
for j in range(segs_w):
    f = bm.faces.new((rows[0][j], rows[1][j], rows[1][j + 1], rows[0][j + 1]))
    if f.normal.z < 0: f.normal_flip()
me = bpy.data.meshes.new('Carriageway'); bm.to_mesh(me); bm.free(); me.materials.append(M_ROAD)
road = bpy.data.objects.new('Carriageway', me); C_ENV.objects.link(road)
plane('ShoulderNear', X0, X1, HALF, SH, 0.03, M_SHOULDER)
plane('ShoulderFar', X0, X1, -SH, -HALF, 0.03, M_SHOULDER)

# markings: worn white paint (continuous edge lines, 3 m dash / 4.5 m gap centre line)
M_PAINT = bpy.data.materials.new('RoadPaint'); M_PAINT.use_nodes = True
pp = M_PAINT.node_tree.nodes['Principled BSDF']
pp.inputs['Base Color'].default_value = (0.78, 0.78, 0.74, 1); pp.inputs['Roughness'].default_value = 0.28
wear = M_PAINT.node_tree.nodes.new('ShaderNodeTexNoise'); wear.inputs['Scale'].default_value = 3.0; wear.inputs['Detail'].default_value = 8
wr = M_PAINT.node_tree.nodes.new('ShaderNodeMapRange'); wr.inputs['From Min'].default_value = 0.35; wr.inputs['From Max'].default_value = 0.42
M_PAINT.node_tree.links.new(wear.outputs['Fac'], wr.inputs['Value']); M_PAINT.node_tree.links.new(wr.outputs['Result'], pp.inputs['Alpha'])
bm = bmesh.new()
def mark(x0, x1, z0, z1):
    vs = [bm.verts.new(B(x, 0.03 + 0.025 * (HALF - abs(z)) + 0.004, z)) for x, z in ((x0, z0), (x1, z0), (x1, z1), (x0, z1))]
    f = bm.faces.new(vs)
    if f.normal.z < 0: f.normal_flip()
for zz in (HALF - 0.3, -HALF + 0.15):
    mark(X0, X1, zz, zz + 0.15)
x = X0
while x < X1:
    mark(x, x + 3.0, -0.075, 0.075); x += 7.5
me = bpy.data.meshes.new('Markings'); bm.to_mesh(me); bm.free(); me.materials.append(M_PAINT)
C_ENV.objects.link(bpy.data.objects.new('Markings', me))
log('road ready')

# ------------------------------------------------------------------ GROUND
M_VERGE = pbr('VergeSoil', 'leafy_grass', 2.0, tint=(0.8, 0.82, 0.7), rough_mul=0.9)
M_FOREST = pbr('ForestFloor', 'forest_leaves_02', 2.5, tint=(0.75, 0.72, 0.65), rough_mul=1.0)
M_MUD = pbr('WetMud', 'brown_mud_leaves_01', 2.0, tint=(0.7, 0.68, 0.62), rough_mul=0.6)
M_MEADOW = pbr('Meadow', 'leafy_grass', 2.0, tint=(0.55, 0.62, 0.42), rough_mul=0.9)
CP = W['compound']
plane('ForestFloor', -5000, 2000, -4000, 4000, -0.05, M_FOREST)
plane('MudStripNear', X0, X1, SH, SH + 0.9, 0.0, M_MUD)
plane('MudStripFar', X0, X1, -SH - 0.9, -SH, 0.0, M_MUD)
verge_near = plane('VergeNear', -700, 300, SH + 0.9, SH + 18, 0.0, M_VERGE)
verge_far = plane('VergeFar', -1500, 300, -SH - 8, -SH - 0.9, 0.0, M_VERGE)
# the future compound: a cleared, mown plot (the warehouse arrives in step 2)
plot = plane('ClearedPlot', CP['fenceLeftX'] - 6, CP['fenceRightX'] + 6, CP['fenceBackZ'] - 6, -SH - 8, 0.0, M_MEADOW)
log('ground ready')

# ------------------------------------------------------------------ PLANT LIBRARY (CC0 Poly Haven models, instanced)
def import_plants(model_id):
    """Import a model file; returns {plant_name: collection} with each plant centred at its base."""
    before = set(bpy.data.objects)
    bpy.ops.import_scene.gltf(filepath=os.path.join(CACHE, 'models', model_id, f'{model_id}.gltf'))
    new = [o for o in bpy.data.objects if o not in before]
    for o in new:
        for c in list(o.users_collection): c.objects.unlink(o)
    roots = {}
    for o in new:
        r = o
        while r.parent: r = r.parent
        roots.setdefault(r.name, []).append(o)
    out = {}
    for name, objs in roots.items():
        c = bpy.data.collections.new('P_' + name); C_SRC.children.link(c)
        for o in objs: c.objects.link(o)
        meshes = [o for o in objs if o.type == 'MESH']
        if not meshes: continue
        pts = [o.matrix_world @ Vector(cc) for o in meshes for cc in o.bound_box]
        c.instance_offset = Vector(((min(p.x for p in pts) + max(p.x for p in pts)) / 2, (min(p.y for p in pts) + max(p.y for p in pts)) / 2, min(p.z for p in pts)))
        c['height'] = max(p.z for p in pts) - min(p.z for p in pts)
        out[name] = c
    return out

def leafy(mat, translucency=0.25):
    """Thin translucent leaves: sunlight glows through them when backlit (key for a natural look)."""
    if not mat or not mat.use_nodes: return
    p = mat.node_tree.nodes.get('Principled BSDF')
    if not p: return
    p.inputs['Transmission Weight'].default_value = translucency
    p.inputs['Thin Wall'].default_value = True
    p.inputs['Roughness'].default_value = max(0.45, p.inputs['Roughness'].default_value if not p.inputs['Roughness'].is_linked else 0.5)

LIB = {}
for mid in ['jacaranda_tree', 'island_tree_01', 'island_tree_02', 'tree_small_02', 'searsia_lucida', 'searsia_burchellii',
            'grass_medium_01', 'grass_medium_02', 'fern_02', 'weed_plant_02', 'nettle_plant']:
    LIB[mid] = import_plants(mid)
for m in bpy.data.materials:
    n = m.name.lower()
    if 'leaves' in n or n.startswith(('grass_', 'fern', 'weed', 'nettle')):
        leafy(m, 0.3 if 'grass' in n else 0.22)
log('plants imported:', {k: len(v) for k, v in LIB.items()})

# ------------------------------------------------------------------ TREES (placed like the real forest plan in world.json)
cam = W['camera']; CXc, CYc, CZc = cam['position']
beta = rad(cam['lookAngleFromRoadDeg']); Fx, Fz = -math.cos(beta), -math.sin(beta)
HALF_H = math.atan(math.tan(rad(cam['verticalFovDeg'] / 2)) * cam['aspect'])
def visible(x, z, margin):
    dx, dz = x - CXc, z - CZc; f = dx * Fx + dz * Fz
    if f < 1.5: return False
    r = dx * -Fz + dz * Fx
    return abs(math.atan2(r, f)) < HALF_H + rad(margin)
gx, gz = W['gate']['centreX'], W['gate']['z']
def tree_ok(x, z):
    if -8 < z < 12: return False
    if CP['fenceLeftX'] - 6 < x < CP['fenceRightX'] + 6 and CP['fenceBackZ'] - 6 < z < -8: return False
    if math.hypot(x - CXc, z - CZc) < 22: return False
    return True

rnd = random.Random(20251211)
TREE_KINDS = [  # (model, plant, weight, target height range m)
    ('jacaranda_tree', 'jacaranda_tree_LOD0', 0.38, (15, 24)),
    ('island_tree_01', 'island_tree_01_LOD0', 0.22, (11, 18)),
    ('island_tree_02', 'island_tree_02_LOD0', 0.15, (9, 14)),
    ('tree_small_02', 'tree_small_02_LOD0', 0.25, (10, 17)),
]
def pick(kinds):
    t = rnd.random() * sum(k[2] for k in kinds)
    for k in kinds:
        t -= k[2]
        if t <= 0: return k
    return kinds[-1]

def place(coll_, x, z, height):
    e = bpy.data.objects.new('i', None)
    e.instance_type = 'COLLECTION'; e.instance_collection = coll_
    s = height / max(0.1, coll_['height'])
    e.location = B(x, 0, z); e.rotation_euler = (0, 0, rnd.random() * math.tau); e.scale = (s, s, s)
    C_INST.objects.link(e)

n_trees = 0
step_near, step_far = (5.5, 9.0)
for (xa, xb, za, zb, step) in [(-900, 260, -420, 200, step_near), (-2600, -900, -300, 300, step_far)]:
    x = xa
    while x < xb:
        z = za
        while z < zb:
            px, pz = x + rnd.random() * step * 0.9, z + rnd.random() * step * 0.9
            z += step
            if rnd.random() < 0.14 or not tree_ok(px, pz) or not visible(px, pz, 18): continue
            if math.hypot(px - CXc, pz - CZc) > 2800: continue
            k = pick(TREE_KINDS)
            h = rnd.uniform(*k[3]) * (1.35 if rnd.random() < 0.07 else 1.0) * rnd.uniform(0.85, 1.15)
            place(LIB[k[0]][k[1]], px, pz, h)
            n_trees += 1
        x += step
# understorey along the forest edges: shrubs + ferns where the forest meets the verges
SHRUBS = [('searsia_lucida', n) for n in LIB['searsia_lucida']] + [('searsia_burchellii', n) for n in LIB['searsia_burchellii']]
n_shrub = 0
for _ in range(11000):
    px = rnd.uniform(-1200, 260)
    pz = rnd.uniform(11.5, 22) if rnd.random() < 0.5 else rnd.uniform(-16, -8.5)
    if not tree_ok(px, pz) and not (11.5 <= pz <= 22): continue
    if CP['fenceLeftX'] - 6 < px < CP['fenceRightX'] + 6 and pz < -8: continue
    if math.hypot(px - CXc, pz - CZc) < 14 or not visible(px, pz, 10): continue
    mid, name = SHRUBS[rnd.randrange(len(SHRUBS))]
    c = LIB[mid][name]
    place(c, px, pz, c['height'] * rnd.uniform(0.9, 1.6))
    n_shrub += 1
log(f'trees {n_trees}, shrubs {n_shrub}')

# ------------------------------------------------------------------ GRASS + WEEDS (geometry-nodes scattering on the verges)
def rand_node(N, kind, mn, mx, seed):
    """Random Value node; inputs/outputs share names across data types, so pick the enabled ones."""
    n = N.new('FunctionNodeRandomValue'); n.data_type = kind
    mins = [s for s in n.inputs if s.name == 'Min' and s.enabled]
    maxs = [s for s in n.inputs if s.name == 'Max' and s.enabled]
    mins[0].default_value = mn; maxs[0].default_value = mx
    [s for s in n.inputs if s.name == 'Seed'][0].default_value = seed
    out = [s for s in n.outputs if s.enabled][0]
    return n, out

def scatter_group(name, colls, density, scale_min, scale_max, seed):
    ng = bpy.data.node_groups.new(name, 'GeometryNodeTree')
    ng.interface.new_socket('Geometry', in_out='INPUT', socket_type='NodeSocketGeometry')
    ng.interface.new_socket('Geometry', in_out='OUTPUT', socket_type='NodeSocketGeometry')
    N = ng.nodes; L = ng.links
    gi = N.new('NodeGroupInput'); go = N.new('NodeGroupOutput')
    dist = N.new('GeometryNodeDistributePointsOnFaces'); dist.inputs['Density'].default_value = density; dist.inputs['Seed'].default_value = seed
    # one collection holding all grass variants as children
    holder = bpy.data.collections.new(name + '_set'); C_SRC.children.link(holder)
    for c in colls: holder.children.link(c)
    ci = N.new('GeometryNodeCollectionInfo'); ci.inputs['Collection'].default_value = holder
    ci.inputs['Separate Children'].default_value = True; ci.inputs['Reset Children'].default_value = True
    ri, ri_out = rand_node(N, 'INT', 0, len(colls) - 1, seed + 1)
    rr, rr_out = rand_node(N, 'FLOAT_VECTOR', (-0.12, -0.12, 0), (0.12, 0.12, math.tau), seed + 2)
    rs, rs_out = rand_node(N, 'FLOAT', scale_min, scale_max, seed + 3)
    inst = N.new('GeometryNodeInstanceOnPoints'); inst.inputs['Pick Instance'].default_value = True
    join = N.new('GeometryNodeJoinGeometry')
    L.new(gi.outputs[0], dist.inputs['Mesh'])
    L.new(dist.outputs['Points'], inst.inputs['Points'])
    L.new(ci.outputs[0], inst.inputs['Instance'])
    L.new(ri_out, inst.inputs['Instance Index'])
    L.new(rr_out, inst.inputs['Rotation'])
    L.new(rs_out, inst.inputs['Scale'])
    L.new(gi.outputs[0], join.inputs[0]); L.new(inst.outputs['Instances'], join.inputs[0])
    L.new(join.outputs[0], go.inputs[0])
    return ng

GRASS = list(LIB['grass_medium_01'].values()) + list(LIB['grass_medium_02'].values())
WEEDS = list(LIB['weed_plant_02'].values()) + list(LIB['nettle_plant'].values()) + list(LIB['fern_02'].values())
dense = 1.0 if MODE == 'final' else 0.35
def add_scatter(obj, colls, density, smin, smax, seed):
    ng = scatter_group(f'scatter_{obj.name}_{seed}', colls, density * dense, smin, smax, seed)
    mod = obj.modifiers.new('scatter', 'NODES'); mod.node_group = ng
# grass patches: dense near the viewer, thinner further away
near_patch = plane('GrassNear', -70, 25, SH + 0.6, SH + 26, 0.0, M_VERGE)
mid_patch = plane('GrassMid', -400, -70, SH + 0.6, SH + 9, 0.0, M_VERGE)
far_patch = plane('GrassFarSide', -700, CP['fenceLeftX'] - 6, -SH - 7.5, -SH - 0.6, 0.0, M_VERGE)
front_patch = plane('GrassPlot', CP['fenceLeftX'] - 6, CP['fenceRightX'] + 6, -SH - 40, -SH - 0.6, 0.0, M_MEADOW)
add_scatter(near_patch, GRASS, 70, 1.4, 3.0, 11)
add_scatter(near_patch, WEEDS, 3, 1.0, 2.2, 12)
add_scatter(mid_patch, GRASS, 12, 1.4, 2.6, 13)
add_scatter(far_patch, GRASS, 6, 1.4, 2.6, 14)
add_scatter(front_patch, GRASS, 10, 0.9, 1.6, 15)
log('grass scatter ready')

# ------------------------------------------------------------------ AERIAL PERSPECTIVE
# Camera rays only: every surface fades towards the warm horizon colour with distance (real evening air).
def add_haze(m):
    if not m.use_nodes: return
    nt = m.node_tree; N = nt.nodes; L = nt.links
    out = next((n for n in N if n.bl_idname == 'ShaderNodeOutputMaterial' and n.is_active_output), None)
    if not out or not out.inputs['Surface'].links: return
    src = out.inputs['Surface'].links[0].from_socket
    cam = N.new('ShaderNodeCameraData'); lp = N.new('ShaderNodeLightPath')
    d = N.new('ShaderNodeMath'); d.operation = 'DIVIDE'; d.inputs[1].default_value = -HAZE_DIST
    e = N.new('ShaderNodeMath'); e.operation = 'EXPONENT'
    f = N.new('ShaderNodeMath'); f.operation = 'SUBTRACT'; f.inputs[0].default_value = 1.0
    k = N.new('ShaderNodeMath'); k.operation = 'MULTIPLY'
    em = N.new('ShaderNodeEmission'); em.inputs['Color'].default_value = (*HAZE_COL, 1)
    mix = N.new('ShaderNodeMixShader')
    L.new(cam.outputs['View Distance'], d.inputs[0]); L.new(d.outputs[0], e.inputs[0]); L.new(e.outputs[0], f.inputs[1])
    L.new(f.outputs[0], k.inputs[0]); L.new(lp.outputs['Is Camera Ray'], k.inputs[1])
    L.new(k.outputs[0], mix.inputs['Fac']); L.new(src, mix.inputs[1]); L.new(em.outputs['Emission'], mix.inputs[2])
    L.new(mix.outputs['Shader'], out.inputs['Surface'])
    # the haze emission is camera-ray only, it never lights anything: keep it out of light sampling, otherwise every
    # triangle in the scene becomes an emitter (10M-emitter light tree, ~10 s rebuild per animation frame)
    real_emit = any(n.bl_idname == 'ShaderNodeEmission' and n.name != em.name for n in N) or any(
        n.bl_idname == 'ShaderNodeBsdfPrincipled'
        and (n.inputs['Emission Strength'].is_linked or n.inputs['Emission Strength'].default_value > 0)
        and (n.inputs['Emission Color'].is_linked or max(n.inputs['Emission Color'].default_value[:3]) > 0)
        for n in N)
    try: m.cycles.emission_sampling = 'AUTO' if real_emit else 'NONE'
    except Exception: pass
for m in list(bpy.data.materials):
    add_haze(m)
log('aerial perspective on', len(bpy.data.materials), 'materials')

# ------------------------------------------------------------------ CAMERA (exactly world.json)
cd = bpy.data.cameras.new('FixedCamera')
cd.sensor_fit = 'VERTICAL'; cd.sensor_height = 24.0
cd.lens = 12.0 / math.tan(rad(cam['verticalFovDeg'] / 2))
cd.clip_start = 0.1; cd.clip_end = 8000
co = bpy.data.objects.new('FixedCamera', cd); C_ENV.objects.link(co); sc.camera = co
co.location = B(*cam['position'])
co.rotation_euler = (rad(90), 0, math.atan2(-Fx, -Fz))

# ------------------------------------------------------------------ RENDER
sc.render.engine = 'CYCLES'
def use_gpu():
    """Mac: render on the Apple GPU (Metal). Falls back to CPU if no GPU is found. BAAZ_DEVICE=CPU forces CPU."""
    if os.environ.get('BAAZ_DEVICE', '').upper() == 'CPU': return 'CPU'
    cp = bpy.context.preferences.addons['cycles'].preferences
    for kind in ('METAL', 'OPTIX', 'CUDA', 'HIP', 'ONEAPI'):
        try:
            cp.compute_device_type = kind
        except TypeError:
            continue
        cp.get_devices()
        gpus = [d for d in cp.devices if d.type == kind]
        if gpus:
            for d in cp.devices: d.use = (d.type == kind)
            return 'GPU'
    return 'CPU'
sc.cycles.device = use_gpu()
log('render device', sc.cycles.device)
sc.cycles.use_denoising = True
sc.cycles.denoiser = 'OPENIMAGEDENOISE'
sc.cycles.use_adaptive_sampling = True
sc.cycles.max_bounces = 8; sc.cycles.diffuse_bounces = 3; sc.cycles.glossy_bounces = 4
sc.cycles.transmission_bounces = 6; sc.cycles.transparent_max_bounces = 48
sc.cycles.caustics_reflective = False; sc.cycles.caustics_refractive = False
sc.render.use_persistent_data = True
try:
    sc.view_settings.view_transform = 'AgX'
    sc.view_settings.look = os.environ.get('BAAZ_LOOK', 'AgX - Base Contrast')
except Exception as e:
    log('colour management:', e)
sc.view_settings.exposure = float(os.environ.get('BAAZ_EXPOSURE', '1.0'))
if MODE == 'final':
    sc.render.resolution_x, sc.render.resolution_y = 1920, 1080; sc.cycles.samples = 160
else:
    sc.render.resolution_x, sc.render.resolution_y = (1920, 1080) if os.environ.get('BAAZ_FULLRES') else (960, 540)
    sc.cycles.samples = int(os.environ.get('BAAZ_SAMPLES', '64'))
sc.render.resolution_percentage = 100
if os.environ.get('BAAZ_BORDER'):     # e.g. "0.1,1.0,0.0,0.6" = xmin,xmax,ymin,ymax (fast iteration on one area)
    bx0, bx1, by0, by1 = (float(v) for v in os.environ['BAAZ_BORDER'].split(','))
    sc.render.use_border = True; sc.render.use_crop_to_border = True
    sc.render.border_min_x, sc.render.border_max_x, sc.render.border_min_y, sc.render.border_max_y = bx0, bx1, by0, by1
sc.render.image_settings.file_format = 'PNG'
stamp = time.strftime('%H%M')
sc.render.filepath = os.path.join(OUTDIR, f'step1_{MODE}_{VARIANT}_{HDRI.split("_puresky")[0]}_{stamp}.png')
def render_shot(save_blend=None):
    """Render sc.render.filepath. BAAZ_GUI=1: live in the Blender app's Render window. Headless: render, then
    (final mode) save the scene to save_blend. Later steps exec() this file with BAAZ_NO_RENDER=1 to reuse
    the approved environment, add their own objects, then call render_shot() themselves."""
    if os.environ.get('BAAZ_GRADE'):        # photographic finishing grade (compositor), see grade.py
        exec(open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'grade.py'), encoding='utf-8').read(), globals())
        apply_grade(sc, sc.frame_current)
        sc.render.filepath = sc.render.filepath.replace('.png', '_graded.png')
    if os.environ.get('BAAZ_GUI'):
        # Blender app mode: look through the fixed camera, then start the render in the Render window so
        # progress is visible live (the image is saved automatically when finished; the app stays open).
        # (no .blend save here - saving the 400 MB scene from the app crashed it once)
        # Keep the GPU free for Cycles: drawing 23k trees + grass in the 3D viewport while Cycles renders on the
        # same Apple GPU reset the GPU on the Mac ("victim of GPU error/recovery"). Hide the heavy layers in the
        # VIEWPORT only (eye icon / modifier viewport toggle - the render still contains everything) and lock the UI.
        sc.render.use_lock_interface = True
        for lc in bpy.context.view_layer.layer_collection.children:
            if lc.name == 'Instances': lc.hide_viewport = True
        for o in sc.objects:
            for md in o.modifiers:
                if md.type == 'NODES': md.show_viewport = False
        def _setup_and_render():
            for win in bpy.context.window_manager.windows:
                for area in win.screen.areas:
                    if area.type == 'VIEW_3D':
                        area.spaces[0].region_3d.view_perspective = 'CAMERA'
                        area.spaces[0].shading.type = 'SOLID'
            log('rendering (live in the Render window)', sc.render.filepath)
            bpy.ops.render.render('INVOKE_DEFAULT', write_still=True)
            return None
        bpy.app.timers.register(_setup_and_render, first_interval=3.0)
    else:
        log('rendering', sc.render.filepath)
        bpy.ops.render.render(write_still=True)
        log('done', sc.render.filepath)
        if MODE == 'final' and save_blend:
            bpy.ops.wm.save_as_mainfile(filepath=save_blend)

if not os.environ.get('BAAZ_NO_RENDER'):
    render_shot(os.path.join(OUTDIR, 'step1_scene.blend'))
