# CINEMATIC STEP 2b - the compound in DETAIL, in the approved Step 1 shot, on the approved layout v2.
# Runs step1_environment.py (no render) for the approved environment, then builds everything across the road
# as real geometry + PBR materials, all positions from src/config/world.json:
#   warehouse (profiled metal cladding, concrete dock plinth, navy parapet band, lit polycarbonate strip windows,
#   down-pipes), 13 docks (sectional doors, black dock shelters with yellow guide stripes, bumpers, leveller lips,
#   dock lamps, bay numbers, steel canopy with downlights), wet concrete yard (saw-cut joints, puddles, yellow bay
#   lines), flared concrete driveway with kerbs + speed hump, mown lawn strip, galvanised chain-link fence,
#   gate pillars + ONE boom barrier (closed), security cabin, yard light poles (lights on at dusk).
# Trucks are Step 3: BAAZ_TRUCKS=clay shows the step-2a clay boxes, default = empty yard.
#
#   BAAZ_GUI=1 blender --factory-startup --python tools/blender/cinematic/step2_detail.py -- final
#   BAAZ_CAM=inspect ...      a closer look at the docks (for checking detail only, never a website frame)
#   BAAZ_BORDER=x0,x1,y0,y1   crop render (fast iteration on the compound)

import os, math, json, time
from mathutils import Matrix, Vector

os.environ['BAAZ_NO_RENDER'] = '1'
_STEP1 = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'step1_environment.py')
exec(compile(open(_STEP1, encoding='utf-8').read(), _STEP1, 'exec'))   # defines bpy, bmesh, sc, B, W, CP, pbr, add_haze, ...

def log2(*a): print(f'[STEP2 {time.time() - T0:6.1f}s]', *a, flush=True)
OUT2 = os.path.join(ROOT, 'cinematic', 'step2'); os.makedirs(OUT2, exist_ok=True)
POSES = json.load(open(os.path.join(ROOT, 'cinematic', 'data', 'hero_poses.json'), encoding='utf-8'))
TK = POSES['truck']
G, WH, DK = W['gate'], W['warehouse'], W['docks']
FL, FR, FF, FB = CP['fenceLeftX'], CP['fenceRightX'], CP['fenceFrontZ'], CP['fenceBackZ']
GX = G['centreX']; GL, GR = GX - G['clearWidth'] / 2, GX + G['clearWidth'] / 2
WL, WR, WF = WH['leftX'], WH['rightX'], WH['frontZ']; WB = WF - WH['depth']
EAVE, RIDGE = WH['eaveHeight'], WH['ridgeHeight']
DOCK_H = 1.2
bay_x = lambda n: DK['firstBayX'] + (n - 1) * DK['spacing']
NAVY = (0.006, 0.024, 0.13)            # BAAZ fleet blue #0a2a6e in linear
C_CMP = coll('Compound'); C_TRK = coll('Trucks_Clay')
NEW_MATS = []

# ------------------------------------------------------------------ geometry helpers (config coords -> Blender via B)
def mesh_obj(name, bm, mat, collection=None, smooth=False):
    me = bpy.data.meshes.new(name); bm.to_mesh(me); bm.free()
    if isinstance(mat, (list, tuple)):
        for m_ in mat: me.materials.append(m_)
    else: me.materials.append(mat)
    if smooth:
        for pl in me.polygons: pl.use_smooth = True
    o = bpy.data.objects.new(name, me); (collection or C_CMP).objects.link(o); return o

def add_box(bm, cx, cz, heading, hl, hw, y0, y1, mat_index=0):
    mat = Matrix.Translation(B(cx, (y0 + y1) / 2, cz)) @ Matrix.Rotation(-heading, 4, 'Z') @ \
          Matrix.Diagonal((2 * hl, 2 * hw, y1 - y0, 1))
    r = bmesh.ops.create_cube(bm, size=1.0, matrix=mat)
    for f in {f for v in r['verts'] for f in v.link_faces}: f.material_index = mat_index

def add_aabb(bm, x0, x1, z0, z1, y0, y1, mat_index=0):
    add_box(bm, (x0 + x1) / 2, (z0 + z1) / 2, 0.0, abs(x1 - x0) / 2, abs(z1 - z0) / 2, y0, y1, mat_index)

def add_cyl(bm, x, z, r0, y0, y1, segs=12, r1=None):
    bmesh.ops.create_cone(bm, cap_ends=True, segments=segs, radius1=r0, radius2=r0 if r1 is None else r1,
                          depth=y1 - y0, matrix=Matrix.Translation(B(x, (y0 + y1) / 2, z)))

def add_poly(bm, pts_xz, y):
    f = bm.faces.new([bm.verts.new(B(x, y, z)) for x, z in pts_xz])
    if f.normal.z < 0: f.normal_flip()
    bmesh.ops.triangulate(bm, faces=[f])

def seg_box(bm, a, b, w, y0, y1, mat_index=0):
    """Box along the segment a->b (config x, z)."""
    ln = math.hypot(b[0] - a[0], b[1] - a[1]); h = math.atan2(b[1] - a[1], b[0] - a[0])
    add_box(bm, (a[0] + b[0]) / 2, (a[1] + b[1]) / 2, h, ln / 2, w / 2, y0, y1, mat_index)

# ------------------------------------------------------------------ material helpers
def principled(m): return m.node_tree.nodes['Principled BSDF']

def solid(name, rgb, rough=0.5, metal=0.0, emit=None, emit_strength=0.0, alpha=1.0, coat=0.0):
    m = bpy.data.materials.new(name); m.use_nodes = True; p = principled(m)
    p.inputs['Base Color'].default_value = (*rgb, 1); p.inputs['Roughness'].default_value = rough
    p.inputs['Metallic'].default_value = metal
    if emit:
        p.inputs['Emission Color'].default_value = (*emit, 1); p.inputs['Emission Strength'].default_value = emit_strength
    if alpha < 1: p.inputs['Alpha'].default_value = alpha
    if coat: p.inputs['Coat Weight'].default_value = coat; p.inputs['Coat Roughness'].default_value = 0.1
    NEW_MATS.append(m); return m

