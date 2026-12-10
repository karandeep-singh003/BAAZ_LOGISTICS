# BAAZ LOGISTICS - "final look" sample render (Phase 0 concept, Blender Cycles).
# Builds the whole world from world-config.json and renders the FINAL state:
# hero truck reversed into reserved bay 7, barrier closed, seen from the FIXED camera.
#
# Run (from this folder):
#   blender -b --factory-startup --python render_final_sample.py -- preview
#   blender -b --factory-startup --python render_final_sample.py -- final
#
# Coordinate note: world-config.json is Y-up (three.js style). Blender is Z-up.
# Conversion used everywhere:  config (x, y, z)  ->  Blender (x, -z, y)

import bpy, bmesh, math, json, os, sys, random, warnings
from mathutils import Vector, noise

warnings.filterwarnings('ignore', category=DeprecationWarning)
HERE = os.path.dirname(os.path.abspath(__file__))
MODE = sys.argv[sys.argv.index('--') + 1] if '--' in sys.argv else 'preview'
W = json.load(open(os.path.join(HERE, 'world-config.json'), encoding='utf-8'))
T = W['truck']
rad = math.radians

def B(x, y, z):            # config coords -> Blender coords
    return Vector((x, -z, y))

# ------------------------------------------------------------------ clean scene
sc = bpy.context.scene
for o in list(bpy.data.objects):
    bpy.data.objects.remove(o, do_unlink=True)
for c in list(bpy.data.collections):
    bpy.data.collections.remove(c)

def coll(name, link=True):
    c = bpy.data.collections.new(name)
    if link:
        sc.collection.children.link(c)
    return c

C_WORLD = coll('World')
C_TREES = coll('Trees')
C_PROTO = coll('_TreeProtos', link=False)    # prototypes are not rendered directly
C_TRUCK = coll('_TruckModel', link=False)    # one truck model, instanced 13 times

# ------------------------------------------------------------------ materials
def mat(name, color, rough=0.5, metal=0.0, coat=0.0, emit=None, emit_strength=0.0):
    m = bpy.data.materials.new(name)
    m.use_nodes = True
    p = m.node_tree.nodes['Principled BSDF']
    p.inputs['Base Color'].default_value = (*color, 1)
    p.inputs['Roughness'].default_value = rough
    p.inputs['Metallic'].default_value = metal
    p.inputs['Coat Weight'].default_value = coat
    if emit:
        p.inputs['Emission Color'].default_value = (*emit, 1)
        p.inputs['Emission Strength'].default_value = emit_strength
    return m

def node(m, kind, **props):
    n = m.node_tree.nodes.new(kind)
    for k, v in props.items():
        setattr(n, k, v)
    return n

def link(m, a, b):
    m.node_tree.links.new(a, b)

def add_bump(m, scale, strength, kind='noise', direction='X', coords='Object', distance=0.02):
    """Procedural bump: 'noise' for rough surfaces, 'wave' for corrugated metal."""
    p = m.node_tree.nodes['Principled BSDF']
    tc = node(m, 'ShaderNodeTexCoord')
    if kind == 'wave':
        t = node(m, 'ShaderNodeTexWave', wave_type='BANDS', bands_direction=direction)
        t.inputs['Scale'].default_value = scale
    else:
        t = node(m, 'ShaderNodeTexNoise')
        t.inputs['Scale'].default_value = scale
        t.inputs['Detail'].default_value = 8
    link(m, tc.outputs[coords], t.inputs['Vector'])
    bump = node(m, 'ShaderNodeBump')
    bump.inputs['Strength'].default_value = strength
    bump.inputs['Distance'].default_value = distance
    link(m, t.outputs['Fac'] if kind == 'noise' else t.outputs['Color'], bump.inputs['Height'])
    link(m, bump.outputs['Normal'], p.inputs['Normal'])

def add_haze(m, color=(0.78, 0.66, 0.55), dist=2200.0):
    """Cheap aerial perspective: far surfaces fade towards the horizon colour (camera rays only)."""
    nt = m.node_tree
    out = nt.nodes['Material Output']
    p = nt.nodes['Principled BSDF']
    cam = node(m, 'ShaderNodeCameraData')
    div = node(m, 'ShaderNodeMath', operation='DIVIDE'); div.inputs[1].default_value = dist
    ex = node(m, 'ShaderNodeMath', operation='EXPONENT')
    neg = node(m, 'ShaderNodeMath', operation='MULTIPLY'); neg.inputs[1].default_value = -1
    one = node(m, 'ShaderNodeMath', operation='SUBTRACT'); one.inputs[0].default_value = 1
    lp = node(m, 'ShaderNodeLightPath')
    mul = node(m, 'ShaderNodeMath', operation='MULTIPLY')
    em = node(m, 'ShaderNodeEmission'); em.inputs['Color'].default_value = (*color, 1); em.inputs['Strength'].default_value = 1.0
    mix = node(m, 'ShaderNodeMixShader')
    link(m, cam.outputs['View Distance'], div.inputs[0])
    link(m, div.outputs[0], neg.inputs[0]); link(m, neg.outputs[0], ex.inputs[0])
    link(m, ex.outputs[0], one.inputs[1])
    link(m, one.outputs[0], mul.inputs[0]); link(m, lp.outputs['Is Camera Ray'], mul.inputs[1])
    link(m, mul.outputs[0], mix.inputs['Fac'])
    link(m, p.outputs['BSDF'], mix.inputs[1]); link(m, em.outputs['Emission'], mix.inputs[2])
    link(m, mix.outputs['Shader'], out.inputs['Surface'])

