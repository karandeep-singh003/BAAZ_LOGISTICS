# Builds the BAAZ fleet truck (cab-over 6x4 tractor + 40 ft skeletal trailer + 40 ft container)
# and exports public/models/truck.glb
#
#   blender -b --factory-startup --python tools/blender/build_truck.py
#
# Export layout (glTF is Y-up; here in Blender Z is up, +X is forward, +Y is the truck's LEFT side):
#   Tractor  (origin = tractor tandem-axle centre, on the ground)
#     Tractor_<Material>   static parts merged per material
#     Wheel_FL / Wheel_FR  front wheels (origin at wheel centre: steer about Z, spin about Y)
#     Axle_R1 / Axle_R2    rear drive axles (origin at axle centre, spin about Y)
#     Light_IndicatorL/R, Light_Head  (separate so the website can switch them)
#   Trailer  (origin = trailer tri-axle centre, on the ground)
#     Trailer_<Material>, Axle_T1..T3, Light_Brake, Light_Reverse, Light_Tail, Light_IndicatorRL/RR
# Measurements match src/sim/trajectory.ts (TRUCK constants).

import bpy, bmesh, math, os
from mathutils import Vector, Matrix

ROOT = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..'))
OUT = os.path.join(ROOT, 'public', 'models', 'truck.glb')
rad = math.radians

for o in list(bpy.data.objects):
    bpy.data.objects.remove(o, do_unlink=True)
for m in list(bpy.data.meshes):
    bpy.data.meshes.remove(m)
sc = bpy.context.scene

# ------------------------------------------------------------------ dimensions (metres)
WB = 4.1            # front axle -> tandem centre
FRONT = 1.25        # bumper -> front axle
KP = 0.4            # kingpin ahead of tandem centre
TL = 8.95           # kingpin -> trailer axle centre
TR_OVER = 2.14      # trailer axle centre -> container rear
CF_AHEAD = 1.1      # container front ahead of kingpin
WR = 0.53           # wheel radius
TW = 1.25           # half width
X_FRONT = WB + FRONT          # bumper x in tractor space (5.35)
CAB_BACK = X_FRONT - 2.3      # 3.05

# ------------------------------------------------------------------ materials
def mat(name, color, rough, metal=0.0, coat=0.0, emit=None, emit_strength=0.0, alpha=1.0, transmission=0.0):
    m = bpy.data.materials.get(name) or bpy.data.materials.new(name)
    m.use_nodes = True
    p = m.node_tree.nodes['Principled BSDF']
    p.inputs['Base Color'].default_value = (*color, 1)
    p.inputs['Roughness'].default_value = rough
    p.inputs['Metallic'].default_value = metal
    p.inputs['Coat Weight'].default_value = coat
    p.inputs['Coat Roughness'].default_value = 0.05
    if emit:
        p.inputs['Emission Color'].default_value = (*emit, 1)
        p.inputs['Emission Strength'].default_value = emit_strength
    if alpha < 1:
        p.inputs['Alpha'].default_value = alpha
    if transmission:
        p.inputs['Transmission Weight'].default_value = transmission
    return m

M = {
    'CabPaint': mat('CabPaint', (0.80, 0.81, 0.83), 0.18, 0.0, 1.0),
    'CabAccent': mat('CabAccent', (0.012, 0.075, 0.27), 0.25, 0.1, 1.0),
    'Glass': mat('Glass', (0.012, 0.016, 0.02), 0.02, 0.0, 0.0),
    'Black': mat('Black', (0.018, 0.018, 0.02), 0.55),
    'Chassis': mat('Chassis', (0.025, 0.025, 0.025), 0.5, 0.3),
    'Rubber': mat('Rubber', (0.016, 0.016, 0.017), 0.82),
    'Rim': mat('Rim', (0.62, 0.63, 0.65), 0.28, 1.0),
    'Chrome': mat('Chrome', (0.85, 0.86, 0.88), 0.06, 1.0),
    'Steel': mat('Steel', (0.36, 0.37, 0.38), 0.4, 0.85),
    'Tank': mat('Tank', (0.76, 0.77, 0.79), 0.22, 1.0),
    'ContainerPaint': mat('ContainerPaint', (0.012, 0.075, 0.27), 0.4, 0.3, 0.35),
    'ContainerRail': mat('ContainerRail', (0.008, 0.05, 0.19), 0.45, 0.35),
    'Reflector': mat('Reflector', (0.8, 0.05, 0.03), 0.3),
    'ReflectorW': mat('ReflectorW', (0.85, 0.85, 0.85), 0.3),
    'LensClear': mat('LensClear', (0.75, 0.77, 0.8), 0.05, 0.0, 0.0),
    # light materials are driven by the website (emissive intensity)
    'HeadlightLamp': mat('HeadlightLamp', (0.9, 0.9, 0.88), 0.05, emit=(1.0, 0.95, 0.85), emit_strength=0.0),
    'IndicatorLamp': mat('IndicatorLamp', (0.6, 0.3, 0.02), 0.1, emit=(1.0, 0.45, 0.0), emit_strength=0.0),
    'BrakeLamp': mat('BrakeLamp', (0.45, 0.01, 0.01), 0.1, emit=(1.0, 0.02, 0.01), emit_strength=0.0),
    'TailLamp': mat('TailLamp', (0.35, 0.01, 0.01), 0.1, emit=(1.0, 0.03, 0.02), emit_strength=0.0),
    'ReverseLamp': mat('ReverseLamp', (0.8, 0.8, 0.8), 0.1, emit=(1.0, 1.0, 0.95), emit_strength=0.0),
}