def pbr_box(name, set_id, scale_m, tint=(1, 1, 1), rough_mul=1.0, metal=0.0, rot=0.0, normal_strength=1.0, sat=1.0, weather=0.0, splash=0.0):
    """Poly Haven set with BOX projection in world metres (walls, kerbs, pillars: any orientation)."""
    m = bpy.data.materials.new(name); m.use_nodes = True
    nt = m.node_tree; N = nt.nodes; L = nt.links; p = principled(m)
    tc = N.new('ShaderNodeTexCoord'); mp = N.new('ShaderNodeMapping')
    mp.inputs['Scale'].default_value = (1 / scale_m,) * 3; mp.inputs['Rotation'].default_value = (rot, 0, 0)
    L.new(tc.outputs['Object'], mp.inputs['Vector'])
    def img(kind, noncolor):
        path = tex_path(set_id, kind)
        if not path: return None
        t = N.new('ShaderNodeTexImage'); t.image = bpy.data.images.load(path, check_existing=True)
        t.projection = 'BOX'; t.projection_blend = 0.15
        if noncolor: t.image.colorspace_settings.name = 'Non-Color'
        L.new(mp.outputs['Vector'], t.inputs['Vector']); return t
    d = img('diff', False)
    mix = N.new('ShaderNodeMix'); mix.data_type = 'RGBA'; mix.blend_type = 'MULTIPLY'
    mix.inputs['Factor'].default_value = 1.0; mix.inputs['B'].default_value = (*tint, 1)
    col = d.outputs['Color']
    if sat != 1.0:                       # e.g. the red-painted sheet scan -> neutral painted cladding
        hs = N.new('ShaderNodeHueSaturation'); hs.inputs['Saturation'].default_value = sat
        L.new(col, hs.inputs['Color']); col = hs.outputs['Color']
    L.new(col, mix.inputs['A']); col = mix.outputs['Result']
    def darken(fac_socket, amount):
        g = N.new('ShaderNodeMapRange'); g.inputs['To Min'].default_value = 1.0; g.inputs['To Max'].default_value = 1.0 - amount
        L.new(fac_socket, g.inputs['Value']); c3 = N.new('ShaderNodeCombineXYZ')
        for s_ in ('X', 'Y', 'Z'): L.new(g.outputs['Result'], c3.inputs[s_])
        mm_ = N.new('ShaderNodeMix'); mm_.data_type = 'RGBA'; mm_.blend_type = 'MULTIPLY'; mm_.inputs['Factor'].default_value = 1
        L.new(col, mm_.inputs['A']); L.new(c3.outputs['Vector'], mm_.inputs['B']); return mm_.outputs['Result']
    if weather:
        # rain streaks: noise stretched vertically (world Z), strongest just under the parapet
        st = N.new('ShaderNodeMapping'); st.inputs['Scale'].default_value = (3.0, 3.0, 0.12); L.new(tc.outputs['Object'], st.inputs['Vector'])
        nz_ = N.new('ShaderNodeTexNoise'); nz_.inputs['Scale'].default_value = 2.0; nz_.inputs['Detail'].default_value = 4
        L.new(st.outputs['Vector'], nz_.inputs['Vector'])
        sr = N.new('ShaderNodeMapRange'); sr.inputs['From Min'].default_value = 0.45; sr.inputs['From Max'].default_value = 0.75
        L.new(nz_.outputs['Fac'], sr.inputs['Value'])
        sepw = N.new('ShaderNodeSeparateXYZ'); L.new(tc.outputs['Object'], sepw.inputs['Vector'])
        top = N.new('ShaderNodeMapRange'); top.inputs['From Min'].default_value = EAVE - 6.0; top.inputs['From Max'].default_value = EAVE - 1.0
        top.inputs['To Min'].default_value = 0.35; L.new(sepw.outputs['Z'], top.inputs['Value'])
        sm = N.new('ShaderNodeMath'); sm.operation = 'MULTIPLY'; L.new(sr.outputs['Result'], sm.inputs[0]); L.new(top.outputs['Result'], sm.inputs[1])
        col = darken(sm.outputs[0], weather)
        # per-panel tone variation (1 m wide panels, +-4 %)
        for axis in ('X', 'Y'):
            dv = N.new('ShaderNodeMath'); dv.operation = 'FLOOR'; L.new(sepw.outputs[axis], dv.inputs[0])
            wn = N.new('ShaderNodeTexWhiteNoise'); wn.noise_dimensions = '1D'; L.new(dv.outputs[0], wn.inputs['W'])
            col = darken(wn.outputs['Value'], weather * 0.35)
    if splash:
        # mud splash / damp along the foot of the wall
        sepz = N.new('ShaderNodeSeparateXYZ'); L.new(tc.outputs['Object'], sepz.inputs['Vector'])
        ft = N.new('ShaderNodeMapRange'); ft.inputs['From Min'].default_value = 0.45; ft.inputs['From Max'].default_value = 0.0
        L.new(sepz.outputs['Z'], ft.inputs['Value'])
        col = darken(ft.outputs['Result'], splash)
    L.new(col, p.inputs['Base Color'])
    r = img('rough', True)
    mm = N.new('ShaderNodeMath'); mm.operation = 'MULTIPLY'; mm.inputs[1].default_value = rough_mul
    L.new(r.outputs['Color'], mm.inputs[0]); L.new(mm.outputs[0], p.inputs['Roughness'])
    n = img('nor', True)
    nm = N.new('ShaderNodeNormalMap'); nm.inputs['Strength'].default_value = normal_strength
    L.new(n.outputs['Color'], nm.inputs['Color']); L.new(nm.outputs['Normal'], p.inputs['Normal'])
    p.inputs['Metallic'].default_value = metal
    NEW_MATS.append(m); return m

def src_of(sock):
    return sock.links[0].from_socket if sock.is_linked else None