def noise_color(m, c1, c2, scale, coords='Object', detail=6):
    p = m.node_tree.nodes['Principled BSDF']
    tc = node(m, 'ShaderNodeTexCoord')
    n = node(m, 'ShaderNodeTexNoise'); n.inputs['Scale'].default_value = scale; n.inputs['Detail'].default_value = detail
    ramp = node(m, 'ShaderNodeValToRGB')
    ramp.color_ramp.elements[0].color = (*c1, 1); ramp.color_ramp.elements[1].color = (*c2, 1)
    link(m, tc.outputs[coords], n.inputs['Vector']); link(m, n.outputs['Fac'], ramp.inputs['Fac'])
    link(m, ramp.outputs['Color'], p.inputs['Base Color'])
    return n

# Wet asphalt: dark, with large puddle patches that are almost mirror-smooth
M_ASPHALT = mat('WetAsphalt', (0.03, 0.03, 0.033), 0.3)
def wet_surface(m, base_dry, base_wet, rough_dry, rough_wet, puddle_scale, puddle_cut):
    nt = m.node_tree; p = nt.nodes['Principled BSDF']
    tc = node(m, 'ShaderNodeTexCoord')
    big = node(m, 'ShaderNodeTexNoise'); big.inputs['Scale'].default_value = puddle_scale; big.inputs['Detail'].default_value = 4
    ramp = node(m, 'ShaderNodeValToRGB')
    ramp.color_ramp.elements[0].position = puddle_cut; ramp.color_ramp.elements[0].color = (0, 0, 0, 1)
    ramp.color_ramp.elements[1].position = puddle_cut + 0.06; ramp.color_ramp.elements[1].color = (1, 1, 1, 1)
    link(m, tc.outputs['Object'], big.inputs['Vector']); link(m, big.outputs['Fac'], ramp.inputs['Fac'])
    rmix = node(m, 'ShaderNodeMix', data_type='FLOAT')
    rmix.inputs['A'].default_value = rough_wet; rmix.inputs['B'].default_value = rough_dry
    link(m, ramp.outputs['Color'], rmix.inputs['Factor'])
    link(m, rmix.outputs['Result'], p.inputs['Roughness'])
    cmix = node(m, 'ShaderNodeMix', data_type='RGBA')
    cmix.inputs['A'].default_value = (*base_wet, 1); cmix.inputs['B'].default_value = (*base_dry, 1)
    link(m, ramp.outputs['Color'], cmix.inputs['Factor'])
    link(m, cmix.outputs['Result'], p.inputs['Base Color'])
wet_surface(M_ASPHALT, (0.045, 0.045, 0.048), (0.018, 0.018, 0.02), 0.32, 0.02, 0.06, 0.42)
add_bump(M_ASPHALT, 60, 0.15)
add_haze(M_ASPHALT)
M_SHOULDER = mat('Shoulder', (0.09, 0.09, 0.09), 0.3)
wet_surface(M_SHOULDER, (0.1, 0.1, 0.1), (0.04, 0.04, 0.045), 0.4, 0.05, 0.12, 0.5)
add_bump(M_SHOULDER, 50, 0.2); add_haze(M_SHOULDER)
M_PAINT_W = mat('RoadPaintWhite', (0.75, 0.75, 0.72), 0.35); add_haze(M_PAINT_W)
M_PAINT_Y = mat('BayPaintYellow', (0.8, 0.6, 0.06), 0.4)
M_CONCRETE = mat('YardConcrete', (0.3, 0.3, 0.29), 0.5)
wet_surface(M_CONCRETE, (0.33, 0.33, 0.315), (0.17, 0.17, 0.17), 0.55, 0.06, 0.05, 0.5)
add_bump(M_CONCRETE, 30, 0.1)
M_GRASS = mat('Grass', (0.08, 0.12, 0.04), 0.85)
noise_color(M_GRASS, (0.05, 0.085, 0.025), (0.13, 0.15, 0.05), 0.05)
add_bump(M_GRASS, 8, 0.4); add_haze(M_GRASS)
M_CLAD = mat('WallCladding', (0.6, 0.63, 0.66), 0.38, 0.55)
add_bump(M_CLAD, 1.0, 0.35, 'wave', 'X')
M_CLAD_DARK = mat('FasciaDark', (0.09, 0.13, 0.2), 0.4, 0.5)
M_ROOF = mat('Roof', (0.45, 0.47, 0.49), 0.45, 0.7)
add_bump(M_ROOF, 1.0, 0.3, 'wave', 'Y')
M_PLINTH = mat('DockPlinth', (0.25, 0.25, 0.25), 0.7); add_bump(M_PLINTH, 20, 0.2)
M_SHUTTER = mat('RollerShutter', (0.72, 0.74, 0.76), 0.35, 0.6)
add_bump(M_SHUTTER, 6.0, 0.5, 'wave', 'Z')
M_SEAL = mat('DockSeal', (0.015, 0.015, 0.015), 0.8)
M_RUBBER = mat('Rubber', (0.012, 0.012, 0.012), 0.75)
M_STEEL = mat('Steel', (0.35, 0.36, 0.37), 0.35, 0.9)
M_GALV = mat('Galvanised', (0.55, 0.56, 0.57), 0.4, 0.9)
M_FENCE_MESH = mat('ChainLink', (0.5, 0.52, 0.54), 0.4, 0.8)
M_FENCE_MESH.node_tree.nodes['Principled BSDF'].inputs['Alpha'].default_value = 0.22
M_LAMP = mat('LampWarm', (1, 0.85, 0.6), 0.3, emit=(1, 0.78, 0.5), emit_strength=25)
M_GLASS_DARK = mat('DarkGlass', (0.01, 0.012, 0.015), 0.03, 0.3, 0.0)
M_WINDOW_LIT = mat('WindowLit', (0.2, 0.18, 0.15), 0.1, emit=(1, 0.8, 0.55), emit_strength=3)
M_CABIN = mat('CabinWall', (0.82, 0.8, 0.74), 0.6)
M_BOOM = mat('BoomStripes', (0.8, 0.05, 0.04), 0.35)
_bt = M_BOOM.node_tree; _bp = _bt.nodes['Principled BSDF']
_tc = node(M_BOOM, 'ShaderNodeTexCoord'); _ck = node(M_BOOM, 'ShaderNodeTexWave', wave_type='BANDS', bands_direction='X', wave_profile='SAW')
_ck.inputs['Scale'].default_value = 0.16
_rp = node(M_BOOM, 'ShaderNodeValToRGB')
_rp.color_ramp.interpolation = 'CONSTANT'
_rp.color_ramp.elements[0].color = (0.75, 0.03, 0.02, 1); _rp.color_ramp.elements[1].position = 0.5; _rp.color_ramp.elements[1].color = (0.85, 0.85, 0.85, 1)
link(M_BOOM, _tc.outputs['Object'], _ck.inputs['Vector']); link(M_BOOM, _ck.outputs['Fac'], _rp.inputs['Fac']); link(M_BOOM, _rp.outputs['Color'], _bp.inputs['Base Color'])