# ------------------------------------------------------------------ geometry helpers
COL = bpy.data.collections.new('Truck'); sc.collection.children.link(COL)

def new_obj(name, bm, material):
    me = bpy.data.meshes.new(name)
    bm.to_mesh(me); bm.free()
    me.materials.append(M[material])
    o = bpy.data.objects.new(name, me)
    COL.objects.link(o)
    return o

def box(name, x0, x1, y0, y1, z0, z1, material, bevel=0.0, seg=2, shape=None):
    bm = bmesh.new()
    bmesh.ops.create_cube(bm, size=1.0)
    for v in bm.verts:
        v.co.x = x0 + (v.co.x + 0.5) * (x1 - x0)
        v.co.y = y0 + (v.co.y + 0.5) * (y1 - y0)
        v.co.z = z0 + (v.co.z + 0.5) * (z1 - z0)
    if shape:
        shape(bm)
    if bevel > 0:
        bmesh.ops.bevel(bm, geom=bm.edges[:], offset=bevel, segments=seg, affect='EDGES', profile=0.5, clamp_overlap=True)
    return new_obj(name, bm, material)

def cyl(name, r, depth, loc, axis, material, segs=24, r2=None):
    """Cylinder along 'x', 'y' or 'z'."""
    bm = bmesh.new()
    bmesh.ops.create_cone(bm, cap_ends=True, segments=segs, radius1=r, radius2=r if r2 is None else r2, depth=depth)
    rot = {'x': Matrix.Rotation(rad(90), 4, 'Y'), 'y': Matrix.Rotation(rad(90), 4, 'X'), 'z': Matrix.Identity(4)}[axis]
    bmesh.ops.transform(bm, matrix=Matrix.Translation(Vector(loc)) @ rot, verts=bm.verts)
    o = new_obj(name, bm, material)
    for p in o.data.polygons:
        p.use_smooth = True
    return o