def wetify(m, puddle_scale=0.08, lo=0.60, hi=0.64, damp_dark=0.78, damp_rough=0.65, joints=None, grime=0.0, tracks=()):
    """After rain: the whole surface damp (darker, glossier) + standing water in low spots (mirror-flat).
    joints = metres between saw-cut expansion joints (dark thin grid lines), or None."""
    nt = m.node_tree; N = nt.nodes; L = nt.links; p = principled(m)
    tc = N.new('ShaderNodeTexCoord')
    nz = N.new('ShaderNodeTexNoise'); nz.inputs['Scale'].default_value = puddle_scale
    nz.inputs['Detail'].default_value = 7; nz.inputs['Roughness'].default_value = 0.62
    L.new(tc.outputs['Object'], nz.inputs['Vector'])
    pw = N.new('ShaderNodeMapRange'); pw.inputs['From Min'].default_value = lo; pw.inputs['From Max'].default_value = hi
    L.new(nz.outputs['Fac'], pw.inputs['Value']); W_ = pw.outputs['Result']
    # base colour: damp darkening, deeper in water
    base_src = src_of(p.inputs['Base Color'])
    dk = N.new('ShaderNodeMapRange'); dk.inputs['To Min'].default_value = damp_dark; dk.inputs['To Max'].default_value = damp_dark * 0.62
    L.new(W_, dk.inputs['Value'])
    mul = N.new('ShaderNodeMix'); mul.data_type = 'RGBA'; mul.blend_type = 'MULTIPLY'; mul.inputs['Factor'].default_value = 1
    if base_src: L.new(base_src, mul.inputs['A'])
    else: mul.inputs['A'].default_value = p.inputs['Base Color'].default_value
    cmb = N.new('ShaderNodeCombineXYZ')
    for s in ('X', 'Y', 'Z'): L.new(dk.outputs['Result'], cmb.inputs[s])
    L.new(cmb.outputs['Vector'], mul.inputs['B'])
    col = mul.outputs['Result']
    if grime:                                   # large soft dirt / oil / drying patches: no surface is one flat colour
        for sc_, amt in ((0.03, grime), (0.22, grime * 0.6)):
            g = N.new('ShaderNodeTexNoise'); g.inputs['Scale'].default_value = sc_; g.inputs['Detail'].default_value = 5
            L.new(tc.outputs['Object'], g.inputs['Vector'])
            gr = N.new('ShaderNodeMapRange'); gr.inputs['From Min'].default_value = 0.35; gr.inputs['From Max'].default_value = 0.7
            gr.inputs['To Min'].default_value = 1.0; gr.inputs['To Max'].default_value = 1.0 - amt
            L.new(g.outputs['Fac'], gr.inputs['Value'])
            gc = N.new('ShaderNodeCombineXYZ')
            for s_ in ('X', 'Y', 'Z'): L.new(gr.outputs['Result'], gc.inputs[s_])
            gm = N.new('ShaderNodeMix'); gm.data_type = 'RGBA'; gm.blend_type = 'MULTIPLY'; gm.inputs['Factor'].default_value = 1
            L.new(col, gm.inputs['A']); L.new(gc.outputs['Vector'], gm.inputs['B']); col = gm.outputs['Result']
    for (axis, centre, half, dark) in tracks:   # dark tyre-worn bands where trucks always drive (world axis, centre, half width)
        sep2 = N.new('ShaderNodeSeparateXYZ'); L.new(tc.outputs['Object'], sep2.inputs['Vector'])
        dd = N.new('ShaderNodeMath'); dd.operation = 'SUBTRACT'; dd.inputs[1].default_value = centre; L.new(sep2.outputs[axis], dd.inputs[0])
        aa = N.new('ShaderNodeMath'); aa.operation = 'ABSOLUTE'; L.new(dd.outputs[0], aa.inputs[0])
        band = N.new('ShaderNodeMapRange'); band.inputs['From Min'].default_value = half; band.inputs['From Max'].default_value = half * 0.35
        L.new(aa.outputs[0], band.inputs['Value'])
        brk = N.new('ShaderNodeTexNoise'); brk.inputs['Scale'].default_value = 0.5; brk.inputs['Detail'].default_value = 6
        L.new(tc.outputs['Object'], brk.inputs['Vector'])
        bm_ = N.new('ShaderNodeMath'); bm_.operation = 'MULTIPLY'; L.new(band.outputs['Result'], bm_.inputs[0]); L.new(brk.outputs['Fac'], bm_.inputs[1])
        tm = N.new('ShaderNodeMix'); tm.data_type = 'RGBA'; tm.blend_type = 'MULTIPLY'
        L.new(bm_.outputs[0], tm.inputs['Factor']); L.new(col, tm.inputs['A']); tm.inputs['B'].default_value = (dark, dark, dark * 1.02, 1)
        col = tm.outputs['Result']
    if joints:
        sep = N.new('ShaderNodeSeparateXYZ'); L.new(tc.outputs['Object'], sep.inputs['Vector'])
        line = None
        for axis in ('X', 'Y'):
            dv = N.new('ShaderNodeMath'); dv.operation = 'DIVIDE'; dv.inputs[1].default_value = joints; L.new(sep.outputs[axis], dv.inputs[0])
            ad = N.new('ShaderNodeMath'); ad.operation = 'ADD'; ad.inputs[1].default_value = 0.5; L.new(dv.outputs[0], ad.inputs[0])
            fr = N.new('ShaderNodeMath'); fr.operation = 'FRACT'; L.new(ad.outputs[0], fr.inputs[0])
            sb = N.new('ShaderNodeMath'); sb.operation = 'SUBTRACT'; sb.inputs[1].default_value = 0.5; L.new(fr.outputs[0], sb.inputs[0])
            ab = N.new('ShaderNodeMath'); ab.operation = 'ABSOLUTE'; L.new(sb.outputs[0], ab.inputs[0])
            mr = N.new('ShaderNodeMapRange'); mr.inputs['From Min'].default_value = 0.012 / joints; mr.inputs['From Max'].default_value = 0.0
            L.new(ab.outputs[0], mr.inputs['Value'])
            if line is None: line = mr.outputs['Result']
            else:
                mx = N.new('ShaderNodeMath'); mx.operation = 'MAXIMUM'; L.new(line, mx.inputs[0]); L.new(mr.outputs['Result'], mx.inputs[1]); line = mx.outputs[0]
        jm = N.new('ShaderNodeMix'); jm.data_type = 'RGBA'; jm.blend_type = 'MULTIPLY'
        L.new(line, jm.inputs['Factor']); L.new(col, jm.inputs['A']); jm.inputs['B'].default_value = (0.35, 0.35, 0.35, 1)
        col = jm.outputs['Result']
    L.new(col, p.inputs['Base Color'])
    # roughness: damp everywhere, mirror in puddles
    rs = src_of(p.inputs['Roughness'])
    rm = N.new('ShaderNodeMath'); rm.operation = 'MULTIPLY'; rm.inputs[1].default_value = damp_rough
    if rs: L.new(rs, rm.inputs[0])
    else: rm.inputs[0].default_value = p.inputs['Roughness'].default_value
    rmix = N.new('ShaderNodeMix'); rmix.data_type = 'FLOAT'; L.new(W_, rmix.inputs['Factor'])
    L.new(rm.outputs[0], rmix.inputs['A']); rmix.inputs['B'].default_value = 0.03
    L.new(rmix.outputs['Result'], p.inputs['Roughness'])
    # normal: flat water surface in puddles
    ns = src_of(p.inputs['Normal'])
    if ns:
        geo = N.new('ShaderNodeNewGeometry')
        nmix = N.new('ShaderNodeMix'); nmix.data_type = 'VECTOR'; L.new(W_, nmix.inputs['Factor'])
        L.new(ns, nmix.inputs['A']); L.new(geo.outputs['Normal'], nmix.inputs['B']); L.new(nmix.outputs['Result'], p.inputs['Normal'])
    return m

