# CINEMATIC STEP 2a - BLOCKOUT of the compound in the approved Step 1 shot.
# Rebuilds the approved environment by running step1_environment.py (no render), then adds simple clay
# shapes for everything across the road so the LAYOUT and SCALE can be judged from the fixed camera before
# any detailed modelling:
#   concrete yard (no plants inside the fence), paved driveway road -> gate, short mown grass strip between
#   road and fence, fence + posts, single-lane gate with ONE boom barrier, security cabin, yard lights,
#   warehouse (220 m x 80 m, 11/13 m high) with 13 dock doors, 12 parked trucks (the hero bay - bay 1, next to the gate - stays empty),
#   and the hero truck as an ORANGE ghost at 3 moments (on the road / turning in at the gate / parked in its bay).
# All positions come from src/config/world.json and cinematic/data/hero_poses.json
# (node --experimental-strip-types scripts/export-poses.ts).
#
#   BAAZ_GUI=1 blender --factory-startup --python tools/blender/cinematic/step2_compound.py -- final
#   blender -b --factory-startup --python tools/blender/cinematic/step2_compound.py -- preview

import os, math, json, time
from mathutils import Matrix, Vector
from bpy_extras.object_utils import world_to_camera_view

os.environ['BAAZ_NO_RENDER'] = '1'
_STEP1 = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'step1_environment.py')
exec(compile(open(_STEP1, encoding='utf-8').read(), _STEP1, 'exec'))   # defines bpy, sc, B, W, pbr, add_haze, ...

def log2(*a): print(f'[STEP2 {time.time() - T0:6.1f}s]', *a, flush=True)
OUT2 = os.path.join(ROOT, 'cinematic', 'step2'); os.makedirs(OUT2, exist_ok=True)
POSES = json.load(open(os.path.join(ROOT, 'cinematic', 'data', 'hero_poses.json'), encoding='utf-8'))
TK = POSES['truck']
G, WH, DK = W['gate'], W['warehouse'], W['docks']
C_CMP = coll('Compound_Blockout')
C_TRK = coll('Trucks_Blockout')
NEW_MATS = []

def clay(name, rgb, rough=0.65, alpha=1.0, emit=None):
    m = bpy.data.materials.new(name); m.use_nodes = True
    p = m.node_tree.nodes['Principled BSDF']
    p.inputs['Base Color'].default_value = (*rgb, 1); p.inputs['Roughness'].default_value = rough
    if alpha < 1: p.inputs['Alpha'].default_value = alpha
    if emit:
        p.inputs['Emission Color'].default_value = (*emit, 1); p.inputs['Emission Strength'].default_value = 4.0
    NEW_MATS.append(m); return m

M_WALL = clay('BO_Wall', (0.62, 0.63, 0.64))
M_ROOF = clay('BO_Roof', (0.48, 0.49, 0.5))
M_DOOR = clay('BO_DockDoor', (0.12, 0.12, 0.13))
M_POST = clay('BO_Post', (0.55, 0.57, 0.58), 0.4)
M_MESH = clay('BO_FenceMesh', (0.5, 0.52, 0.53), 0.5, alpha=0.22)
M_CABIN = clay('BO_Cabin', (0.75, 0.73, 0.68))
M_ARM = clay('BO_BarrierArm', (0.78, 0.12, 0.1), 0.45)
M_LAMP = clay('BO_Lamp', (1.0, 0.95, 0.85), 0.3, emit=(1.0, 0.82, 0.55))
M_TRUCK = clay('BO_Truck', (0.6, 0.62, 0.65))
M_DARK = clay('BO_TruckDark', (0.06, 0.06, 0.065), 0.7)
M_HERO = clay('BO_HeroGhost', (0.95, 0.38, 0.05), 0.5)
M_YARD = pbr('YardConcrete', 'concrete_floor_02', 3.0, tint=(0.82, 0.8, 0.76), rough_mul=0.85); NEW_MATS.append(M_YARD)
M_DRIVE = pbr('DrivewayConcrete', 'concrete_floor_02', 2.5, tint=(0.7, 0.68, 0.64), rough_mul=0.7); NEW_MATS.append(M_DRIVE)
M_LAWN = pbr('MownLawn', 'leafy_grass', 1.5, tint=(0.6, 0.7, 0.45), rough_mul=0.9); NEW_MATS.append(M_LAWN)

# ------------------------------------------------------------------ mesh helpers (config coords -> Blender via B)
def mesh_obj(name, bm, mat, collection):
    me = bpy.data.meshes.new(name); bm.to_mesh(me); bm.free(); me.materials.append(mat)
    o = bpy.data.objects.new(name, me); collection.objects.link(o); return o