# Fleet colour scheme (PLACEHOLDER until the client approves colours)
FLEET_CONTAINER = (0.015, 0.09, 0.32)   # deep blue
FLEET_CAB = (0.82, 0.83, 0.85)          # white cab
M_CONTAINER = mat('ContainerPaint', FLEET_CONTAINER, 0.38, 0.25, 0.25)
add_bump(M_CONTAINER, 1.15, 0.6, 'wave', 'X', distance=0.03)
M_CONT_RAIL = mat('ContainerRail', (0.01, 0.06, 0.22), 0.45, 0.3)
M_CAB = mat('CabPaint', FLEET_CAB, 0.22, 0.1, 0.8)
M_CAB_ACCENT = mat('CabAccent', FLEET_CONTAINER, 0.3, 0.2, 0.6)
M_CHASSIS = mat('Chassis', (0.03, 0.03, 0.03), 0.6, 0.4)
M_RIM = mat('Rim', (0.6, 0.6, 0.6), 0.3, 1.0)
M_LETTER = mat('Lettering', (0.9, 0.9, 0.88), 0.4)
M_HEADLIGHT = mat('Headlight', (0.9, 0.9, 0.9), 0.05, emit=(1, 0.93, 0.8), emit_strength=0.0)
M_TAIL = mat('TailLight', (0.5, 0.0, 0.0), 0.1)
M_TANK = mat('AluTank', (0.75, 0.76, 0.78), 0.25, 1.0)

# ------------------------------------------------------------------ mesh helpers
def obj_from_bm(name, bm, material, collection):
    me = bpy.data.meshes.new(name)
    bm.to_mesh(me); bm.free()
    me.materials.append(material)
    for poly in me.polygons:
        poly.use_smooth = False
    o = bpy.data.objects.new(name, me)
    collection.objects.link(o)
    return o

def box(name, x0, x1, y0, y1, z0, z1, material, collection, bevel=0.0):
    """Axis-aligned box in Blender coords."""
    bm = bmesh.new()
    bmesh.ops.create_cube(bm, size=1.0)
    for v in bm.verts:
        v.co.x = x0 + (v.co.x + 0.5) * (x1 - x0)
        v.co.y = y0 + (v.co.y + 0.5) * (y1 - y0)
        v.co.z = z0 + (v.co.z + 0.5) * (z1 - z0)
    if bevel > 0:
        bmesh.ops.bevel(bm, geom=bm.edges[:], offset=bevel, segments=3, affect='EDGES', profile=0.5)
    return obj_from_bm(name, bm, material, collection)

def quad_strips(name, quads, material, collection, z=0.0):
    """Many flat rectangles (x0,x1,y0,y1) as one mesh."""
    verts, faces = [], []
    for (x0, x1, y0, y1) in quads:
        i = len(verts)
        verts += [(x0, y0, z), (x1, y0, z), (x1, y1, z), (x0, y1, z)]
        faces.append((i, i + 1, i + 2, i + 3))
    me = bpy.data.meshes.new(name); me.from_pydata(verts, [], faces); me.materials.append(material)
    o = bpy.data.objects.new(name, me); collection.objects.link(o)
    return o

def cylinder(name, radius, depth, loc, rot, material, collection, verts=24):
    bm = bmesh.new()
    bmesh.ops.create_cone(bm, cap_ends=True, segments=verts, radius1=radius, radius2=radius, depth=depth)
    for f in bm.faces:
        f.smooth = True
    o = obj_from_bm(name, bm, material, collection)
    for p in o.data.polygons:
        p.use_smooth = True
    o.location = loc; o.rotation_euler = rot
    return o

# ------------------------------------------------------------------ ground, road, yard
rd, cp, gate, wh, dk = W['road'], W['compound'], W['gate'], W['warehouse'], W['docks']
half = rd['carriagewayWidth'] / 2; shw = half + rd['pavedShoulder']
quad_strips('Ground', [(-6000, 3000, -4000, 4000)], M_GRASS, C_WORLD, z=-0.02)
quad_strips('Carriageway', [(rd['fromX'] - 500, rd['toX'] + 500, -half, half)], M_ASPHALT, C_WORLD, z=0.0)
quad_strips('Shoulders', [(rd['fromX'] - 500, rd['toX'] + 500, half, shw), (rd['fromX'] - 500, rd['toX'] + 500, -shw, -half)], M_SHOULDER, C_WORLD, z=-0.005)
# markings: continuous edge lines + Indian-style dashed centre line (3 m dash, 4.5 m gap)
quad_strips('EdgeLines', [(rd['fromX'] - 500, rd['toX'] + 500, half - 0.3, half - 0.15), (rd['fromX'] - 500, rd['toX'] + 500, -half + 0.15, -half + 0.3)], M_PAINT_W, C_WORLD, z=0.004)
dashes = [(x, x + 3.0, -0.075, 0.075) for x in [rd['fromX'] + i * 7.5 for i in range(int((rd['toX'] - rd['fromX']) / 7.5))]]
quad_strips('CentreDashes', dashes, M_PAINT_W, C_WORLD, z=0.004)
# yard (compound) concrete, and the driveway from road to gate (Blender y = -config z)
quad_strips('Yard', [(cp['fenceLeftX'], cp['fenceRightX'], -cp['fenceFrontZ'], -cp['fenceBackZ'])], M_CONCRETE, C_WORLD, z=0.0)
gx = gate['centreX']
quad_strips('Driveway', [(gx - 7, gx + 7, shw - 0.01, -cp['fenceFrontZ'] + 0.5)], M_ASPHALT, C_WORLD, z=0.001)