def chain_link(name, mesh=0.06, wire=0.0035):
    """Galvanised chain-link: diamond lattice of wires, transparent between (works on any vertical run)."""
    m = solid(name, (0.62, 0.64, 0.66), 0.38, metal=0.9)
    nt = m.node_tree; N = nt.nodes; L = nt.links; p = principled(m)
    tc = N.new('ShaderNodeTexCoord'); sep = N.new('ShaderNodeSeparateXYZ'); L.new(tc.outputs['Object'], sep.inputs['Vector'])
    h = N.new('ShaderNodeMath'); h.operation = 'ADD'; L.new(sep.outputs['X'], h.inputs[0]); L.new(sep.outputs['Y'], h.inputs[1])
    masks = []
    for sign in (1, -1):
        zz = N.new('ShaderNodeMath'); zz.operation = 'MULTIPLY'; zz.inputs[1].default_value = sign; L.new(sep.outputs['Z'], zz.inputs[0])
        s = N.new('ShaderNodeMath'); s.operation = 'ADD'; L.new(h.outputs[0], s.inputs[0]); L.new(zz.outputs[0], s.inputs[1])
        d = N.new('ShaderNodeMath'); d.operation = 'DIVIDE'; d.inputs[1].default_value = mesh * math.sqrt(2); L.new(s.outputs[0], d.inputs[0])
        f = N.new('ShaderNodeMath'); f.operation = 'FRACT'; L.new(d.outputs[0], f.inputs[0])
        lt = N.new('ShaderNodeMath'); lt.operation = 'LESS_THAN'; lt.inputs[1].default_value = wire / (mesh * math.sqrt(2)); L.new(f.outputs[0], lt.inputs[0])
        masks.append(lt.outputs[0])
    mx = N.new('ShaderNodeMath'); mx.operation = 'MAXIMUM'; L.new(masks[0], mx.inputs[0]); L.new(masks[1], mx.inputs[1])
    L.new(mx.outputs[0], p.inputs['Alpha'])
    return m

def stripes(name, rgb_a, rgb_b, period, axis='X', rough=0.4, coat=0.3):
    """Painted stripes along one world axis (boom arm red/white, speed hump yellow/black)."""
    m = solid(name, rgb_a, rough, coat=coat); nt = m.node_tree; N = nt.nodes; L = nt.links; p = principled(m)
    tc = N.new('ShaderNodeTexCoord'); sep = N.new('ShaderNodeSeparateXYZ'); L.new(tc.outputs['Object'], sep.inputs['Vector'])
    d = N.new('ShaderNodeMath'); d.operation = 'DIVIDE'; d.inputs[1].default_value = period; L.new(sep.outputs[axis], d.inputs[0])
    f = N.new('ShaderNodeMath'); f.operation = 'FRACT'; L.new(d.outputs[0], f.inputs[0])
    lt = N.new('ShaderNodeMath'); lt.operation = 'LESS_THAN'; lt.inputs[1].default_value = 0.5; L.new(f.outputs[0], lt.inputs[0])
    mix = N.new('ShaderNodeMix'); mix.data_type = 'RGBA'; L.new(lt.outputs[0], mix.inputs['Factor'])
    mix.inputs['A'].default_value = (*rgb_a, 1); mix.inputs['B'].default_value = (*rgb_b, 1)
    L.new(mix.outputs['Result'], p.inputs['Base Color'])
    return m

def worn_paint(name, rgb, wear_scale=2.5):
    m = solid(name, rgb, 0.35); nt = m.node_tree; N = nt.nodes; L = nt.links
    wear = N.new('ShaderNodeTexNoise'); wear.inputs['Scale'].default_value = wear_scale; wear.inputs['Detail'].default_value = 8
    wr = N.new('ShaderNodeMapRange'); wr.inputs['From Min'].default_value = 0.33; wr.inputs['From Max'].default_value = 0.42
    L.new(wear.outputs['Fac'], wr.inputs['Value']); L.new(wr.outputs['Result'], principled(m).inputs['Alpha'])
    return m