def add_box(bm, cx, cz, heading, hl, hw, y0, y1):
    """Oriented box: centre (cx, cz) in config, half length hl along heading, half width hw, from y0 to y1."""
    mat = Matrix.Translation(B(cx, (y0 + y1) / 2, cz)) @ Matrix.Rotation(-heading, 4, 'Z') @ \
          Matrix.Diagonal((2 * hl, 2 * hw, y1 - y0, 1))
    bmesh.ops.create_cube(bm, size=1.0, matrix=mat)

def add_aabb(bm, x0, x1, z0, z1, y0, y1):
    add_box(bm, (x0 + x1) / 2, (z0 + z1) / 2, 0.0, abs(x1 - x0) / 2, abs(z1 - z0) / 2, y0, y1)

def add_cyl(bm, x, z, r, y0, y1, segs=10):
    bmesh.ops.create_cone(bm, cap_ends=True, segments=segs, radius1=r, radius2=r, depth=y1 - y0,
                          matrix=Matrix.Translation(B(x, (y0 + y1) / 2, z)))

def add_poly(bm, pts_xz, y):
    f = bm.faces.new([bm.verts.new(B(x, y, z)) for x, z in pts_xz])
    if f.normal.z < 0: f.normal_flip()
    bmesh.ops.triangulate(bm, faces=[f])          # concave outlines: triangulate so scattering is exact

# ------------------------------------------------------------------ GROUND: concrete yard, driveway, mown strip
bpy.data.objects.remove(front_patch, do_unlink=True)          # step 1's tall grass on the plot goes
FL, FR, FF, FB = CP['fenceLeftX'], CP['fenceRightX'], CP['fenceFrontZ'], CP['fenceBackZ']
plane('YardConcrete', FL, FR, FB, FF, 0.02, M_YARD)
GL, GR = G['centreX'] - G['clearWidth'] / 2, G['centreX'] + G['clearWidth'] / 2
ROAD_EDGE = -SH                                               # far edge of the paved shoulder
# flared driveway: wide at the road (the trailer swings wide when turning in), gate width at the fence
GX = G['centreX']; MIDZ = (ROAD_EDGE + FF) / 2
DRIVE = [(GX - 25, ROAD_EDGE), (GX + 13, ROAD_EDGE), (GX + 8, MIDZ), (GR + 0.8, FF), (GL - 0.8, FF), (GX - 9, MIDZ - 1)]
bm = bmesh.new(); add_poly(bm, DRIVE, 0.035); mesh_obj('Driveway', bm, M_DRIVE, C_CMP)
# mown lawn strip between the road verge and the fence (both sides of the driveway) + 6 m around the fence
LAWN_Z0 = ROAD_EDGE - 0.9
lawn_parts = [
    [(FL - 6, LAWN_Z0), (GX - 25, LAWN_Z0), (GX - 9, MIDZ - 1), (GL - 0.8, FF), (FL - 6, FF)],
    [(GX + 13, LAWN_Z0), (FR + 6, LAWN_Z0), (FR + 6, FF), (GR + 0.8, FF), (GX + 8, MIDZ)],
]
bm = bmesh.new()
for part in lawn_parts: add_poly(bm, part, 0.01)
lawn = mesh_obj('MownLawn', bm, M_LAWN, C_CMP)
for c in GRASS: log2('grass model', c.name, 'height', round(c['height'], 2))
add_scatter(lawn, GRASS, 90, 0.22, 0.38, 21)                 # short, mown look (tuned in step 2b)
log2('ground ready')

# ------------------------------------------------------------------ FENCE (posts every 3 m, rails, light mesh panel)
RUNS = [((FL, FF), (GL - 0.35, FF)), ((GR + 0.35, FF), (FR, FF)), ((FL, FF), (FL, FB)), ((FR, FF), (FR, FB)), ((FL, FB), (FR, FB))]
FH = CP['fenceHeight']
bm_p = bmesh.new(); bm_m = bmesh.new()
for (ax, az), (bx, bz) in RUNS:
    ln = math.hypot(bx - ax, bz - az); n = max(1, round(ln / 3)); h = math.atan2(bz - az, bx - ax)
    for i in range(n + 1):
        add_cyl(bm_p, ax + (bx - ax) * i / n, az + (bz - az) * i / n, 0.045, 0, FH + 0.1, 8)
    mx, mz = (ax + bx) / 2, (az + bz) / 2
    for y in (FH, 0.12):
        add_box(bm_p, mx, mz, h, ln / 2, 0.025, y - 0.025, y + 0.025)
    add_box(bm_m, mx, mz, h, ln / 2, 0.004, 0.1, FH)