# parking bay lines
bay_x = lambda n: dk['firstBayX'] + (n - 1) * dk['spacing']
wall_y = -wh['frontZ']                     # Blender y of the dock wall (60)
lines = []
for n in range(1, dk['count'] + 2):
    lx = bay_x(n) - dk['spacing'] / 2
    lines.append((lx - 0.07, lx + 0.07, wall_y - 19, wall_y))
quad_strips('BayLines', lines, M_PAINT_Y, C_WORLD, z=0.006)
quad_strips('BayStopLine', [(bay_x(dk['count']) + dk['spacing'] / 2, bay_x(1) - dk['spacing'] / 2, wall_y - 19.1, wall_y - 18.95)], M_PAINT_Y, C_WORLD, z=0.006)

# ------------------------------------------------------------------ warehouse
x0, x1 = wh['leftX'], wh['rightX']
y0, y1 = wall_y, wall_y + wh['depth']
box('WarehouseBody', x0, x1, y0, y1, 0, wh['eaveHeight'], M_CLAD, C_WORLD)
box('Fascia', x0 - 0.05, x1 + 0.05, y0 - 0.12, y1 + 0.12, wh['eaveHeight'] - 1.3, wh['eaveHeight'] + 0.6, M_CLAD_DARK, C_WORLD)
box('DockPlinth', x0, x1, y0 - 0.15, y0, 0, 1.2, M_PLINTH, C_WORLD)
ym = (y0 + y1) / 2; e = wh['eaveHeight'] + 0.6; r = wh['ridgeHeight']
roof = bpy.data.meshes.new('Roof')
roof.from_pydata([(x0 - 0.3, y0 - 0.4, e), (x1 + 0.3, y0 - 0.4, e), (x1 + 0.3, ym, r), (x0 - 0.3, ym, r), (x0 - 0.3, y1 + 0.4, e), (x1 + 0.3, y1 + 0.4, e)], [],
                 [(0, 1, 2, 3), (3, 2, 5, 4)])
roof.materials.append(M_ROOF)
C_WORLD.objects.link(bpy.data.objects.new('Roof', roof))
gable = bpy.data.meshes.new('Gables')
gable.from_pydata([(x0, y0, e), (x0, ym, r), (x0, y1, e), (x1, y0, e), (x1, ym, r), (x1, y1, e)], [], [(0, 1, 2), (3, 5, 4)])
gable.materials.append(M_CLAD)
C_WORLD.objects.link(bpy.data.objects.new('Gables', gable))
# high strip windows along the facade (translucent polycarbonate look)
for i in range(int((x1 - x0) / 12)):
    wx = x0 + 6 + i * 12
    box(f'StripWin{i}', wx - 4, wx + 4, y0 - 0.06, y0 - 0.01, 7.6, 8.6, M_GLASS_DARK, C_WORLD)

# dock doors, seals, bumpers, lights, canopy
for n in range(1, dk['count'] + 1):
    x = bay_x(n); dw = dk['doorWidth'] / 2; dh = dk['doorHeight']
    box(f'Shutter{n}', x - dw, x + dw, y0 - 0.08, y0 - 0.02, 1.2, 1.2 + dh, M_SHUTTER, C_WORLD)
    box(f'SealL{n}', x - dw - 0.35, x - dw, y0 - 0.45, y0, 1.1, 1.2 + dh + 0.35, M_SEAL, C_WORLD)
    box(f'SealR{n}', x + dw, x + dw + 0.35, y0 - 0.45, y0, 1.1, 1.2 + dh + 0.35, M_SEAL, C_WORLD)
    box(f'SealT{n}', x - dw - 0.35, x + dw + 0.35, y0 - 0.6, y0, 1.2 + dh, 1.2 + dh + 0.5, M_SEAL, C_WORLD)
    for s in (-1, 1):
        box(f'Bumper{n}{s}', x + s * 1.1 - 0.15, x + s * 1.1 + 0.15, y0 - 0.32, y0 - 0.15, 0.75, 1.15, M_RUBBER, C_WORLD)
    box(f'DockLamp{n}', x + dw + 0.5, x + dw + 0.8, y0 - 0.5, y0 - 0.1, 5.0, 5.15, M_LAMP, C_WORLD)
cx0, cx1 = bay_x(dk['count']) - 3.5, bay_x(1) + 3.5
box('DockCanopy', cx0, cx1, y0 - 3.2, y0, 5.6, 5.85, M_STEEL, C_WORLD)