# ------------------------------------------------------------------ MATERIALS
M_CLAD = pbr_box('WallCladding', 'box_profile_metal_sheet', 1.0, tint=(3.15, 3.25, 3.4), rough_mul=0.75, metal=0.35, sat=0.0, weather=0.35)
M_ROOFM = pbr_box('RoofSheet', 'box_profile_metal_sheet', 1.0, tint=(2.1, 2.15, 2.2), rough_mul=0.8, metal=0.5, sat=0.0)
M_PLINTH = pbr_box('PlinthConcrete', 'concrete_wall_008', 2.0, tint=(0.78, 0.76, 0.72), rough_mul=1.0, splash=0.4)
M_FASCIA = solid('NavyFascia', NAVY, 0.38, metal=0.3, coat=0.2)
M_DOOR = pbr_box('SectionalDoor', 'painted_metal_shutter', 1.6, tint=(0.82, 0.85, 0.9), rough_mul=0.8, metal=0.2)
M_SHELTER = solid('DockShelter', (0.025, 0.025, 0.027), 0.8)
M_YELLOW = solid('SafetyYellow', (0.85, 0.55, 0.02), 0.45, coat=0.2)
M_RUBBER = solid('Rubber', (0.018, 0.018, 0.018), 0.75)
M_GALV = solid('Galvanised', (0.66, 0.68, 0.7), 0.32, metal=1.0)
M_STEEL = solid('CanopySteel', (0.55, 0.57, 0.6), 0.4, metal=0.85)
M_WINDOW = solid('PolycarbonateLit', (0.55, 0.58, 0.58), 0.3, emit=(1.0, 0.86, 0.66), emit_strength=0.35)
M_LAMP = solid('LampLED', (1, 1, 1), 0.3, emit=(1.0, 0.88, 0.7), emit_strength=18.0)
M_NUMPLATE = solid('BayPlate', NAVY, 0.4)
M_WHITE = solid('SignWhite', (0.85, 0.85, 0.85), 0.4)
M_GLASS = solid('CabinGlassLit', (0.03, 0.035, 0.04), 0.06, emit=(1.0, 0.82, 0.58), emit_strength=0.35)
M_PLASTER = pbr_box('CabinPlaster', 'concrete_wall_008', 1.5, tint=(2.6, 2.5, 2.3), sat=0.25)
M_ARM = stripes('BoomArm', (0.85, 0.85, 0.83), (0.6, 0.03, 0.025), 0.6, axis='X')
M_HUMP = stripes('SpeedHump', (0.85, 0.55, 0.02), (0.02, 0.02, 0.02), 0.5, axis='X', rough=0.6, coat=0)
M_BOXYEL = solid('BarrierHousing', (0.85, 0.6, 0.03), 0.4, coat=0.3)
M_FENCE = chain_link('ChainLink')
M_BAYLINE = worn_paint('BayLinePaint', (0.8, 0.55, 0.03))
M_YARD = wetify(pbr('YardConcrete', 'brushed_concrete_03', 3.0, tint=(1.3, 1.6, 2.1), rough_mul=0.9), 0.06, 0.575, 0.605,
                damp_dark=0.62, joints=6.0, grime=0.35, tracks=(('Y', -W['heroRoute']['insideLaneZ'], 2.6, 0.62),))
M_DRIVE = wetify(pbr('DrivewayConcrete', 'brushed_concrete_03', 2.6, tint=(1.15, 1.42, 1.85), rough_mul=0.85), 0.11, 0.565, 0.595,
                 damp_dark=0.6, joints=4.5, grime=0.3, tracks=(('X', GX, 2.2, 0.6),))
M_KERB = pbr_box('Kerb', 'concrete_wall_008', 0.8, tint=(0.75, 0.74, 0.7))
M_LAWN = pbr('MownLawnGround', 'leafy_grass', 1.2, tint=tuple(float(v) for v in os.environ.get('BAAZ_LAWN_TINT', '0.42,0.56,0.25').split(',')), rough_mul=0.85)
NEW_MATS += [M_YARD, M_DRIVE, M_LAWN]
for m_ in (M_FENCE, M_BAYLINE):
    try: m_.surface_render_method = 'BLENDED'
    except Exception: pass

# ------------------------------------------------------------------ GROUND: yard, driveway (+kerbs, hump), lawn
bpy.data.objects.remove(front_patch, do_unlink=True)            # step 1's tall grass on the plot goes
plane('YardConcrete', FL, FR, FB, FF, 0.02, M_YARD)
ROAD_EDGE = -SH; MIDZ = (ROAD_EDGE + FF) / 2
DRIVE = [(GX - 25, ROAD_EDGE), (GX + 13, ROAD_EDGE), (GX + 8, MIDZ), (GR + 0.8, FF), (GL - 0.8, FF), (GX - 9, MIDZ - 1)]
bm = bmesh.new(); add_poly(bm, DRIVE, 0.035); mesh_obj('Driveway', bm, M_DRIVE)
bm = bmesh.new()
for a, b in ((DRIVE[1], DRIVE[2]), (DRIVE[2], DRIVE[3]), (DRIVE[4], DRIVE[5]), (DRIVE[5], DRIVE[0])):
    seg_box(bm, a, b, 0.18, 0.0, 0.14)
mesh_obj('DrivewayKerbs', bm, M_KERB)
bm = bmesh.new(); add_aabb(bm, GL, GR, FF + 4.4, FF + 3.6, 0.03, 0.09); mesh_obj('SpeedHump', bm, M_HUMP)
LAWN_Z0 = ROAD_EDGE - 0.9
lawn_parts = [[(FL - 6, LAWN_Z0), (GX - 25, LAWN_Z0), (GX - 9, MIDZ - 1), (GL - 0.8, FF), (FL - 6, FF)],
              [(GX + 13, LAWN_Z0), (FR + 6, LAWN_Z0), (FR + 6, FF), (GR + 0.8, FF), (GX + 8, MIDZ)]]
bm = bmesh.new()
for part in lawn_parts: add_poly(bm, part, 0.012)
lawn = mesh_obj('MownLawn', bm, M_LAWN)
LAWN_GRASS = list(import_plants('grass_bermuda_01').values())
for c in LAWN_GRASS: log2('lawn grass', c.name, 'h', round(c['height'], 3))
def lift_colour(m_, value=1.7, sat=1.15, hue=0.5):
    """Brighten + green a scanned plant material (fresh mown lawn, not the dark dry scan)."""
    p_ = m_.node_tree.nodes.get('Principled BSDF')
    if not p_ or not p_.inputs['Base Color'].is_linked: return
    N_ = m_.node_tree.nodes; L_ = m_.node_tree.links; src = p_.inputs['Base Color'].links[0].from_socket
    hs = N_.new('ShaderNodeHueSaturation'); hs.inputs['Value'].default_value = value
    hs.inputs['Saturation'].default_value = sat; hs.inputs['Hue'].default_value = hue
    L_.new(src, hs.inputs['Color']); L_.new(hs.outputs['Color'], p_.inputs['Base Color'])