mesh_obj('FencePosts', bm_p, M_POST, C_CMP); mesh_obj('FenceMesh', bm_m, M_MESH, C_CMP)

# ------------------------------------------------------------------ GATE: pillars, ONE boom barrier (closed), cabin
bm = bmesh.new()
for x in (GL - 0.35, GR + 0.35): add_box(bm, x, G['z'], 0, 0.3, 0.3, 0, 3.0)
pivot_x, pivot_z = GR + 0.55, G['z'] - 0.9
add_box(bm, pivot_x + 0.25, pivot_z, 0, 0.225, 0.225, 0, 1.2)      # barrier housing
add_box(bm, GL - 0.2, pivot_z, 0, 0.06, 0.06, 0, 1.0)               # arm rest
sc_ = G['securityCabin']; sx, sy, sz = sc_['size']
add_box(bm, sc_['centreX'], sc_['z'], 0, sx / 2, sz / 2, 0, sy)
add_box(bm, sc_['centreX'], sc_['z'], 0, sx / 2 + 0.3, sz / 2 + 0.3, sy, sy + 0.2)
mesh_obj('GateAndCabin', bm, M_CABIN, C_CMP)
bm = bmesh.new(); add_box(bm, pivot_x - G['barrierArmLength'] / 2, pivot_z, 0, G['barrierArmLength'] / 2, 0.05, 1.0, 1.1)
mesh_obj('BoomBarrier', bm, M_ARM, C_CMP)
# yard light poles just inside the front fence
bm = bmesh.new(); bm_l = bmesh.new()
for x in (-200, -165, -130, -95, -12, 12):          # clear of the hero's swept path
    add_cyl(bm, x, FF - 3, 0.09, 0, 10, 10)
    add_box(bm, x, FF - 4, math.pi / 2, 1.0, 0.06, 9.9, 10.0)
    add_box(bm_l, x, FF - 4.9, 0, 0.25, 0.35, 9.78, 9.9)
mesh_obj('LightPoles', bm, M_POST, C_CMP); mesh_obj('LightHeads', bm_l, M_LAMP, C_CMP)

# ------------------------------------------------------------------ WAREHOUSE: long, low box + gable roof + docks
WL, WR, WF = WH['leftX'], WH['rightX'], WH['frontZ']; WB = WF - WH['depth']; EAVE, RIDGE = WH['eaveHeight'], WH['ridgeHeight']
bm = bmesh.new(); add_aabb(bm, WL, WR, WB, WF, 0, EAVE)
# gable ends (triangles) so the closed shell reads correctly
ZC = (WF + WB) / 2
for x in (WL, WR):
    f = bm.faces.new([bm.verts.new(B(x, EAVE, WF)), bm.verts.new(B(x, EAVE, WB)), bm.verts.new(B(x, RIDGE, ZC))])
mesh_obj('Warehouse', bm, M_WALL, C_CMP)
bm = bmesh.new()
for z_eave in (WF + 0.4, WB - 0.4):
    vs = [bm.verts.new(B(WL - 0.3, EAVE + 0.05, z_eave)), bm.verts.new(B(WR + 0.3, EAVE + 0.05, z_eave)),
          bm.verts.new(B(WR + 0.3, RIDGE, ZC)), bm.verts.new(B(WL - 0.3, RIDGE, ZC))]
    f = bm.faces.new(vs)
    if f.normal.z < 0: f.normal_flip()
mesh_obj('Roof', bm, M_ROOF, C_CMP)
DOCK_H = 1.2
bay_x = lambda n: DK['firstBayX'] + (n - 1) * DK['spacing']
bm = bmesh.new(); bm_w = bmesh.new()
add_aabb(bm_w, WL, WR, WF + 0.12, WF, 0, DOCK_H)                                    # dock plinth
add_aabb(bm_w, bay_x(DK['count']) - 3.5, bay_x(1) + 3.5, WF + 3.2, WF, 5.65, 5.9)   # dock canopy
for n in range(1, DK['count'] + 1):
    add_aabb(bm, bay_x(n) - DK['doorWidth'] / 2, bay_x(n) + DK['doorWidth'] / 2, WF + 0.06, WF + 0.02, DOCK_H, DOCK_H + DK['doorHeight'])
mesh_obj('DockDoors', bm, M_DOOR, C_CMP); mesh_obj('DockPlinthCanopy', bm_w, M_WALL, C_CMP)
log2('compound + warehouse ready')