# ------------------------------------------------------------------ fence, gate, barrier, cabin
fy = -cp['fenceFrontZ']; fyb = -cp['fenceBackZ']
gl, gr = gx - gate['clearWidth'] / 2, gx + gate['clearWidth'] / 2
fh = cp['fenceHeight']
def fence_run(name, a, b):
    (ax, ay), (bx, by) = a, b
    L = math.hypot(bx - ax, by - ay)
    me = bpy.data.meshes.new(name)
    me.from_pydata([(ax, ay, 0), (bx, by, 0), (bx, by, fh), (ax, ay, fh)], [], [(0, 1, 2, 3)])
    me.materials.append(M_FENCE_MESH)
    C_WORLD.objects.link(bpy.data.objects.new(name, me))
    n = max(1, int(L / 3))
    for i in range(n + 1):
        t = i / n
        cylinder(f'{name}_post{i}', 0.04, fh + 0.1, (ax + (bx - ax) * t, ay + (by - ay) * t, (fh + 0.1) / 2), (0, 0, 0), M_GALV, C_WORLD, 8)
    for zr in (fh, 0.15):
        dirv = Vector((bx - ax, by - ay, 0)).normalized()
        o = cylinder(f'{name}_rail{zr}', 0.025, L, ((ax + bx) / 2, (ay + by) / 2, zr), (0, rad(90), math.atan2(dirv.y, dirv.x)), M_GALV, C_WORLD, 8)
        o.rotation_mode = 'ZYX'; o.rotation_euler = (0, rad(90), math.atan2(dirv.y, dirv.x))
fence_run('FenceFrontL', (cp['fenceLeftX'], fy), (gl, fy))
fence_run('FenceFrontR', (gr, fy), (cp['fenceRightX'], fy))
fence_run('FenceLeft', (cp['fenceLeftX'], fy), (cp['fenceLeftX'], fyb))
fence_run('FenceRight', (cp['fenceRightX'], fy), (cp['fenceRightX'], fyb))
for px in (gl, gr):
    box(f'GatePost{px}', px - 0.2, px + 0.2, fy - 0.2, fy + 0.2, 0, 2.8, M_CAB_ACCENT, C_WORLD)
# ONE boom barrier, closed (hero truck already inside); housing on the right post
box('BarrierHousing', gr + 0.25, gr + 0.65, fy - 0.9, fy - 0.5, 0, 1.15, M_CABIN, C_WORLD)
box('BoomArm', gr + 0.45 - gate['barrierArmLength'], gr + 0.45, fy - 0.75, fy - 0.65, 1.0, 1.1, M_BOOM, C_WORLD)
box('BoomRest', gl - 0.45, gl - 0.25, fy - 0.8, fy - 0.6, 0, 1.0, M_STEEL, C_WORLD)
sc_ = gate['securityCabin']; scx, scy = sc_['centreX'], -sc_['z']; sw, sh_, sd = sc_['size']
box('CabinBody', scx - sw / 2, scx + sw / 2, scy - sd / 2, scy + sd / 2, 0, sh_, M_CABIN, C_WORLD)
box('CabinRoof', scx - sw / 2 - 0.3, scx + sw / 2 + 0.3, scy - sd / 2 - 0.3, scy + sd / 2 + 0.3, sh_, sh_ + 0.18, M_CLAD_DARK, C_WORLD)
box('CabinWindow', scx - sw / 2 + 0.3, scx + sw / 2 - 0.3, scy - sd / 2 - 0.02, scy - sd / 2, 1.1, 2.1, M_WINDOW_LIT, C_WORLD)
box('CabinWindowS', scx - sw / 2 - 0.02, scx - sw / 2, scy - sd / 2 + 0.3, scy + sd / 2 - 0.3, 1.1, 2.1, M_WINDOW_LIT, C_WORLD)
# yard light poles along the inside of the front fence
for i, lx in enumerate([-200, -160, -120, -80, -45, -5]):
    cylinder(f'Pole{i}', 0.09, 10, (lx, fy + 3, 5), (0, 0, 0), M_GALV, C_WORLD, 12)
    box(f'PoleArm{i}', lx - 0.06, lx + 0.06, fy + 3, fy + 5.2, 9.8, 9.95, M_GALV, C_WORLD)
    box(f'PoleLamp{i}', lx - 0.3, lx + 0.3, fy + 4.6, fy + 5.4, 9.7, 9.85, M_LAMP, C_WORLD)

# ------------------------------------------------------------------ truck model (local: front at x=0, body towards -x, +y = left)
TW = T['width'] / 2
def tbox(name, a, b, c, d, e_, f, m, bevel=0.0):
    return box('Truck_' + name, a, b, c, d, e_, f, m, C_TRUCK, bevel)
tbox('CabBody', -2.3, 0.0, -TW, TW, 1.05, 3.35, M_CAB, 0.09)
tbox('RoofDeflector', -2.25, -0.7, -TW + 0.1, TW - 0.1, 3.35, 3.85, M_CAB_ACCENT, 0.12)
tbox('Windscreen', -0.06, 0.012, -TW + 0.12, TW - 0.12, 2.2, 3.15, M_GLASS_DARK)
for s in (-1, 1):
    yy = s * (TW + 0.006)
    tbox(f'SideWin{s}', -1.5, -0.35, min(yy, yy - s * 0.02), max(yy, yy - s * 0.02), 2.3, 3.1, M_GLASS_DARK)
    tbox(f'MirrorArm{s}', -0.25, -0.15, min(s * TW, s * (TW + 0.3)), max(s * TW, s * (TW + 0.3)), 2.9, 2.95, M_CHASSIS)
    tbox(f'Mirror{s}', -0.3, -0.1, min(s * (TW + 0.25), s * (TW + 0.38)), max(s * (TW + 0.25), s * (TW + 0.38)), 2.3, 3.0, M_CHASSIS)
    tbox(f'Headlight{s}', -0.02, 0.17, min(s * 0.7, s * 1.05), max(s * 0.7, s * 1.05), 0.68, 0.88, M_HEADLIGHT)
    tbox(f'FuelTank{s}', -4.4, -3.0, min(s * 0.55, s * 1.15), max(s * 0.55, s * 1.15), 0.55, 1.05, M_TANK, 0.12)
    tbox(f'RearFender{s}', -6.4, -4.1, min(s * 0.85, s * TW), max(s * 0.85, s * TW), 1.1, 1.2, M_CHASSIS)
    tbox(f'Tail{s}', -16.1, -16.02, min(s * 0.75, s * 1.15), max(s * 0.75, s * 1.15), 0.72, 0.9, M_TAIL)
    tbox(f'LandingLeg{s}', -6.8, -6.6, min(s * 0.9, s * 1.0), max(s * 0.9, s * 1.0), 0.25, 1.38, M_STEEL)