for m_ in bpy.data.materials:
    if 'bermuda' in m_.name.lower():
        leafy(m_, float(os.environ.get('BAAZ_LAWN_TRANS', '0.6'))); lift_colour(m_, float(os.environ.get('BAAZ_LAWN_VAL', '1.6')))
        pb = m_.node_tree.nodes['Principled BSDF']; pb.inputs['Sheen Weight'].default_value = 0.7
        pb.inputs['Sheen Tint'].default_value = (0.85, 0.95, 0.6, 1); pb.inputs['Specular IOR Level'].default_value = 0.6
LAWN_D = float(os.environ.get('BAAZ_LAWN_DENSITY', '650'))
LAWN_GRASS = [c for c in LAWN_GRASS if 'dead' not in c.name and 'single' not in c.name]   # fresh, even turf
LAWN_S = float(os.environ.get('BAAZ_LAWN_SCALE', '0.32'))
if LAWN_D > 0: add_scatter(lawn, LAWN_GRASS, LAWN_D, LAWN_S * 0.8, LAWN_S * 1.3, 31)
# yellow bay lines in front of the docks (between bays) + a walkway line along the dock face
bm = bmesh.new()
for n in range(DK['count'] + 1):
    x = bay_x(1) - DK['spacing'] / 2 + n * DK['spacing']
    add_aabb(bm, x - 0.06, x + 0.06, WF + 18.0, WF + 1.4, 0.025, 0.03)
add_aabb(bm, bay_x(DK['count']) + DK['spacing'] / 2, bay_x(1) - DK['spacing'] / 2, WF + 1.4, WF + 1.25, 0.025, 0.03)
mesh_obj('BayLines', bm, M_BAYLINE)
log2('ground ready')

# ------------------------------------------------------------------ WAREHOUSE
bm = bmesh.new()   # material 0 = cladding, 1 = plinth concrete
add_aabb(bm, WL, WR, WB, WF, DOCK_H, EAVE, 0)
add_aabb(bm, WL - 0.15, WR + 0.15, WB - 0.15, WF + 0.15, 0, DOCK_H, 1)
mesh_obj('Warehouse', bm, [M_CLAD, M_PLINTH])
bm = bmesh.new()   # parapet band (navy) all round, hides the low roof like a real distribution centre
for (x0, x1, z0, z1) in ((WL - 0.25, WR + 0.25, WF + 0.25, WF), (WL - 0.25, WR + 0.25, WB, WB - 0.25),
                         (WL - 0.25, WL, WB, WF), (WR, WR + 0.25, WB, WF)):
    add_aabb(bm, x0, x1, z0, z1, EAVE - 1.1, EAVE + 0.6)
mesh_obj('Parapet', bm, M_FASCIA)
bm = bmesh.new()
ZC = (WF + WB) / 2
for z_e in (WF, WB):
    vs = [bm.verts.new(B(WL, EAVE, z_e)), bm.verts.new(B(WR, EAVE, z_e)), bm.verts.new(B(WR, RIDGE - 1.2, ZC)), bm.verts.new(B(WL, RIDGE - 1.2, ZC))]
    f = bm.faces.new(vs)
    if f.normal.z < 0: f.normal_flip()
mesh_obj('Roof', bm, M_ROOFM)
# lit strip windows (high level), down-pipes
bm = bmesh.new()
x = WL + 8
while x + 8 < WR - 4:
    add_aabb(bm, x, x + 8, WF + 0.05, WF - 0.02, 7.9, 8.8); x += 12
mesh_obj('StripWindows', bm, M_WINDOW)
bm = bmesh.new()
for i in range(int((WR - WL) / 24) + 1):
    xp = WL + 3 + i * 24
    if any(abs(xp - bay_x(n)) < 2.6 for n in range(1, DK['count'] + 1)): xp += 2.6
    add_cyl(bm, xp, WF + 0.25, 0.075, 0.1, EAVE - 0.9, 10)
mesh_obj('DownPipes', bm, M_GALV)
log2('warehouse shell ready')

# ------------------------------------------------------------------ DOCKS (x13) + canopy
bm_door = bmesh.new(); bm_sh = bmesh.new(); bm_y = bmesh.new(); bm_r = bmesh.new(); bm_lamp = bmesh.new(); bm_st = bmesh.new()
dw, dh = DK['doorWidth'], DK['doorHeight']
for n in range(1, DK['count'] + 1):
    x = bay_x(n)
    add_aabb(bm_door, x - dw / 2, x + dw / 2, WF + 0.03, WF - 0.05, DOCK_H, DOCK_H + dh)          # sectional door
    # dock shelter: side pads + head curtain, standing 0.55 m off the wall
    for s in (-1, 1):
        add_aabb(bm_sh, x + s * (dw / 2 + 0.05), x + s * (dw / 2 + 0.55), WF + 0.55, WF, DOCK_H + 0.1, DOCK_H + dh + 0.55)
        add_aabb(bm_y, x + s * (dw / 2 + 0.13), x + s * (dw / 2 + 0.2), WF + 0.56, WF + 0.5, DOCK_H + 0.2, DOCK_H + dh + 0.45)  # guide stripe
    add_aabb(bm_sh, x - dw / 2 - 0.55, x + dw / 2 + 0.55, WF + 0.55, WF, DOCK_H + dh + 0.05, DOCK_H + dh + 0.95)
    # bumpers + leveller lip (yellow edge)
    for s in (-1, 1): add_aabb(bm_r, x + s * 1.05 - 0.15, x + s * 1.05 + 0.15, WF + 0.3, WF + 0.15, 0.7, 1.15)
    add_aabb(bm_y, x - 1.2, x + 1.2, WF + 0.25, WF + 0.15, DOCK_H - 0.06, DOCK_H + 0.01)
    # dock lamp on a short arm (right of the door)
    add_aabb(bm_st, x + dw / 2 + 0.75, x + dw / 2 + 0.82, WF + 0.5, WF, 4.0, 4.07)
    add_aabb(bm_lamp, x + dw / 2 + 0.68, x + dw / 2 + 0.9, WF + 0.62, WF + 0.42, 3.9, 4.05)