def lathe(name, profile, segs, material, center, flip=False, tread=False):
    """Revolve (radius, y) profile points around the Y axis. Returns object with origin at 'center'."""
    bm = bmesh.new()
    rings = []
    for i in range(segs):
        a = 2 * math.pi * i / segs
        ring = []
        for j, (r, y) in enumerate(profile):
            rr = r
            if tread and r > 0.52 and (i // 2) % 2 == 0 and 2 < j < len(profile) - 3:
                rr = r - 0.008       # simple block tread pattern
            yy = -y if flip else y
            ring.append(bm.verts.new((rr * math.cos(a), yy, rr * math.sin(a))))
        rings.append(ring)
    for i in range(segs):
        a, b = rings[i], rings[(i + 1) % segs]
        for j in range(len(profile) - 1):
            f = (a[j], b[j], b[j + 1], a[j + 1]) if not flip else (a[j], a[j + 1], b[j + 1], b[j])
            bm.faces.new(f)
    bmesh.ops.recalc_face_normals(bm, faces=bm.faces[:])
    bmesh.ops.translate(bm, vec=Vector(center), verts=bm.verts)
    o = new_obj(name, bm, material)
    for p in o.data.polygons:
        p.use_smooth = True
    return o

TYRE = [(0.30, -0.13), (0.36, -0.152), (0.45, -0.158), (0.505, -0.14), (0.528, -0.11), (0.53, -0.07), (0.515, -0.064), (0.515, -0.042),
        (0.53, -0.036), (0.53, 0.036), (0.515, 0.042), (0.515, 0.064), (0.53, 0.07), (0.528, 0.11), (0.505, 0.14), (0.45, 0.158), (0.36, 0.152), (0.30, 0.13)]
RIM = [(0.30, 0.125), (0.285, 0.13), (0.24, 0.07), (0.13, 0.065), (0.11, 0.11), (0.06, 0.115), (0.0, 0.115)]
RIM_BACK = [(0.0, -0.11), (0.2, -0.11), (0.29, -0.12), (0.30, -0.125), (0.30, 0.125)]

def wheel(prefix, x, y, outward):
    """One tyre + rim with its face pointing outward (+1 = towards +Y / left)."""
    parts = []
    c = (x, y, WR)
    parts.append(lathe(prefix + '_tyre', TYRE, 96, 'Rubber', c, flip=outward < 0, tread=True))
    parts.append(lathe(prefix + '_rim', RIM, 40, 'Rim', c, flip=outward < 0))
    parts.append(lathe(prefix + '_rimb', RIM_BACK, 40, 'Rim', c, flip=outward < 0))
    for k in range(10):     # wheel nuts
        a = 2 * math.pi * k / 10
        parts.append(cyl(f'{prefix}_nut{k}', 0.018, 0.04, (x + 0.165 * math.cos(a), y + outward * 0.125, WR + 0.165 * math.sin(a)), 'y', 'Chrome', 6))
    parts.append(cyl(prefix + '_cap', 0.07, 0.05, (x, y + outward * 0.13, WR), 'y', 'Chrome', 20))
    return parts

def join(objs, name, origin):
    """Join objects into one mesh named 'name' and put its origin at 'origin'."""
    objs = [o for o in objs if o is not None]
    bpy.ops.object.select_all(action='DESELECT')
    for o in objs:
        o.select_set(True)
    bpy.context.view_layer.objects.active = objs[0]
    if len(objs) > 1:
        bpy.ops.object.join()
    o = bpy.context.view_layer.objects.active
    o.name = name; o.data.name = name
    off = Vector(origin)
    o.data.transform(Matrix.Translation(-off))
    o.location = off
    return o

# ================================================================== TRACTOR (tandem centre = origin)
T = []   # static tractor parts
def cab_shape(bm):
    # slope the windscreen: pull the top front edge back
    for v in bm.verts:
        if v.co.x > X_FRONT - 0.01 and v.co.z > 3.3:
            v.co.x -= 0.2
T.append(box('cab', CAB_BACK, X_FRONT, -TW, TW, 1.12, 3.38, 'CabPaint', bevel=0.11, seg=3, shape=cab_shape))
def front_x(z):  # front face x at height z (after the slope)
    return X_FRONT - 0.2 * (z - 1.12) / (3.38 - 1.12)
# roof air deflector (wedge)
def deflector_shape(bm):
    for v in bm.verts:
        if v.co.x > 4.5 and v.co.z > 3.5:
            v.co.x -= 1.0
T.append(box('deflector', CAB_BACK + 0.15, 5.05, -TW + 0.12, TW - 0.12, 3.36, 3.98, 'CabAccent', bevel=0.08, seg=3, shape=deflector_shape))
# side extenders behind cab doors
for s in (-1, 1):
    T.append(box(f'sideext{s}', CAB_BACK - 0.35, CAB_BACK + 0.02, min(s * (TW - 0.02), s * (TW + 0.02)), max(s * (TW - 0.02), s * (TW + 0.02)), 1.4, 3.3, 'CabAccent', bevel=0.01))
# accent stripe along cab sides
for s in (-1, 1):
    T.append(box(f'stripe{s}', CAB_BACK + 0.05, X_FRONT - 0.1, min(s * TW, s * (TW + 0.012)), max(s * TW, s * (TW + 0.012)), 1.55, 1.75, 'CabAccent'))
# windscreen (on the sloped face)
def windscreen():
    bm = bmesh.new()
    z0, z1, w = 2.2, 3.2, 1.08
    vs = [bm.verts.new((front_x(z0) + 0.012, -w, z0)), bm.verts.new((front_x(z0) + 0.012, w, z0)),
          bm.verts.new((front_x(z1) + 0.012, w - 0.05, z1)), bm.verts.new((front_x(z1) + 0.012, -w + 0.05, z1))]
    bm.faces.new(vs)
    bmesh.ops.solidify(bm, geom=bm.faces[:], thickness=0.01)
    return new_obj('windscreen', bm, 'Glass')
T.append(windscreen())
# windscreen surround (black rubber frame) - reads much more like a real cab than bare glass on paint
for (za, zb) in ((2.14, 2.2), (3.2, 3.26)):
    T.append(box(f'wsframe{za}', front_x(za) - 0.01, front_x(za) + 0.025, -1.12, 1.12, za, zb, 'Black'))
for s in (-1, 1):
    def pillar_shape(bm, s=s):
        for v in bm.verts:
            v.co.x = front_x(v.co.z) + (0.025 if v.co.x > front_x(v.co.z) - 0.02 else -0.01)
    T.append(box(f'wspillar{s}', X_FRONT - 0.3, X_FRONT, min(s * 1.08, s * 1.17), max(s * 1.08, s * 1.17), 2.14, 3.26, 'Black', shape=pillar_shape))
# corner air deflectors (wrap round the front corners)
for s in (-1, 1):
    T.append(box(f'cornerdefl{s}', X_FRONT - 0.42, X_FRONT - 0.18, min(s * (TW - 0.02), s * (TW + 0.03)), max(s * (TW - 0.02), s * (TW + 0.03)), 2.15, 3.25, 'CabAccent', bevel=0.015))
# black side-window frames
for s in (-1, 1):
    y = s * (TW + 0.002)
    T.append(box(f'swframe{s}', 4.0, 5.05, min(y, y + s * 0.004), max(y, y + s * 0.004), 2.25, 3.15, 'Black'))
# roof air horns (chrome trumpets) + roof marker bar
for s in (-1, 1):
    T.append(cyl(f'horn{s}', 0.035, 0.55, (4.55, s * 0.32, 3.47), 'x', 'Chrome', 12, r2=0.06))
T.append(box('hornbase', 4.25, 4.45, -0.42, 0.42, 3.37, 3.42, 'Chrome'))
# lower front valance + fog lamps in the bumper
T.append(box('valance', X_FRONT - 0.12, X_FRONT + 0.06, -TW + 0.1, TW - 0.1, 0.98, 1.14, 'Black', bevel=0.02))
for s in (-1, 1):
    T.append(box(f'fog{s}', X_FRONT + 0.115, X_FRONT + 0.13, min(s * 0.35, s * 0.55), max(s * 0.35, s * 0.55), 0.56, 0.64, 'LensClear', bevel=0.01))
# number plate (front, plain white - no invented text)
T.append(box('fplate', X_FRONT + 0.12, X_FRONT + 0.135, -0.26, 0.26, 0.58, 0.72, 'ReflectorW'))
# centre pillar trim + wipers
T.append(box('wiperL', front_x(2.25) - 0.0, front_x(2.25) + 0.03, -0.9, -0.1, 2.23, 2.26, 'Black'))
T.append(box('wiperR', front_x(2.25) - 0.0, front_x(2.25) + 0.03, 0.1, 0.9, 2.23, 2.26, 'Black'))
# sun visor
T.append(box('visor', front_x(3.3) - 0.2, front_x(3.3) + 0.18, -TW + 0.05, TW - 0.05, 3.32, 3.4, 'CabAccent', bevel=0.02))
# side windows + door seams + handles + steps
for s in (-1, 1):
    y = s * (TW + 0.004)
    T.append(box(f'sidewin{s}', 4.05, 5.0, min(y, y + s * 0.006), max(y, y + s * 0.006), 2.3, 3.1, 'Glass'))
    T.append(box(f'doorseamA{s}', 3.95, 3.965, min(y, y + s * 0.006), max(y, y + s * 0.006), 1.2, 3.2, 'Black'))
    T.append(box(f'doorseamB{s}', 3.95, 5.15, min(y, y + s * 0.006), max(y, y + s * 0.006), 1.2, 1.215, 'Black'))
    T.append(box(f'handle{s}', 4.1, 4.3, min(y, y + s * 0.03), max(y, y + s * 0.03), 2.05, 2.09, 'Chrome'))
    T.append(box(f'step1{s}', 4.15, 4.75, min(s * (TW - 0.25), s * (TW - 0.02)), max(s * (TW - 0.25), s * (TW - 0.02)), 0.78, 0.83, 'Steel'))
    T.append(box(f'step2{s}', 4.15, 4.75, min(s * (TW - 0.25), s * (TW - 0.02)), max(s * (TW - 0.25), s * (TW - 0.02)), 0.45, 0.5, 'Steel'))
    # big west-coast mirrors on arms
    T.append(cyl(f'mirrorarm{s}', 0.018, 0.42, (5.05, s * (TW + 0.2), 2.85), 'y', 'Black', 8))
    T.append(box(f'mirror{s}', 4.98, 5.1, min(s * (TW + 0.36), s * (TW + 0.5)), max(s * (TW + 0.36), s * (TW + 0.5)), 2.2, 2.95, 'Black', bevel=0.02))
    T.append(box(f'mirrorglass{s}', 4.965, 4.98, min(s * (TW + 0.38), s * (TW + 0.48)), max(s * (TW + 0.38), s * (TW + 0.48)), 2.24, 2.91, 'Chrome'))
    # wheel arch trims (front wheel sits under the cab)
    T.append(box(f'arch{s}', WB - 0.62, WB + 0.62, min(s * (TW - 0.3), s * (TW + 0.01)), max(s * (TW - 0.3), s * (TW + 0.01)), 1.08, 1.16, 'Black'))
# grille with slats
T.append(box('grille', front_x(1.3) - 0.03, front_x(1.3) + 0.02, -0.82, 0.82, 1.28, 2.05, 'Black', bevel=0.01))
for k in range(6):
    z = 1.36 + k * 0.12
    T.append(box(f'slat{k}', front_x(z) + 0.01, front_x(z) + 0.035, -0.78, 0.78, z, z + 0.035, 'Steel'))
# bumper
T.append(box('bumper', X_FRONT - 0.18, X_FRONT + 0.12, -TW, TW, 0.48, 0.98, 'Black', bevel=0.04, seg=3))
T.append(box('bumperstrip', X_FRONT + 0.115, X_FRONT + 0.13, -TW + 0.1, TW - 0.1, 0.86, 0.9, 'Chrome'))
# headlight housings (lenses are separate light parts)
for s in (-1, 1):
    T.append(box(f'hlhouse{s}', X_FRONT + 0.05, X_FRONT + 0.125, min(s * 0.62, s * 1.12), max(s * 0.62, s * 1.12), 0.66, 0.9, 'Chrome', bevel=0.01))
# chassis rails, fifth wheel, tanks, battery box, exhaust, fenders, mud flaps
for s in (-1, 1):
    T.append(box(f'rail{s}', -1.25, X_FRONT - 0.3, min(s * 0.38, s * 0.5), max(s * 0.38, s * 0.5), 0.74, 1.04, 'Chassis'))
T.append(box('fifthwheel', KP - 0.75, KP + 0.75, -0.75, 0.75, 1.04, 1.18, 'Chassis', bevel=0.02))
T.append(cyl('fueltank', 0.3, 1.35, (2.2, 0.98, 0.78), 'x', 'Tank', 32))
T.append(cyl('fueltankcap', 0.06, 0.06, (2.6, 0.98, 1.1), 'z', 'Black', 12))
T.append(box('batterybox', 1.7, 2.6, -1.22, -0.55, 0.52, 1.02, 'Chassis', bevel=0.02))
T.append(cyl('airtank', 0.13, 1.0, (2.15, -0.9, 0.45), 'x', 'Steel', 16))
T.append(cyl('exhaust', 0.075, 3.0, (CAB_BACK - 0.25, -0.98, 2.45), 'z', 'Chrome', 16))
T.append(cyl('exhaustshield', 0.09, 0.8, (CAB_BACK - 0.25, -0.98, 2.4), 'z', 'Steel', 16))
for s in (-1, 1):
    T.append(box(f'fender{s}', -1.25, 1.25, min(s * 0.88, s * TW), max(s * 0.88, s * TW), 1.12, 1.2, 'Black', bevel=0.02))
    T.append(box(f'mudflap{s}', -1.3, -1.27, min(s * 0.85, s * TW), max(s * 0.85, s * TW), 0.3, 1.12, 'Black'))
# light lenses on the tractor (website switches these)
LIGHTS_TRACTOR = []
for s in (-1, 1):
    LIGHTS_TRACTOR.append(('Light_Head', box(f'headlamp{s}', X_FRONT + 0.11, X_FRONT + 0.135, min(s * 0.66, s * 1.0), max(s * 0.66, s * 1.0), 0.7, 0.86, 'HeadlightLamp', bevel=0.01)))
    LIGHTS_TRACTOR.append(('Light_IndicatorL' if s > 0 else 'Light_IndicatorR', box(f'indf{s}', X_FRONT + 0.11, X_FRONT + 0.135, min(s * 1.02, s * 1.11), max(s * 1.02, s * 1.11), 0.7, 0.86, 'IndicatorLamp')))
    LIGHTS_TRACTOR.append(('Light_IndicatorL' if s > 0 else 'Light_IndicatorR', box(f'indside{s}', 4.6, 4.75, min(s * TW, s * (TW + 0.015)), max(s * TW, s * (TW + 0.015)), 1.3, 1.38, 'IndicatorLamp')))
    LIGHTS_TRACTOR.append(('Light_Marker', box(f'marker{s}', CAB_BACK + 0.3, CAB_BACK + 0.42, min(s * (TW - 0.3), s * (TW - 0.16)), max(s * (TW - 0.3), s * (TW - 0.16)), 3.95, 3.99, 'IndicatorLamp')))

# wheels
FL = wheel('FL', WB, TW - 0.2, +1)
FR = wheel('FR', WB, -(TW - 0.2), -1)
def dual_axle(prefix, x):
    parts = []
    for s in (-1, 1):
        parts += wheel(f'{prefix}o{s}', x, s * (TW - 0.17), s)
        parts += wheel(f'{prefix}i{s}', x, s * (TW - 0.5), s)
    parts.append(cyl(prefix + '_axle', 0.07, 2.0, (x, 0, WR), 'y', 'Chassis', 12))
    parts.append(cyl(prefix + '_diff', 0.2, 0.35, (x, 0, WR), 'y', 'Chassis', 16))
    return parts
R1 = dual_axle('R1', 0.65)
R2 = dual_axle('R2', -0.65)
FAX = [cyl('frontbeam', 0.06, 1.7, (WB, 0, WR), 'y', 'Chassis', 10)]

# ================================================================== TRAILER (tri-axle centre = origin)
TT = []
KPX = TL                       # kingpin x in trailer space (8.95)
CFX = KPX + CF_AHEAD           # container front (10.05)
CRX = -TR_OVER                 # container rear (-2.14)
CB = 1.40                      # container base height
CH = 2.59                      # container height
CW = 1.22                      # container half width
# skeletal chassis
for s in (-1, 1):
    TT.append(box(f'tbeam{s}', CRX + 0.05, CFX - 0.2, min(s * 0.45, s * 0.58), max(s * 0.45, s * 0.58), 1.0, 1.36, 'Chassis'))
for k in range(12):
    x = CRX + 0.4 + k * (CFX - CRX - 0.8) / 11
    TT.append(box(f'tcross{k}', x - 0.06, x + 0.06, -1.18, 1.18, 1.24, 1.36, 'Chassis'))
TT.append(box('gooseneck', KPX - 0.9, CFX - 0.05, -0.9, 0.9, 1.18, 1.38, 'Chassis'))
TT.append(cyl('kingpinplate', 0.25, 0.04, (KPX, 0, 1.17), 'z', 'Steel', 16))
# landing gear
for s in (-1, 1):
    TT.append(box(f'leg{s}', 7.0, 7.16, min(s * 0.82, s * 0.96), max(s * 0.82, s * 0.96), 0.22, 1.25, 'Steel'))
    TT.append(box(f'foot{s}', 6.93, 7.23, min(s * 0.78, s * 1.0), max(s * 0.78, s * 1.0), 0.17, 0.24, 'Steel'))
TT.append(cyl('legbrace', 0.03, 1.8, (7.08, 0, 0.75), 'y', 'Steel', 8))
# side underrun guards, mudguards, mud flaps
for s in (-1, 1):
    TT.append(box(f'sideguard{s}', 2.3, 6.6, min(s * (TW - 0.06), s * (TW - 0.02)), max(s * (TW - 0.06), s * (TW - 0.02)), 0.55, 0.72, 'Steel'))
    TT.append(box(f'tmudguard{s}', -1.95, 1.95, min(s * 0.85, s * TW), max(s * 0.85, s * TW), 1.12, 1.2, 'Black', bevel=0.02))
    TT.append(box(f'tmudflap{s}', -2.03, -2.0, min(s * 0.85, s * TW), max(s * 0.85, s * TW), 0.3, 1.12, 'Black'))
# rear underride bar with red/white reflective tape
TT.append(box('rearbar', CRX - 0.08, CRX + 0.02, -TW + 0.05, TW - 0.05, 0.42, 0.66, 'Steel'))
for k in range(10):
    y0 = -TW + 0.05 + k * (2 * TW - 0.1) / 10
    TT.append(box(f'tape{k}', CRX - 0.085, CRX - 0.075, y0, y0 + (2 * TW - 0.1) / 10, 0.46, 0.62, 'Reflector' if k % 2 == 0 else 'ReflectorW'))
TT.append(box('lightbar', CRX - 0.05, CRX + 0.05, -TW + 0.02, TW - 0.02, 0.7, 0.98, 'Black'))
TT.append(box('plate', CRX - 0.07, CRX - 0.05, -0.28, 0.28, 0.72, 0.95, 'ReflectorW'))

# ---- 40 ft container with real corrugation
def corrugated_side(name, s):
    """Trapezoidal side corrugation (pitch 0.278 m, depth 36 mm) between the corner posts."""
    bm = bmesh.new()
    x0, x1 = CRX + 0.16, CFX - 0.16
    pitch, depth = 0.278, 0.036
    n = int((x1 - x0) / pitch)
    xs, ys = [], []
    for i in range(n):
        b = x0 + i * pitch
        for f, d in ((0.0, 0), (0.18, 0), (0.32, 1), (0.68, 1), (0.82, 0)):
            xs.append(b + f * pitch); ys.append(d)
    xs.append(x1); ys.append(0)
    z0, z1 = CB + 0.12, CB + CH - 0.12
    bottom = [bm.verts.new((x, s * (CW - 0.03 + depth * d), z0)) for x, d in zip(xs, ys)]
    top = [bm.verts.new((x, s * (CW - 0.03 + depth * d), z1)) for x, d in zip(xs, ys)]
    for i in range(len(xs) - 1):
        f = (bottom[i], bottom[i + 1], top[i + 1], top[i]) if s > 0 else (bottom[i], top[i], top[i + 1], bottom[i + 1])
        bm.faces.new(f)
    return new_obj(name, bm, 'ContainerPaint')
for s in (-1, 1):
    TT.append(corrugated_side(f'cside{s}', s))
    # top + bottom side rails
    TT.append(box(f'ctoprail{s}', CRX, CFX, min(s * (CW - 0.06), s * (CW + 0.01)), max(s * (CW - 0.06), s * (CW + 0.01)), CB + CH - 0.13, CB + CH, 'ContainerRail'))
    TT.append(box(f'cbotrail{s}', CRX, CFX, min(s * (CW - 0.06), s * (CW + 0.02)), max(s * (CW - 0.06), s * (CW + 0.02)), CB, CB + 0.14, 'ContainerRail'))
# inner box (closes the container behind the corrugation)
TT.append(box('cinner', CRX + 0.05, CFX - 0.05, -CW + 0.04, CW - 0.04, CB + 0.05, CB + CH - 0.02, 'ContainerPaint'))
# roof with shallow dents
TT.append(box('croof', CRX + 0.02, CFX - 0.02, -CW + 0.02, CW - 0.02, CB + CH - 0.03, CB + CH + 0.005, 'ContainerPaint'))
# corner posts + castings
for xx in (CRX, CFX - 0.16):
    for s in (-1, 1):
        TT.append(box(f'cpost{xx}{s}', xx, xx + 0.16, min(s * (CW - 0.14), s * (CW + 0.015)), max(s * (CW - 0.14), s * (CW + 0.015)), CB, CB + CH, 'ContainerRail'))
        for zz in (CB, CB + CH - 0.12):
            TT.append(box(f'ccast{xx}{s}{zz}', xx - 0.005, xx + 0.17, min(s * (CW - 0.16), s * (CW + 0.02)), max(s * (CW - 0.16), s * (CW + 0.02)), zz, zz + 0.12, 'Chassis'))
# front end wall corrugation (vertical ribs)
for k in range(8):
    y = -CW + 0.2 + k * (2 * CW - 0.4) / 7
    TT.append(box(f'cfrontrib{k}', CFX - 0.02, CFX + 0.015, y - 0.07, y + 0.07, CB + 0.14, CB + CH - 0.14, 'ContainerPaint'))
# rear doors: panels, vertical corrugation, lock rods, handles, hinges
TT.append(box('cdoors', CRX - 0.03, CRX + 0.02, -CW + 0.14, CW - 0.14, CB + 0.14, CB + CH - 0.14, 'ContainerPaint'))
TT.append(box('cdoorgap', CRX - 0.035, CRX - 0.025, -0.006, 0.006, CB + 0.14, CB + CH - 0.14, 'Black'))
for k in range(10):
    y = -CW + 0.25 + k * (2 * CW - 0.5) / 9
    TT.append(box(f'cdoorrib{k}', CRX - 0.05, CRX - 0.02, y - 0.045, y + 0.045, CB + 0.2, CB + CH - 0.2, 'ContainerPaint'))
for y in (-0.85, -0.3, 0.3, 0.85):
    TT.append(cyl(f'lockrod{y}', 0.018, CH - 0.15, (CRX - 0.07, y, CB + CH / 2), 'z', 'Steel', 8))
    TT.append(box(f'lockhandle{y}', CRX - 0.1, CRX - 0.07, y - 0.02 + (0.12 if y > 0 else -0.12), y + 0.02 + (0.12 if y > 0 else -0.12), CB + 1.05, CB + 1.1, 'Steel'))
    TT.append(box(f'lockhandleb{y}', CRX - 0.1, CRX - 0.07, min(y, y + (0.12 if y > 0 else -0.12)), max(y, y + (0.12 if y > 0 else -0.12)), CB + 1.05, CB + 1.1, 'Steel'))
for s in (-1, 1):
    for zz in (CB + 0.45, CB + 1.3, CB + 2.15):
        TT.append(box(f'hinge{s}{zz}', CRX - 0.06, CRX - 0.01, min(s * (CW - 0.16), s * (CW - 0.06)), max(s * (CW - 0.16), s * (CW - 0.06)), zz, zz + 0.1, 'Steel'))
# trailer axles
T1 = dual_axle('T1', 1.3)
T2 = dual_axle('T2', 0.0)
T3 = dual_axle('T3', -1.3)
# rear light lenses (switched by the website)
LIGHTS_TRAILER = []
for s in (-1, 1):
    y = s * (TW - 0.2)
    LIGHTS_TRAILER.append(('Light_Tail', box(f'tail{s}', CRX - 0.075, CRX - 0.05, min(y, y - s * 0.16), max(y, y - s * 0.16), 0.84, 0.95, 'TailLamp')))
    LIGHTS_TRAILER.append(('Light_Brake', box(f'brake{s}', CRX - 0.075, CRX - 0.05, min(y - s * 0.17, y - s * 0.33), max(y - s * 0.17, y - s * 0.33), 0.84, 0.95, 'BrakeLamp')))
    LIGHTS_TRAILER.append(('Light_IndicatorRL' if s > 0 else 'Light_IndicatorRR', box(f'indr{s}', CRX - 0.075, CRX - 0.05, min(y, y - s * 0.16), max(y, y - s * 0.16), 0.72, 0.82, 'IndicatorLamp')))
    LIGHTS_TRAILER.append(('Light_Reverse', box(f'rev{s}', CRX - 0.075, CRX - 0.05, min(y - s * 0.17, y - s * 0.33), max(y - s * 0.17, y - s * 0.33), 0.72, 0.82, 'ReverseLamp')))
    # side marker lamps along the container bottom rail
    for k in range(4):
        x = CRX + 1.0 + k * 3.2
        LIGHTS_TRAILER.append(('Light_Marker', box(f'tmark{s}{k}', x, x + 0.1, min(s * (CW + 0.02), s * (CW + 0.04)), max(s * (CW + 0.02), s * (CW + 0.04)), CB + 0.03, CB + 0.09, 'IndicatorLamp')))

# ================================================================== assemble hierarchy
def group_by_material(objs, prefix):
    by = {}
    for o in objs:
        by.setdefault(o.data.materials[0].name, []).append(o)
    return [join(v, f'{prefix}_{k}', (0, 0, 0)) for k, v in by.items()]

def merge_lights(pairs, prefix):
    by = {}
    for name, o in pairs:
        by.setdefault(name, []).append(o)
    return [join(v, name, (0, 0, 0)) for name, v in by.items()]

tractor = bpy.data.objects.new('Tractor', None); COL.objects.link(tractor)
trailer = bpy.data.objects.new('Trailer', None); COL.objects.link(trailer)
tractor_children = group_by_material(T + FAX, 'Tractor')
tractor_children += merge_lights(LIGHTS_TRACTOR, 'Tractor')
tractor_children.append(join(FL, 'Wheel_FL', (WB, TW - 0.2, WR)))
tractor_children.append(join(FR, 'Wheel_FR', (WB, -(TW - 0.2), WR)))
tractor_children.append(join(R1, 'Axle_R1', (0.65, 0, WR)))
tractor_children.append(join(R2, 'Axle_R2', (-0.65, 0, WR)))
trailer_children = group_by_material(TT, 'Trailer')
trailer_children += merge_lights(LIGHTS_TRAILER, 'Trailer')
trailer_children.append(join(T1, 'Axle_T1', (1.3, 0, WR)))
trailer_children.append(join(T2, 'Axle_T2', (0.0, 0, WR)))
trailer_children.append(join(T3, 'Axle_T3', (-1.3, 0, WR)))
for c in tractor_children:
    c.parent = tractor
for c in trailer_children:
    c.parent = trailer

# multi-material wheel meshes keep their materials after join; flat-shaded boxes, smooth cylinders
os.makedirs(os.path.dirname(OUT), exist_ok=True)
bpy.ops.export_scene.gltf(filepath=OUT, export_format='GLB', export_yup=True, export_apply=True,
                          export_materials='EXPORT', use_selection=False, export_extras=False)
tris = sum(len(o.data.polygons) for o in bpy.data.objects if o.type == 'MESH')
print(f'[BAAZ] truck exported: {OUT}  polygons={tris}  size={os.path.getsize(OUT) / 1e6:.2f} MB')

# quick look render for review
if os.environ.get('BAAZ_PREVIEW'):
    cam = bpy.data.cameras.new('c'); co = bpy.data.objects.new('c', cam); COL.objects.link(co); sc.camera = co
    trailer.location = (-(TL - KP), 0, 0)   # hitch the trailer to the tractor for the preview
    co.location = (16, 16, 5.5); co.rotation_euler = (rad(78), 0, rad(130)); cam.lens = 40
    sun = bpy.data.lights.new('s', 'SUN'); sun.energy = 4; so = bpy.data.objects.new('s', sun); COL.objects.link(so); so.rotation_euler = (rad(50), 0, rad(160))
    w = bpy.data.worlds.new('w'); sc.world = w; w.use_nodes = True; w.node_tree.nodes['Background'].inputs[0].default_value = (0.5, 0.55, 0.62, 1)
    gp = bpy.data.meshes.new('g'); gp.from_pydata([(-60, -60, 0), (60, -60, 0), (60, 60, 0), (-60, 60, 0)], [], [(0, 1, 2, 3)]); go = bpy.data.objects.new('g', gp); COL.objects.link(go)
    sc.render.engine = 'CYCLES'; sc.cycles.samples = 48; sc.cycles.use_denoising = True
    sc.render.resolution_x, sc.render.resolution_y = 1400, 800
    sc.render.filepath = os.environ['BAAZ_PREVIEW']
    bpy.ops.render.render(write_still=True)
    co.location = (-14, -9, 3.0); co.rotation_euler = (rad(84), 0, rad(-60)); cam.lens = 45
    sc.render.filepath = os.environ['BAAZ_PREVIEW'].replace('.png', '_rear.png')
    bpy.ops.render.render(write_still=True)