tbox('Grille', -0.03, 0.015, -0.85, 0.85, 1.2, 2.05, M_CHASSIS)
tbox('Bumper', -0.15, 0.18, -TW, TW, 0.5, 0.95, M_CHASSIS, 0.04)
tbox('TractorRails', -6.6, -0.3, -0.5, 0.5, 0.72, 1.05, M_CHASSIS)
tbox('TrailerRails', -16.0, -3.9, -0.55, 0.55, 1.05, 1.38, M_CHASSIS)
tbox('RearUnderride', -16.05, -15.9, -TW + 0.1, TW - 0.1, 0.45, 0.65, M_STEEL)
# 40 ft container (12.19 x 2.44 x 2.59) on the trailer
CX0, CX1 = -16.04, -3.85
tbox('Container', CX0, CX1, -1.22, 1.22, 1.4, 3.99, M_CONTAINER)
for zz in ((1.4, 1.55), (3.84, 3.99)):
    for s in (-1, 1):
        tbox(f'Rail{zz[0]}{s}', CX0, CX1, min(s * 1.22, s * 1.25), max(s * 1.22, s * 1.25), zz[0], zz[1], M_CONT_RAIL)
for xx in (CX0, CX1 - 0.15):
    for s in (-1, 1):
        tbox(f'Post{xx}{s}', xx, xx + 0.15, min(s * 1.12, s * 1.26), max(s * 1.12, s * 1.26), 1.4, 3.99, M_CONT_RAIL)
# wheels: tractor 6x4 (front + 2 rear axles, dual rear), trailer 3 axles dual
WR, WWID = 0.53, 0.3
def wheel(name, x, y):
    cylinder('Truck_Tyre' + name, WR, WWID, (x, y, WR), (rad(90), 0, 0), M_RUBBER, C_TRUCK, 28)
    cylinder('Truck_Rim' + name, WR * 0.58, WWID + 0.01, (x, y, WR), (rad(90), 0, 0), M_RIM, C_TRUCK, 20)
for s in (-1, 1):
    wheel(f'F{s}', -1.2, s * (TW - 0.2))
    for ax in (-4.7, -5.95, -12.6, -13.9, -15.2):
        wheel(f'{ax}o{s}', ax, s * (TW - 0.17))
        wheel(f'{ax}i{s}', ax, s * (TW - 0.5))

# Branding: ONLY on the container side walls.  BAAZ (big) / LOGISTICS / address
FONT_BIG = bpy.data.fonts.load('C:/Windows/Fonts/ariblk.ttf')
FONT_SMALL = bpy.data.fonts.load('C:/Windows/Fonts/arialbd.ttf')
def text_mesh(name, body, font, size, x, y, z, side, spacing=1.0):
    cu = bpy.data.curves.new(name, 'FONT')
    cu.body = body; cu.font = font; cu.size = size
    cu.align_x = 'CENTER'; cu.align_y = 'CENTER'; cu.extrude = 0.004; cu.space_character = spacing
    tmp = bpy.data.objects.new(name + '_tmp', cu); C_TRUCK.objects.link(tmp)
    tmp.location = (x, y, z)
    tmp.rotation_euler = (rad(90), 0, rad(180) if side > 0 else 0)
    bpy.context.view_layer.update()
    dg = bpy.context.evaluated_depsgraph_get()
    me = bpy.data.meshes.new_from_object(tmp.evaluated_get(dg))
    o = bpy.data.objects.new(name, me); o.matrix_world = tmp.matrix_world.copy()
    me.materials.clear(); me.materials.append(M_LETTER)
    C_TRUCK.objects.link(o); bpy.data.objects.remove(tmp, do_unlink=True)
mid = (CX0 + CX1) / 2
for s in (-1, 1):
    yy = s * 1.262
    text_mesh(f'TxtBAAZ{s}', 'BAAZ', FONT_BIG, 1.78, mid, yy, 3.12, s)
    text_mesh(f'TxtLOG{s}', 'LOGISTICS', FONT_SMALL, 0.6, mid, yy, 2.2, s, 1.35)
    text_mesh(f'TxtADDR{s}', '[PLACEHOLDER BUSINESS ADDRESS]', FONT_SMALL, 0.22, mid, yy, 1.74, s, 1.1)

# 13 trucks: 12 parked fleet + hero, all in their bays (final state). Same model, instanced.
for n in range(1, dk['count'] + 1):
    e_ = bpy.data.objects.new('HERO_bay7' if n == dk['reservedBay'] else f'T{n:02d}_bay{n}', None)
    e_.instance_type = 'COLLECTION'; e_.instance_collection = C_TRUCK
    front = B(bay_x(n), 0, W['warehouse']['frontZ'] + T['totalLength'])
    e_.location = front; e_.rotation_euler = (0, 0, rad(-90))    # cab faces the road
    C_WORLD.objects.link(e_)

# ------------------------------------------------------------------ trees (instanced prototypes)
LEAF = mat('Leaves', (0.1, 0.16, 0.05), 0.65)
_ln = LEAF.node_tree; _lp = _ln.nodes['Principled BSDF']
_oi = node(LEAF, 'ShaderNodeObjectInfo'); _lr = node(LEAF, 'ShaderNodeValToRGB')
_lr.color_ramp.elements[0].color = (0.035, 0.07, 0.02, 1); _lr.color_ramp.elements[1].color = (0.14, 0.17, 0.05, 1)
link(LEAF, _oi.outputs['Random'], _lr.inputs['Fac']); link(LEAF, _lr.outputs['Color'], _lp.inputs['Base Color'])
add_bump(LEAF, 9, 0.9, 'noise', coords='Object', distance=0.3)
_lp.inputs['Subsurface Weight'].default_value = 0.0
add_haze(LEAF)
BARK = mat('Bark', (0.09, 0.07, 0.055), 0.85); add_bump(BARK, 12, 0.5); add_haze(BARK)