mesh_obj('DockDoors', bm_door, M_DOOR); mesh_obj('DockShelters', bm_sh, M_SHELTER); mesh_obj('DockYellow', bm_y, M_YELLOW)
mesh_obj('DockBumpers', bm_r, M_RUBBER); mesh_obj('DockLampArms', bm_st, M_STEEL); mesh_obj('DockLamps', bm_lamp, M_LAMP)
# canopy over the dock row (steel deck on brackets) with downlights underneath
cx0, cx1 = bay_x(DK['count']) - 3.2, bay_x(1) + 3.2
bm = bmesh.new()
add_aabb(bm, cx0, cx1, WF + 3.4, WF, 5.75, 5.95)
add_aabb(bm, cx0, cx1, WF + 3.45, WF + 3.3, 5.6, 6.0)                                           # front fascia
x = cx0
while x <= cx1 + 0.01:
    seg_box(bm, (x, WF), (x, WF + 3.3), 0.1, 5.55, 5.75)                         # steel brackets under the deck
    x += 6.0
mesh_obj('Canopy', bm, M_STEEL)
bm = bmesh.new()
for n in range(1, DK['count'] + 1): add_aabb(bm, bay_x(n) - 0.6, bay_x(n) + 0.6, WF + 2.0, WF + 1.8, 5.72, 5.75)
mesh_obj('CanopyDownlights', bm, M_LAMP)
# bay numbers above the canopy (navy plates, white digits)
bm = bmesh.new()
for n in range(1, DK['count'] + 1):
    x = bay_x(n); add_aabb(bm, x - 0.55, x + 0.55, WF + 0.06, WF + 0.02, 6.35, 7.15)
    cu = bpy.data.curves.new(f'num{n:02d}', 'FONT'); cu.body = f'{n:02d}'; cu.size = 0.62
    cu.align_x = 'CENTER'; cu.align_y = 'CENTER'; cu.extrude = 0.005
    t = bpy.data.objects.new(f'BayNumber{n:02d}', cu); C_CMP.objects.link(t)
    t.location = B(x, 6.75, WF + 0.075); t.rotation_euler = (math.radians(90), 0, 0)
    cu.materials.append(M_WHITE)
mesh_obj('BayPlates', bm, M_NUMPLATE)
log2('docks ready')

# ------------------------------------------------------------------ FENCE: galvanised posts, rails, chain-link
FH = CP['fenceHeight']
RUNS = [((FL, FF), (GL - 0.45, FF)), ((GR + 0.45, FF), (FR, FF)), ((FL, FF), (FL, FB)), ((FR, FF), (FR, FB)), ((FL, FB), (FR, FB))]
bm_p = bmesh.new(); bm_m = bmesh.new()
for (ax, az), (bx, bz) in RUNS:
    ln = math.hypot(bx - ax, bz - az); n = max(1, round(ln / 3))
    for i in range(n + 1):
        add_cyl(bm_p, ax + (bx - ax) * i / n, az + (bz - az) * i / n, 0.045, 0, FH + 0.08, 10)
    for y in (FH, 0.1): seg_box(bm_p, (ax, az), (bx, bz), 0.042, y - 0.021, y + 0.021)
    seg_box(bm_m, (ax, az), (bx, bz), 0.004, 0.08, FH)
mesh_obj('FencePosts', bm_p, M_GALV); mesh_obj('ChainLink', bm_m, M_FENCE)

# ------------------------------------------------------------------ GATE: pillars, ONE boom barrier (closed), cabin
bm = bmesh.new(); bm_cap = bmesh.new()
for x in (GL - 0.45, GR + 0.45):
    add_box(bm, x, G['z'], 0, 0.3, 0.3, 0, 2.8); add_box(bm_cap, x, G['z'], 0, 0.36, 0.36, 2.8, 3.05)
mesh_obj('GatePillars', bm, M_PLASTER); mesh_obj('GatePillarCaps', bm_cap, M_FASCIA)
pivot_x, pivot_z = GR + 0.25, G['z'] - 1.0
bm = bmesh.new(); add_box(bm, pivot_x + 0.3, pivot_z, 0, 0.22, 0.2, 0, 1.15); mesh_obj('BarrierHousing', bm, M_BOXYEL)
bm = bmesh.new(); add_box(bm, pivot_x + 0.3, pivot_z, 0, 0.24, 0.22, 1.15, 1.2); mesh_obj('BarrierHousingTop', bm, M_RUBBER)
arm_len = G['barrierArmLength']
bm = bmesh.new()
add_box(bm, pivot_x - arm_len / 2, pivot_z, 0, arm_len / 2, 0.045, 0.98, 1.1)
mesh_obj('BoomArm', bm, M_ARM)
bm = bmesh.new()                                                     # arm rest (fork post)
add_box(bm, pivot_x - arm_len + 0.25, pivot_z, 0, 0.05, 0.05, 0, 0.95)
for s in (-1, 1): add_box(bm, pivot_x - arm_len + 0.25, pivot_z + s * 0.08, 0, 0.03, 0.015, 0.95, 1.12)
mesh_obj('ArmRest', bm, M_GALV)
SCB = G['securityCabin']; sx, sy, sz = SCB['size']; cxc, czc = SCB['centreX'], SCB['z']
bm = bmesh.new(); add_box(bm, cxc, czc, 0, sx / 2, sz / 2, 0.15, sy); mesh_obj('CabinWalls', bm, M_PLASTER)
bm = bmesh.new(); add_box(bm, cxc, czc, 0, sx / 2 + 0.4, sz / 2 + 0.4, sy, sy + 0.25); mesh_obj('CabinRoof', bm, M_FASCIA)
bm = bmesh.new(); add_box(bm, cxc, czc, 0, sx / 2 + 0.1, sz / 2 + 0.1, 0, 0.15); mesh_obj('CabinBase', bm, M_KERB)
bm = bmesh.new()
add_aabb(bm, cxc - sx / 2 + 0.3, cxc + sx / 2 - 0.3, czc + sz / 2 + 0.02, czc + sz / 2, 1.1, 2.1)     # road-facing window
add_aabb(bm, cxc - sx / 2 - 0.02, cxc - sx / 2, czc - sz / 2 + 0.3, czc + sz / 2 - 0.3, 1.1, 2.1)     # gate-facing window
mesh_obj('CabinWindows', bm, M_GLASS)
# yard light poles (lights on: dusk) - galvanised, tapered, LED heads + real spot lights
bm = bmesh.new(); bm_l = bmesh.new()
POLES = [(x, FF - 3) for x in (-200, -165, -130, -95, -12, 12)]
for (x, z) in POLES:
    add_cyl(bm, x, z, 0.11, 0, 10, 12, r1=0.06)
    seg_box(bm, (x, z), (x, z - 1.6), 0.07, 9.85, 9.95)
    add_aabb(bm_l, x - 0.18, x + 0.18, z - 1.25, z - 1.95, 9.75, 9.85)
    sp = bpy.data.lights.new(f'YardLight{x}', 'SPOT'); sp.energy = float(os.environ.get('BAAZ_YARD_W', '900'))
    sp.color = (1.0, 0.84, 0.64); sp.spot_size = math.radians(120); sp.spot_blend = 0.6; sp.shadow_soft_size = 0.25
    so_ = bpy.data.objects.new(f'YardLight{x}', sp); C_CMP.objects.link(so_)
    so_.location = B(x, 9.7, z - 1.6); so_.rotation_euler = (0, 0, 0)        # pointing straight down (-Z)