# ------------------------------------------------------------------ TRUCKS: clay boxes from the validated poses
def truck(name, p, body_mat):
    """Tractor + 40 ft container from a pose (tractor rear-axle centre + heading, trailer axle + heading)."""
    bm_b = bmesh.new(); bm_d = bmesh.new()
    h, th = p['heading'], p['tHeading']; hw = TK['width'] / 2
    def at(x, z, hd, d): return x + math.cos(hd) * d, z + math.sin(hd) * d
    front = TK['wheelbase'] + TK['frontAxle']
    cx, cz = at(p['x'], p['z'], h, front - TK['cabLength'] / 2)
    add_box(bm_b, cx, cz, h, TK['cabLength'] / 2, hw, 0.55, TK['cabHeight'])                      # cab
    cx, cz = at(p['x'], p['z'], h, (front - TK['cabLength'] - TK['tractorRearOverhang']) / 2)
    add_box(bm_d, cx, cz, h, (front - TK['cabLength'] + TK['tractorRearOverhang']) / 2, hw - 0.1, 0.5, 1.25)  # chassis
    for d in (TK['wheelbase'], 0.65, -0.65):                                                      # tractor wheels
        cx, cz = at(p['x'], p['z'], h, d); add_box(bm_d, cx, cz, h, TK['wheelRadius'], hw, 0.0, 2 * TK['wheelRadius'])
    ahead, behind = TK['trailerLen'] + TK['containerFrontAhead'], TK['trailerRearOverhang']
    cx, cz = at(p['tx'], p['tz'], th, (ahead - behind) / 2)
    add_box(bm_b, cx, cz, th, (ahead + behind) / 2, hw, TK['containerBaseHeight'], TK['containerBaseHeight'] + TK['containerHeight'])
    add_box(bm_d, cx, cz, th, (ahead + behind) / 2, hw - 0.15, 0.95, TK['containerBaseHeight'])  # trailer chassis
    for d in (-1.3, 0.0, 1.3):                                                                    # trailer tri-axle
        cx, cz = at(p['tx'], p['tz'], th, d); add_box(bm_d, cx, cz, th, TK['wheelRadius'], hw, 0.0, 2 * TK['wheelRadius'])
    a = mesh_obj(name, bm_b, body_mat, C_TRK); b = mesh_obj(name + '_dark', bm_d, M_DARK, C_TRK)
    return [a, b]

TRUCK_OBJS = {}
for n in POSES['fleetBays']:
    TRUCK_OBJS[f'T{n:02d}'] = truck(f'Truck_bay{n:02d}', POSES['bayParkedPose'][str(n)], M_TRUCK)
HP = POSES['hero']['poses']
fwd = [p for p in HP if not p['reverse']]
def first(pred): return next(p for p in fwd if pred(p))
GHOSTS = {
    'Hero_road': first(lambda p: p['x'] >= -140),                         # driving towards the camera
    'Hero_gate': first(lambda p: p['heading'] <= math.radians(-79)),      # turning in at the gate (brand side)
    'Hero_parked': POSES['bayParkedPose'][str(POSES['heroBay'])],           # parked in the reserved bay
}
SHOW = os.environ.get('BAAZ_GHOSTS', 'road,gate,parked').split(',')     # which hero moments to show
for name, p in GHOSTS.items():
    if name.split('_')[1] in SHOW: TRUCK_OBJS[name] = truck(name, p, M_HERO)
log2('trucks ready:', len(POSES['fleetBays']), 'parked + hero ghosts', [k for k in TRUCK_OBJS if k.startswith('Hero')])

for m in NEW_MATS:
    if m.node_tree.nodes['Principled BSDF'].inputs['Alpha'].default_value < 1:
        try: m.surface_render_method = 'BLENDED'
        except Exception: pass
    add_haze(m)

# ------------------------------------------------------------------ how big things are on screen (1920 x 1080)
bpy.context.view_layer.update()
def screen_box(objs):
    pts = [world_to_camera_view(sc, sc.camera, o.matrix_world @ Vector(c)) for o in objs for c in o.bound_box]
    xs = [p.x for p in pts]; ys = [p.y for p in pts]; d = min(p.z for p in pts)
    return round((max(xs) - min(xs)) * 1920), round((max(ys) - min(ys)) * 1080), round(d, 1)
for key in [k for k in ('Hero_road', 'Hero_gate', 'Hero_parked', 'T02', 'T13') if k in TRUCK_OBJS]:
    w_, h_, d_ = screen_box(TRUCK_OBJS[key]); log2(f'on screen {key:9s}: {w_:4d} x {h_:3d} px, {d_} m away')
w_, h_, d_ = screen_box([bpy.data.objects['Warehouse']]); log2(f'on screen warehouse: {w_} x {h_} px, nearest {d_} m')

# ------------------------------------------------------------------ render
stamp = time.strftime('%H%M')
sc.render.filepath = os.path.join(OUT2, f'step2_blockout_{"-".join(SHOW)}_{MODE}_{stamp}.png')
render_shot(None)