def blob_tree(name, h, canopy, seed, n_blobs=7, trunk_frac=0.42, narrow=1.0):
    """Trunk + clustered displaced spheres = a believable broadleaf canopy at distance."""
    rnd = random.Random(seed)
    bm = bmesh.new()
    for i in range(n_blobs):
        r_ = canopy * (0.45 + rnd.random() * 0.25)
        c = Vector(((rnd.random() - 0.5) * canopy * 0.8 * narrow, (rnd.random() - 0.5) * canopy * 0.8 * narrow,
                    h * trunk_frac + r_ + rnd.random() * (h - h * trunk_frac - 2 * r_)))
        res = bmesh.ops.create_icosphere(bm, subdivisions=3, radius=r_)
        for v in res['verts']:
            v.co.x *= narrow; v.co.y *= narrow
            d = noise.noise(v.co * 0.35 + Vector((seed, i, 0)))
            v.co = v.co * (1 + 0.28 * d) + c
    leaves = obj_from_bm(name + '_leaves', bm, LEAF, C_PROTO)
    for p in leaves.data.polygons: p.use_smooth = True
    trunk = cylinder(name + '_trunk', h * 0.018 + 0.1, h * 0.75, (0, 0, h * 0.375), (0, 0, 0), BARK, C_PROTO, 10)
    return [leaves, trunk]

PROTOS = [
    blob_tree('PA', 18, 5.2, 1), blob_tree('PB', 22, 4.0, 2, 8, 0.5, 0.75), blob_tree('PC', 15, 5.5, 3, 6, 0.35),
    blob_tree('PD', 24, 3.4, 4, 9, 0.55, 0.6), blob_tree('PE', 16, 6.0, 5, 7, 0.3),
]
PROTO_H = [18, 22, 15, 24, 16]
SHRUB = blob_tree('PS', 2.6, 1.6, 9, 5, 0.05)

# camera (config coords) for frustum culling
cam = W['camera']; CXc, CYc, CZc = cam['position']
beta = rad(cam['lookAngleFromRoadDeg'])
Fx, Fz = -math.cos(beta), -math.sin(beta)
Rx, Rz = -Fz, Fx
half_h = math.atan(math.tan(rad(cam['verticalFovDeg'] / 2)) * cam['aspect'])
def visible(x, z, margin=rad(8)):
    dx, dz = x - CXc, z - CZc
    fwd = dx * Fx + dz * Fz
    if fwd < 1: return False
    return abs(math.atan2(dx * Rx + dz * Rz, fwd)) < half_h + margin

rnd = random.Random(7)
clr = cp['treeClearanceOutsideFence']
def tree_ok(x, z):
    if -9 < z < 11: return False                                     # road corridor + verges (config z)
    if cp['fenceLeftX'] - clr < x < cp['fenceRightX'] + clr and cp['fenceBackZ'] - clr < z < cp['fenceFrontZ'] + clr: return False
    if abs(x - gx) < 14 and z > cp['fenceFrontZ'] - 3 and z < 0: return False
    if math.hypot(x - CXc, z - CZc) < 22: return False              # clearing where the viewer stands
    return True

placed = 0
def place_tree(x, z, scale_h):
    global placed
    k = rnd.randrange(len(PROTOS))
    s = scale_h / PROTO_H[k]
    rot = rnd.random() * math.tau
    for part in PROTOS[k]:
        o = bpy.data.objects.new(f'tree{placed}_{part.name}', part.data)
        o.location = B(x, 0, z); o.scale = (s * (0.85 + rnd.random() * 0.3), s, s); o.rotation_euler = (0, 0, rot)
        C_TREES.objects.link(o)
    placed += 1

# near forest (dense) and far forest strip along the road to the horizon
for (xa, xb, za, zb, step) in [(-950, 260, -450, 180, 6.5), (-2700, -950, -320, 320, 10)]:
    x = xa
    while x < xb:
        z = za
        while z < zb:
            px_, pz_ = x + rnd.random() * step * 0.9, z + rnd.random() * step * 0.9
            keep = rnd.random()
            z += step
            if keep < 0.1 or not tree_ok(px_, pz_): continue
            dg = math.hypot(px_ - gx, pz_ - gate['z'])
            if dg < 34 and keep < 0.75: continue                          # sparse near the gate
            if not visible(px_, pz_): continue
            place_tree(px_, pz_, 12 + rnd.random() * 14)
        x += step
# undergrowth shrubs along the forest edges (road verges and outside the fence)
shrubs = 0
for _ in range(9000):
    x = rnd.uniform(-1200, 200); side = rnd.random()
    if side < 0.45: z = rnd.uniform(-14, -9)
    elif side < 0.75: z = rnd.uniform(11, 16)
    else: z = rnd.uniform(cp['fenceFrontZ'] + 1, cp['fenceFrontZ'] + 7)
    if not tree_ok(x, z) and not (side >= 0.75 and abs(x - gx) > 16 and not (cp['fenceLeftX'] < x < cp['fenceRightX'] and z < cp['fenceFrontZ'] + 1.5)):
        continue
    if not visible(x, z): continue
    s = 0.6 + rnd.random() * 1.0
    for part in SHRUB:
        o = bpy.data.objects.new(f'shrub{shrubs}_{part.name}', part.data)
        o.location = B(x, 0, z); o.scale = (s, s, s); o.rotation_euler = (0, 0, rnd.random() * math.tau)
        C_TREES.objects.link(o)
    shrubs += 1