mesh_obj('LightPoles', bm, M_GALV); mesh_obj('LightHeads', bm_l, M_LAMP)
log2('fence + gate + cabin + lights ready')

# ------------------------------------------------------------------ optional clay trucks (Step 3 replaces them)
M_TRUCK = solid('ClayTruck', (0.6, 0.62, 0.65), 0.65); M_TDARK = solid('ClayTruckDark', (0.05, 0.05, 0.055), 0.7)
M_HERO = solid('ClayHero', (0.95, 0.38, 0.05), 0.5)
def truck(name, p, body_mat):
    bm_b = bmesh.new(); bm_d = bmesh.new()
    h, th = p['heading'], p['tHeading']; hw = TK['width'] / 2
    def at(x, z, hd, d): return x + math.cos(hd) * d, z + math.sin(hd) * d
    front = TK['wheelbase'] + TK['frontAxle']
    cx, cz = at(p['x'], p['z'], h, front - TK['cabLength'] / 2); add_box(bm_b, cx, cz, h, TK['cabLength'] / 2, hw, 0.55, TK['cabHeight'])
    cx, cz = at(p['x'], p['z'], h, (front - TK['cabLength'] - TK['tractorRearOverhang']) / 2)
    add_box(bm_d, cx, cz, h, (front - TK['cabLength'] + TK['tractorRearOverhang']) / 2, hw - 0.1, 0.5, 1.25)
    for d in (TK['wheelbase'], 0.65, -0.65):
        cx, cz = at(p['x'], p['z'], h, d); add_box(bm_d, cx, cz, h, TK['wheelRadius'], hw, 0.0, 2 * TK['wheelRadius'])
    ahead, behind = TK['trailerLen'] + TK['containerFrontAhead'], TK['trailerRearOverhang']
    cx, cz = at(p['tx'], p['tz'], th, (ahead - behind) / 2)
    add_box(bm_b, cx, cz, th, (ahead + behind) / 2, hw, TK['containerBaseHeight'], TK['containerBaseHeight'] + TK['containerHeight'])
    add_box(bm_d, cx, cz, th, (ahead + behind) / 2, hw - 0.15, 0.95, TK['containerBaseHeight'])
    for d in (-1.3, 0.0, 1.3):
        cx, cz = at(p['tx'], p['tz'], th, d); add_box(bm_d, cx, cz, th, TK['wheelRadius'], hw, 0.0, 2 * TK['wheelRadius'])
    mesh_obj(name, bm_b, body_mat, C_TRK); mesh_obj(name + '_dark', bm_d, M_TDARK, C_TRK)
if os.environ.get('BAAZ_TRUCKS') == 'clay':
    for n in POSES['fleetBays']: truck(f'Truck_bay{n:02d}', POSES['bayParkedPose'][str(n)], M_TRUCK)
    truck('Hero_parked', POSES['bayParkedPose'][str(POSES['heroBay'])], M_HERO)
    log2('clay trucks on')
if os.environ.get('BAAZ_TRUCKS') == 'real':
    # Step 3 truck model: 12 fleet trucks parked at their docks + the hero at one moment of its drive
    exec(open(os.path.join(HERE, 'truck_model.py'), encoding='utf-8').read())
    def real_truck(name, pose):
        parts = build_truck(name, C_TRK); place_truck(parts, pose); return parts
    for n in POSES['fleetBays']: real_truck(f'Fleet{n:02d}', POSES['bayParkedPose'][str(n)])
    _fwd = [q for q in POSES['hero']['poses'] if not q['reverse']]
    _hero_at = {
        'road': lambda: next(q for q in _fwd if q['x'] >= -140),
        'gate': lambda: next(q for q in _fwd if q['heading'] <= math.radians(-79)),
        'parked': lambda: POSES['bayParkedPose'][str(POSES['heroBay'])],
    }
    HERO_AT = os.environ.get('BAAZ_HERO', 'gate')
    if HERO_AT in _hero_at: real_truck('Hero', _hero_at[HERO_AT]())
    for m_ in set(TRUCK_MATS.values()): add_haze(m_)
    log2('real trucks on: fleet', len(POSES['fleetBays']), '+ hero at', HERO_AT)

for m in NEW_MATS: add_haze(m)

# ------------------------------------------------------------------ inspection camera (detail check only)
if os.environ.get('BAAZ_CAM') == 'inspect':
    ci = bpy.data.cameras.new('Inspect'); ci.lens = 35; ci.clip_end = 3000
    co_i = bpy.data.objects.new('Inspect', ci); C_ENV.objects.link(co_i)
    eye, look = B(-22, 1.7, -24), B(-58, 3.0, WF)
    co_i.location = eye; co_i.rotation_euler = (look - eye).to_track_quat('-Z', 'Y').to_euler()
    sc.camera = co_i

stamp = time.strftime('%H%M')
tag = 'inspect' if os.environ.get('BAAZ_CAM') == 'inspect' else ({'clay': 'trucks', 'real': 'real-' + os.environ.get('BAAZ_HERO', 'gate')}.get(os.environ.get('BAAZ_TRUCKS'), 'empty'))
sc.render.filepath = os.path.join(OUT2, f'step2_detail_{tag}_{MODE}_{stamp}.png')
if not os.environ.get('BAAZ_STEP2_LIB'):     # step4 execs this file as a library and renders itself
    render_shot(None)