print(f'[BAAZ] trees placed: {placed}, shrubs: {shrubs}')

# foreground grass (hair) on the verge around the viewer
fg = quad_strips('ForegroundVerge', [(-70, 25, -40, -shw - 0.3)], M_GRASS, C_WORLD, z=0.0)
M_BLADES = mat('GrassBlades', (0.09, 0.14, 0.04), 0.55)
fg.data.materials.append(M_BLADES)
ps_mod = fg.modifiers.new('grass', 'PARTICLE_SYSTEM')
pset = fg.particle_systems[0].settings
pset.type = 'HAIR'; pset.count = 60000 if MODE == 'final' else 8000
pset.hair_length = 0.28; pset.use_advanced_hair = True
pset.normal_factor = 0.3; pset.factor_random = 0.12; pset.length_random = 0.6
pset.child_type = 'INTERPOLATED'; pset.rendered_child_count = 12 if MODE == 'final' else 3; pset.child_radius = 0.25
pset.root_radius = 1.0; pset.tip_radius = 0.0; pset.radius_scale = 0.004
pset.material_slot = 'GrassBlades'
fg.particle_systems[0].seed = 3

# ------------------------------------------------------------------ sky + sun (golden hour)
wo = sc.world or bpy.data.worlds.new('World'); sc.world = wo
nt = wo.node_tree; nt.nodes.clear()
sky = nt.nodes.new('ShaderNodeTexSky'); sky.sky_type = 'MULTIPLE_SCATTERING'
SUN_ELEV = rad(6.0)
# Sample uses sun BEHIND the viewer's right shoulder (option B): warm light on facade + container sides.
sun_dir_cfg = Vector((0.55, 0.0, 0.835)).normalized()             # horizontal direction towards the sun (config coords)
sun_b = Vector((sun_dir_cfg.x, -sun_dir_cfg.z, 0)).normalized()  # Blender
sky.sun_elevation = SUN_ELEV
sky.sun_rotation = math.atan2(sun_b.x, sun_b.y)                   # Blender: rotation 0 = +Y, 90 deg = +X (measured)
sky.sun_disc = False
sky.air_density = 1.0; sky.aerosol_density = 1.6
bg = nt.nodes.new('ShaderNodeBackground'); bg.inputs['Strength'].default_value = 0.42
out = nt.nodes.new('ShaderNodeOutputWorld')
nt.links.new(sky.outputs['Color'], bg.inputs['Color']); nt.links.new(bg.outputs['Background'], out.inputs['Surface'])

sun = bpy.data.lights.new('Sun', 'SUN'); sun.energy = 3.2; sun.color = (1.0, 0.66, 0.38); sun.angle = rad(0.6)
so = bpy.data.objects.new('Sun', sun); C_WORLD.objects.link(so)
to_sun = Vector((sun_b.x * math.cos(SUN_ELEV), sun_b.y * math.cos(SUN_ELEV), math.sin(SUN_ELEV)))
so.rotation_euler = (-to_sun).to_track_quat('-Z', 'Y').to_euler()

# ------------------------------------------------------------------ fixed camera
cd = bpy.data.cameras.new('FixedCamera')
cd.sensor_fit = 'VERTICAL'; cd.sensor_height = 24.0
cd.lens = 24.0 / (2 * math.tan(rad(cam['verticalFovDeg'] / 2)))
cd.clip_end = 6000
co = bpy.data.objects.new('FixedCamera', cd); C_WORLD.objects.link(co); sc.camera = co
co.location = B(*cam['position'])
yaw = math.atan2(-(Fx), -Fz)   # Blender: rot X 90 looks +Y; rot Z = theta looks (-sin t, cos t); config F -> Blender (Fx, -Fz)
co.rotation_euler = (rad(90), 0, math.atan2(-Fx, -Fz))

# ------------------------------------------------------------------ render settings
sc.render.engine = 'CYCLES'
sc.cycles.device = 'CPU'
sc.cycles.use_denoising = True
sc.cycles.max_bounces = 6; sc.cycles.diffuse_bounces = 3; sc.cycles.glossy_bounces = 3; sc.cycles.transparent_max_bounces = 16
sc.cycles.use_adaptive_sampling = True
try:
    sc.view_settings.view_transform = 'AgX'
    sc.view_settings.look = 'AgX - Medium High Contrast'
except Exception as ex:
    print('[BAAZ] colour management fallback:', ex)
sc.view_settings.exposure = 0.0
if MODE == 'final':
    sc.render.resolution_x, sc.render.resolution_y = 1920, 1080; sc.cycles.samples = 160
else:
    sc.render.resolution_x, sc.render.resolution_y = 800, 450; sc.cycles.samples = 24
sc.render.resolution_percentage = 100
sc.render.image_settings.file_format = 'PNG'

out_name = 'final-sample-render.png' if MODE == 'final' else 'preview-render.png'
sc.render.filepath = os.path.join(HERE, out_name)
bpy.ops.render.render(write_still=True)
print('[BAAZ] wrote', sc.render.filepath)

# extra: zoomed inspection of the dock (SAME camera position, longer lens) - only an aid to inspect detail
if MODE in ('final', 'zoom'):
    target = B(bay_x(7), 2.0, W['warehouse']['frontZ'] + 9)
    d = (target - co.location).normalized()
    co.rotation_euler = d.to_track_quat('-Z', 'Y').to_euler()
    cd.lens = 110
    sc.render.filepath = os.path.join(HERE, 'final-sample-dock-zoom.png')
    bpy.ops.render.render(write_still=True)
    print('[BAAZ] wrote', sc.render.filepath)

if MODE == 'final':
    bpy.ops.wm.save_as_mainfile(filepath=os.path.join(HERE, 'final-sample-scene.blend'))
