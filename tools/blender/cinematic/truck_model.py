# BAAZ fleet truck for the Cycles renders: cab-over 6x4 tractor + skeletal tri-axle trailer + 40 ft container.
# Library: exec() it after step1_environment.py (needs bpy, bmesh, math, os, ROOT, add_haze). Then:
#     parts = build_truck('Hero', collection)                -> dict with 'tractor', 'trailer' empties, wheels, lights
#     place_truck(parts, pose)                               -> pose from cinematic/data/hero_poses.json
# Truck space (Blender, Z up): +X forward, +Y = truck's LEFT, origin of the tractor = rear tandem centre on the
# ground (= the simulation's tractor pose point), origin of the trailer = tri-axle centre (= sim trailer point).
# Measurements match src/sim/trajectory.ts TRUCK. Generic cab-over design: no real manufacturer's styling or logos.
# Branding only on the container side walls (decal from tools/make_branding.py).

from mathutils import Matrix, Vector

T_WB, T_FRONT, T_KP, T_TL, T_TR_OVER, T_CF_AHEAD = 4.1, 1.25, 0.4, 8.95, 2.14, 1.1
T_WR = 0.516                               # loaded radius: tyre (0.523) squats ~7 mm on the road
X_BUMPER = T_WB + T_FRONT                 # 5.35
CAB_X0, CAB_X1 = X_BUMPER - 2.3, X_BUMPER - 0.05
CAB_Z0, CAB_Z1 = 1.05, 3.22
CAB_HW = 1.22
CT_X0, CT_X1 = -T_TR_OVER, T_TL + T_CF_AHEAD      # container, trailer space: -2.14 .. 10.05
CT_Z0, CT_Z1, CT_HW = 1.4, 3.99, 1.219
DECAL_W, DECAL_H, DECAL_Z0 = 11.6, 2.3, 1.58      # must match tools/make_branding.py
NAVY_LIN = (0.0030, 0.0232, 0.155)                # #0a2a6e in linear

TRUCK_MATS = {}
def _tm(key, maker):
    if key not in TRUCK_MATS:
        TRUCK_MATS[key] = maker()
        if 'add_haze' in globals(): pass          # haze is added by the caller once all materials exist
    return TRUCK_MATS[key]

def _solid(name, rgb, rough, metal=0.0, coat=0.0, emit=None, strength=0.0, transmission=0.0, ior=1.45, alpha=1.0, spec=0.5):
    m = bpy.data.materials.new(name); m.use_nodes = True; p = m.node_tree.nodes['Principled BSDF']
    p.inputs['Base Color'].default_value = (*rgb, 1); p.inputs['Roughness'].default_value = rough
    p.inputs['Metallic'].default_value = metal; p.inputs['Specular IOR Level'].default_value = spec
    if coat: p.inputs['Coat Weight'].default_value = coat; p.inputs['Coat Roughness'].default_value = 0.06
    if emit: p.inputs['Emission Color'].default_value = (*emit, 1); p.inputs['Emission Strength'].default_value = strength
    if transmission: p.inputs['Transmission Weight'].default_value = transmission; p.inputs['IOR'].default_value = ior
    if alpha < 1: p.inputs['Alpha'].default_value = alpha
    return m

def _weathered(m, streak=0.18, dirt=0.25, z_dirt=(1.2, 2.2), white_paint=False):
    """Rain streaks (vertical noise) + road grime towards the bottom, in object space."""
    nt = m.node_tree; N = nt.nodes; L = nt.links; p = N['Principled BSDF']
    tc = N.new('ShaderNodeTexCoord')
    st = N.new('ShaderNodeMapping'); st.inputs['Scale'].default_value = (4.0, 4.0, 0.25); L.new(tc.outputs['Object'], st.inputs['Vector'])
    nz = N.new('ShaderNodeTexNoise'); nz.inputs['Scale'].default_value = 3.0; nz.inputs['Detail'].default_value = 5; L.new(st.outputs['Vector'], nz.inputs['Vector'])
    sr = N.new('ShaderNodeMapRange'); sr.inputs['From Min'].default_value = 0.5; sr.inputs['From Max'].default_value = 0.8
    sr.inputs['To Min'].default_value = 1.0; sr.inputs['To Max'].default_value = 1.0 - streak; L.new(nz.outputs['Fac'], sr.inputs['Value'])
    sep = N.new('ShaderNodeSeparateXYZ'); L.new(tc.outputs['Object'], sep.inputs['Vector'])
    dz = N.new('ShaderNodeMapRange'); dz.inputs['From Min'].default_value = z_dirt[1]; dz.inputs['From Max'].default_value = z_dirt[0]
    dz.inputs['To Min'].default_value = 1.0; dz.inputs['To Max'].default_value = 1.0 - dirt; L.new(sep.outputs['Z'], dz.inputs['Value'])
    mul = N.new('ShaderNodeMath'); mul.operation = 'MULTIPLY'; L.new(sr.outputs['Result'], mul.inputs[0]); L.new(dz.outputs['Result'], mul.inputs[1])
    c3 = N.new('ShaderNodeCombineXYZ')
    for s in 'XYZ': L.new(mul.outputs[0], c3.inputs[s])
    mix = N.new('ShaderNodeMix'); mix.data_type = 'RGBA'; mix.blend_type = 'MULTIPLY'; mix.inputs['Factor'].default_value = 1
    base = p.inputs['Base Color']
    if base.is_linked: L.new(base.links[0].from_socket, mix.inputs['A'])
    else: mix.inputs['A'].default_value = base.default_value
    if white_paint:   # dirt on white reads brownish grey
        tintm = N.new('ShaderNodeMix'); tintm.data_type = 'RGBA'; tintm.blend_type = 'MULTIPLY'
        inv = N.new('ShaderNodeMath'); inv.operation = 'SUBTRACT'; inv.inputs[0].default_value = 1.0; L.new(mul.outputs[0], inv.inputs[1])
        L.new(inv.outputs[0], tintm.inputs['Factor']); tintm.inputs['B'].default_value = (0.82, 0.74, 0.62, 1)
        L.new(mix.outputs['Result'], tintm.inputs['A']); L.new(c3.outputs['Vector'], mix.inputs['B'])
        L.new(tintm.outputs['Result'], p.inputs['Base Color'])
    else:
        L.new(c3.outputs['Vector'], mix.inputs['B']); L.new(mix.outputs['Result'], p.inputs['Base Color'])
    return m

# ------------------------------------------------------------------ real-world wear from CC0 scans (Poly Haven), box-projected
TEX_DIR = os.path.join(ROOT, 'tools', '.cache', 'cinematic', 'textures')
def _img(N, L, set_id, kind, vec, data=False):
    n = N.new('ShaderNodeTexImage'); n.image = bpy.data.images.load(os.path.join(TEX_DIR, set_id, f'{kind}.jpg'), check_existing=True)
    if data: n.image.colorspace_settings.name = 'Non-Color'
    n.projection = 'BOX'; n.projection_blend = 0.25
    L.new(vec, n.inputs['Vector']); return n
def _objvec(N, L, size, offset=(0.0, 0.0, 0.0)):
    tc = N.new('ShaderNodeTexCoord'); mp = N.new('ShaderNodeMapping')
    mp.inputs['Scale'].default_value = (1 / size,) * 3; mp.inputs['Location'].default_value = offset
    L.new(tc.outputs['Object'], mp.inputs['Vector']); return mp.outputs['Vector'], tc.outputs['Object']
def _lum(N, L, col):
    bw = N.new('ShaderNodeRGBToBW'); L.new(col, bw.inputs['Color']); return bw.outputs['Val']
def _range(N, L, v, a, b, c=0.0, d=1.0, clamp=True):
    r = N.new('ShaderNodeMapRange'); r.clamp = clamp
    r.inputs['From Min'].default_value = a; r.inputs['From Max'].default_value = b; r.inputs['To Min'].default_value = c; r.inputs['To Max'].default_value = d
    L.new(v, r.inputs['Value']); return r.outputs['Result']
def _noise(N, L, vec, scale, detail=6, rough=0.55):
    n = N.new('ShaderNodeTexNoise'); n.inputs['Scale'].default_value = scale; n.inputs['Detail'].default_value = detail
    n.inputs['Roughness'].default_value = rough; L.new(vec, n.inputs['Vector']); return n.outputs['Fac']
def _mix(N, L, a, b, fac, blend='MIX'):
    m = N.new('ShaderNodeMix'); m.data_type = 'RGBA'; m.blend_type = blend
    for sock, v in (('A', a), ('B', b)):
        if isinstance(v, tuple): m.inputs[sock].default_value = v
        else: L.new(v, m.inputs[sock])
    if isinstance(fac, (int, float)): m.inputs['Factor'].default_value = fac
    else: L.new(fac, m.inputs['Factor'])
    return m.outputs['Result']
def _base(N, L, p):
    bc = p.inputs['Base Color']
    return bc.links[0].from_socket if bc.is_linked else tuple(bc.default_value)
def _add_bump(N, L, p, height, strength, dist):
    """Chain a bump under whatever normal the material already has."""
    bp = N.new('ShaderNodeBump'); bp.inputs['Strength'].default_value = strength; bp.inputs['Distance'].default_value = dist
    L.new(height, bp.inputs['Height'])
    if p.inputs['Normal'].is_linked:
        top = p.inputs['Normal'].links[0].from_node
        if top.bl_idname == 'ShaderNodeBump' and not top.inputs['Normal'].is_linked:
            L.new(bp.outputs['Normal'], top.inputs['Normal']); return
    L.new(bp.outputs['Normal'], p.inputs['Normal'])

def _container_wear(m, streak=1.0):
    """Container steel after years at sea: paint mottling (blue_metal_plate), patchy rust runs (rusty_painted_metal),
    coarse rust at the bottom rail and the corner posts (rust_coarse_01), shallow dents."""
    nt = m.node_tree; N = nt.nodes; L = nt.links; p = N['Principled BSDF']
    col = _base(N, L, p)
    v24, obj = _objvec(N, L, 2.4)
    bp_ = _img(N, L, 'blue_metal_plate', 'diff', v24)
    var = _range(N, L, _lum(N, L, bp_.outputs['Color']), 0.03, 0.06, 0.8, 1.15)
    vc = N.new('ShaderNodeCombineXYZ')
    for k in 'XYZ': L.new(var, vc.inputs[k])
    col = _mix(N, L, col, vc.outputs['Vector'], 1.0, 'MULTIPLY')
    v32, _ = _objvec(N, L, 3.2, (0.37, 0.0, 0.0))
    rp = _img(N, L, 'rusty_painted_metal', 'diff', v32)
    sm = _range(N, L, _lum(N, L, rp.outputs['Color']), 0.045, 0.02)
    patch = _range(N, L, _noise(N, L, obj, 0.35, 3), 0.5, 0.62)
    smask = _m(N, L, 'MULTIPLY', _m(N, L, 'MULTIPLY', sm, patch), 0.85 * streak)
    col = _mix(N, L, col, (0.045, 0.02, 0.01, 1), smask)
    rc = _img(N, L, 'rust_coarse_01', 'diff', v24)
    sep = N.new('ShaderNodeSeparateXYZ'); L.new(obj, sep.inputs['Vector'])
    bottom = _range(N, L, sep.outputs['Z'], CT_Z0 + 0.6, CT_Z0 + 0.05)
    ex = _m(N, L, 'MINIMUM', _m(N, L, 'ABSOLUTE', _m(N, L, 'SUBTRACT', sep.outputs['X'], CT_X0)),
            _m(N, L, 'ABSOLUTE', _m(N, L, 'SUBTRACT', sep.outputs['X'], CT_X1)))
    tcn = N.new('ShaderNodeTexCoord'); nsp = N.new('ShaderNodeSeparateXYZ'); L.new(tcn.outputs['Normal'], nsp.inputs['Vector'])
    sidef = _range(N, L, _m(N, L, 'ABSOLUTE', nsp.outputs['Y']), 0.5, 0.8)          # only the side walls near their ends
    near = _m(N, L, 'MAXIMUM', bottom, _m(N, L, 'MULTIPLY', _range(N, L, ex, 0.3, 0.03), sidef))
    rv = _m(N, L, 'ADD', _noise(N, L, obj, 2.5, 8), _m(N, L, 'MULTIPLY', near, 0.45))
    rm = _range(N, L, rv, 0.84, 0.9)
    col = _mix(N, L, col, _mix(N, L, rc.outputs['Color'], (0.55, 0.5, 0.48, 1), 1.0, 'MULTIPLY'), rm)
    L.new(col, p.inputs['Base Color'])
    wear = _m(N, L, 'MAXIMUM', rm, _m(N, L, 'MULTIPLY', smask, 0.6))
    L.new(_range(N, L, wear, 0.0, 1.0, p.inputs['Roughness'].default_value, 0.88), p.inputs['Roughness'])
    _add_bump(N, L, p, _noise(N, L, obj, 0.5, 2), 0.35, 0.012)
    return m

def _mud(m, z_top, amount=1.0):
    """Dried road mud thrown up by the wheels: full near the ground, broken up towards z_top (object space)."""
    nt = m.node_tree; N = nt.nodes; L = nt.links; p = N['Principled BSDF']
    col = _base(N, L, p)
    v, obj = _objvec(N, L, 0.9)
    mt = _img(N, L, 'brown_mud_dry', 'diff', v)
    mud = _mix(N, L, mt.outputs['Color'], (0.75, 0.72, 0.68, 1), 1.0, 'MULTIPLY')
    sep = N.new('ShaderNodeSeparateXYZ'); L.new(obj, sep.inputs['Vector'])
    h = _range(N, L, sep.outputs['Z'], z_top, 0.2)
    val = _m(N, L, 'ADD', _m(N, L, 'MULTIPLY', h, 0.8), _m(N, L, 'MULTIPLY', _noise(N, L, obj, 4.0, 10, 0.6), 0.6))
    mask = _range(N, L, val, 0.78, 0.98, 0.0, amount)
    wet = _m(N, L, 'MULTIPLY', _range(N, L, sep.outputs['Z'], z_top * 0.75, 0.3), _range(N, L, _noise(N, L, obj, 2.2, 4), 0.4, 0.6, 0.4, 1.0))
    col = _mix(N, L, col, mud, mask)
    col = _mix(N, L, col, (0.62, 0.62, 0.62, 1), wet, 'MULTIPLY')                  # damp = darker
    L.new(col, p.inputs['Base Color'])
    r0 = p.inputs['Roughness'].default_value
    if not p.inputs['Roughness'].is_linked:
        dry = _range(N, L, mask, 0.0, 1.0, r0, 0.95)
        L.new(_range(N, L, wet, 0.0, 1.0, 0.0, 1.0) if False else _m(N, L, 'SUBTRACT', dry, _m(N, L, 'MULTIPLY', wet, 0.45), clamp=True), p.inputs['Roughness'])
    return m

def _treadplate(m):
    """Aluminium diamond tread plate (metal_plate displacement as bump)."""
    nt = m.node_tree; N = nt.nodes; L = nt.links; p = N['Principled BSDF']
    v, obj = _objvec(N, L, 0.5)
    d = _img(N, L, 'metal_plate', 'disp', v, data=True)
    r = _img(N, L, 'metal_plate', 'rough', v, data=True)
    _add_bump(N, L, p, d.outputs['Color'], 0.8, 0.004)
    L.new(_range(N, L, r.outputs['Color'], 0.0, 1.0, 0.2, 0.55), p.inputs['Roughness'])
    return m

_SMUDGED = set()
def _smudge(m, amount=0.12, tone=0.05, size=1.3):
    """Real-world roughness variation (smudges, wipe marks, water spots) from a scanned roughness map
    (blue_metal_plate) + low-frequency tone variation, so no surface has one perfectly even sheen."""
    if m.name in _SMUDGED: return m
    _SMUDGED.add(m.name)
    nt = m.node_tree; N = nt.nodes; L = nt.links; p = N['Principled BSDF']
    v, obj = _objvec(N, L, size, (0.29, 0.53, 0.17))
    rt = _img(N, L, 'blue_metal_plate', 'rough', v, data=True)
    dv = _range(N, L, _lum(N, L, rt.outputs['Color']), 0.227, 0.341, -amount, amount, clamp=False)
    rs = p.inputs['Roughness']
    base = rs.links[0].from_socket if rs.is_linked else rs.default_value
    L.new(_m(N, L, 'ADD', base, dv, clamp=True), rs)
    t = _range(N, L, _noise(N, L, obj, 0.9, 3), 0.35, 0.65, 1.0 - tone, 1.0 + tone)
    tv = N.new('ShaderNodeCombineXYZ')
    for k in 'XYZ': L.new(t, tv.inputs[k])
    L.new(_mix(N, L, _base(N, L, p), tv.outputs['Vector'], 1.0, 'MULTIPLY'), p.inputs['Base Color'])
    if m.name.startswith(('T_Cab', 'T_Container', 'T_Bumper')):
        _add_bump(N, L, p, _noise(N, L, obj, 320.0, 2), 0.05, 0.0004)
    return m

def truck_materials():
    M = {}
    M['cab'] = _tm('cab', lambda: _mud(_weathered(_solid('T_CabWhite', (0.80, 0.81, 0.80), 0.28, coat=0.9), 0.08, 0.18, (1.0, 1.8), True), 1.55))
    M['navy'] = _tm('navy', lambda: _solid('T_CabNavy', NAVY_LIN, 0.3, coat=0.8))
    M['plastic'] = _tm('plastic', lambda: _mud(_solid('T_BlackPlastic', (0.017, 0.017, 0.018), 0.6), 0.85, 0.8))
    M['grey'] = _tm('grey', lambda: _solid('T_DarkGrey', (0.09, 0.095, 0.1), 0.45, coat=0.2))
    M['chassis'] = _tm('chassis', lambda: _mud(_solid('T_Chassis', (0.025, 0.025, 0.026), 0.5, metal=0.3), 1.1, 0.7))
    M['alu'] = _tm('alu', lambda: _solid('T_Aluminium', (0.78, 0.79, 0.8), 0.22, metal=1.0))
    M['chrome'] = _tm('chrome', lambda: _solid('T_Chrome', (0.9, 0.9, 0.9), 0.06, metal=1.0))
    M['rim'] = _tm('rim', lambda: _rim_material())
    M['nut'] = _tm('nut', lambda: _solid('T_WheelNut', (0.72, 0.72, 0.7), 0.25, metal=1.0))
    M['drum'] = _tm('drum', lambda: _solid('T_BrakeDrum', (0.05, 0.04, 0.035), 0.7, metal=0.4))
    M['glass'] = _tm('glass', lambda: _solid('T_Glass', (0.6, 0.66, 0.66), 0.02, transmission=1.0, ior=1.52, spec=0.6))
    M['interior'] = _tm('interior', lambda: _solid('T_CabInterior', (0.03, 0.029, 0.028), 0.8))
    M['mirror'] = _tm('mirror', lambda: _solid('T_Mirror', (0.95, 0.95, 0.95), 0.0, metal=1.0))
    M['rubber'] = _tm('rubber', lambda: _tyre_material())
    M['head'] = _tm('head', lambda: _solid('L_Head', (0.9, 0.9, 0.9), 0.08, emit=(1.0, 0.95, 0.85), strength=0.0))
    M['indL'] = _tm('indL', lambda: _solid('L_IndicatorL', (0.9, 0.45, 0.02), 0.1, emit=(1.0, 0.45, 0.02), strength=0.0))
    M['indR'] = _tm('indR', lambda: _solid('L_IndicatorR', (0.9, 0.45, 0.02), 0.1, emit=(1.0, 0.45, 0.02), strength=0.0))
    M['tail'] = _tm('tail', lambda: _solid('L_Tail', (0.45, 0.01, 0.01), 0.1, emit=(1.0, 0.02, 0.01), strength=0.0))
    M['brake'] = _tm('brake', lambda: _solid('L_Brake', (0.55, 0.01, 0.01), 0.1, emit=(1.0, 0.02, 0.01), strength=0.0))
    M['reverse'] = _tm('reverse', lambda: _solid('L_Reverse', (0.85, 0.85, 0.85), 0.1, emit=(1.0, 1.0, 1.0), strength=0.0))
    M['amber'] = _tm('amber', lambda: _solid('T_AmberMarker', (0.85, 0.4, 0.02), 0.2, emit=(1.0, 0.5, 0.05), strength=0.0))
    M['ct_side'] = _tm('ct_side', lambda: _container_wear(_container_side_material()))
    M['ct_paint'] = _tm('ct_paint', lambda: _container_wear(_weathered(_solid('T_ContainerPaint', NAVY_LIN, 0.42, coat=0.1), 0.2, 0.25, (1.4, 2.4))))
    M['ct_steel'] = _tm('ct_steel', lambda: _solid('T_ContainerFittings', (0.02, 0.03, 0.08), 0.5, metal=0.3))
    M['reflector'] = _tm('reflector', lambda: _solid('T_Reflector', (0.7, 0.02, 0.01), 0.15, emit=(1, 0.05, 0.02), strength=0.0))
    M['bumper'] = _tm('bumper', lambda: _mud(_weathered(_solid('T_Bumper', (0.022, 0.023, 0.025), 0.55), 0.1, 0.3, (0.5, 1.1)), 0.95))
    M['lens'] = _tm('lens', lambda: _solid('T_LampLens', (0.9, 0.9, 0.9), 0.02, transmission=1.0, ior=1.49, spec=0.6))
    M['tread'] = _tm('tread', lambda: _treadplate(_solid('T_StepTread', (0.4, 0.41, 0.42), 0.35, metal=1.0)))
    for k, amt, tone in (('cab', 0.1, 0.03), ('navy', 0.1, 0.04), ('plastic', 0.15, 0.08), ('grey', 0.12, 0.06), ('chassis', 0.15, 0.1),
                         ('alu', 0.1, 0.05), ('chrome', 0.05, 0.02), ('bumper', 0.12, 0.08), ('ct_paint', 0.12, 0.0),
                         ('ct_side', 0.12, 0.0), ('ct_steel', 0.12, 0.08), ('nut', 0.1, 0.05), ('interior', 0.1, 0.1)):
        _smudge(M[k], amt, tone)
    return M

def _polar(N, L):
    """Object-space polar coordinates around the wheel axle (local Y): returns (radius, angle, y, object coords)."""
    tc = N.new('ShaderNodeTexCoord'); sep = N.new('ShaderNodeSeparateXYZ'); L.new(tc.outputs['Object'], sep.inputs['Vector'])
    ang = N.new('ShaderNodeMath'); ang.operation = 'ARCTAN2'; L.new(sep.outputs['Z'], ang.inputs[0]); L.new(sep.outputs['X'], ang.inputs[1])
    xz = N.new('ShaderNodeCombineXYZ'); L.new(sep.outputs['X'], xz.inputs['X']); L.new(sep.outputs['Z'], xz.inputs['Z'])
    ln = N.new('ShaderNodeVectorMath'); ln.operation = 'LENGTH'; L.new(xz.outputs['Vector'], ln.inputs[0])
    return ln.outputs['Value'], ang.outputs[0], sep.outputs['Y'], tc.outputs['Object']

def _m(N, L, op, a, b=None, clamp=False):
    n = N.new('ShaderNodeMath'); n.operation = op; n.use_clamp = clamp
    for i, v in enumerate((a, b)):
        if v is None: continue
        if isinstance(v, (int, float)): n.inputs[i].default_value = v
        else: L.new(v, n.inputs[i])
    return n.outputs[0]

def _tyre_material():
    """Truck tyre (295/80 R22.5 look): shoulder lugs + zig-zag sipes on the tread, rings and serrations on the
    sidewall (generic, no brand), worn slightly glossy tread, road dust on the sidewall."""
    m = _solid('T_Tyre', (0.022, 0.022, 0.024), 0.78, spec=0.4)
    nt = m.node_tree; N = nt.nodes; L = nt.links; p = N['Principled BSDF']
    r, ang, y, obj = _polar(N, L)
    ay = _m(N, L, 'ABSOLUTE', y)
    tread = _m(N, L, 'GREATER_THAN', r, 0.497)
    side = _m(N, L, 'SUBTRACT', 1.0, tread)
    lugc = _m(N, L, 'FRACT', _m(N, L, 'MULTIPLY', ang, 40 / (2 * math.pi)))
    lug = _m(N, L, 'MULTIPLY', _m(N, L, 'LESS_THAN', lugc, 0.3), _m(N, L, 'GREATER_THAN', ay, 0.088))
    zz = _m(N, L, 'PINGPONG', ay, 0.02)
    sc_ = _m(N, L, 'FRACT', _m(N, L, 'ADD', _m(N, L, 'MULTIPLY', ang, 80 / (2 * math.pi)), _m(N, L, 'MULTIPLY', zz, 18.0)))
    sipe = _m(N, L, 'MULTIPLY', _m(N, L, 'LESS_THAN', sc_, 0.07), _m(N, L, 'LESS_THAN', ay, 0.07))
    cut = _m(N, L, 'MULTIPLY', _m(N, L, 'MAXIMUM', lug, sipe), tread)
    ring1 = _m(N, L, 'LESS_THAN', _m(N, L, 'ABSOLUTE', _m(N, L, 'SUBTRACT', r, 0.452)), 0.004)
    ring2 = _m(N, L, 'LESS_THAN', _m(N, L, 'ABSOLUTE', _m(N, L, 'SUBTRACT', r, 0.33)), 0.005)
    serr_band = _m(N, L, 'MULTIPLY', _m(N, L, 'GREATER_THAN', r, 0.478), _m(N, L, 'LESS_THAN', r, 0.503))
    serr = _m(N, L, 'MULTIPLY', _m(N, L, 'LESS_THAN', _m(N, L, 'FRACT', _m(N, L, 'MULTIPLY', ang, 160 / (2 * math.pi))), 0.5), serr_band)
    # raised generic lettering in the band r 0.385..0.445 (reads correctly on both faces: u flips with the normal)
    tcl = N.new('ShaderNodeTexCoord'); nsp = N.new('ShaderNodeSeparateXYZ'); L.new(tcl.outputs['Normal'], nsp.inputs['Vector'])
    face = _m(N, L, 'GREATER_THAN', nsp.outputs['Y'], 0.0)
    u0 = _m(N, L, 'DIVIDE', ang, 2 * math.pi)
    uu = N.new('ShaderNodeMix'); uu.data_type = 'FLOAT'; L.new(face, uu.inputs['Factor'])
    L.new(_m(N, L, 'MULTIPLY', u0, -1.0), uu.inputs['A']); L.new(u0, uu.inputs['B'])
    vv = _m(N, L, 'DIVIDE', _m(N, L, 'SUBTRACT', r, 0.385), 0.06)
    uvl = N.new('ShaderNodeCombineXYZ'); L.new(uu.outputs['Result'], uvl.inputs['X']); L.new(vv, uvl.inputs['Y'])
    lt_ = N.new('ShaderNodeTexImage'); lt_.extension = 'CLIP'
    lt_.image = bpy.data.images.load(os.path.join(ROOT, 'cinematic', 'data', 'tyre_sidewall.png'), check_existing=True)
    lt_.image.colorspace_settings.name = 'Non-Color'; L.new(uvl.outputs['Vector'], lt_.inputs['Vector'])
    letters = lt_.outputs['Color']
    raised = _m(N, L, 'MULTIPLY', _m(N, L, 'ADD', _m(N, L, 'ADD', _m(N, L, 'MAXIMUM', ring1, ring2), _m(N, L, 'MULTIPLY', serr, 0.5)),
                                    _m(N, L, 'MULTIPLY', letters, 2.2)), side)
    h = _m(N, L, 'ADD', _m(N, L, 'SUBTRACT', 1.0, cut), _m(N, L, 'MULTIPLY', raised, 0.5))
    bp = N.new('ShaderNodeBump'); bp.inputs['Strength'].default_value = 1.0; bp.inputs['Distance'].default_value = 0.01
    L.new(h, bp.inputs['Height'])
    mn = N.new('ShaderNodeTexNoise'); mn.inputs['Scale'].default_value = 900; mn.inputs['Detail'].default_value = 2; L.new(obj, mn.inputs['Vector'])
    bp2 = N.new('ShaderNodeBump'); bp2.inputs['Strength'].default_value = 0.15; bp2.inputs['Distance'].default_value = 0.0005
    L.new(mn.outputs['Fac'], bp2.inputs['Height']); L.new(bp2.outputs['Normal'], bp.inputs['Normal'])
    L.new(bp.outputs['Normal'], p.inputs['Normal'])
    dn = N.new('ShaderNodeTexNoise'); dn.inputs['Scale'].default_value = 4; dn.inputs['Detail'].default_value = 3; L.new(obj, dn.inputs['Vector'])
    dm = N.new('ShaderNodeMapRange'); dm.inputs['From Min'].default_value = 0.42; dm.inputs['From Max'].default_value = 0.68
    dm.inputs['To Max'].default_value = 0.4; L.new(dn.outputs['Fac'], dm.inputs['Value'])
    dust = _m(N, L, 'MULTIPLY', dm.outputs['Result'], side)
    c1 = N.new('ShaderNodeMix'); c1.data_type = 'RGBA'; c1.inputs['A'].default_value = (0.026, 0.026, 0.027, 1)
    c1.inputs['B'].default_value = (0.05, 0.047, 0.044, 1); L.new(tread, c1.inputs['Factor'])      # worn, dusty tread
    cav = N.new('ShaderNodeMix'); cav.data_type = 'RGBA'; cav.inputs['B'].default_value = (0.008, 0.008, 0.009, 1)
    L.new(_m(N, L, 'MULTIPLY', cut, 0.85), cav.inputs['Factor']); L.new(c1.outputs['Result'], cav.inputs['A'])   # dark groove cavities
    c1 = cav
    c2 = N.new('ShaderNodeMix'); c2.data_type = 'RGBA'; c2.inputs['B'].default_value = (0.085, 0.077, 0.066, 1)
    L.new(c1.outputs['Result'], c2.inputs['A']); L.new(dust, c2.inputs['Factor']); L.new(c2.outputs['Result'], p.inputs['Base Color'])
    rg = N.new('ShaderNodeMapRange'); rg.inputs['To Min'].default_value = 0.8; rg.inputs['To Max'].default_value = 0.55; L.new(tread, rg.inputs['Value'])
    L.new(_m(N, L, 'ADD', rg.outputs['Result'], _m(N, L, 'MULTIPLY', dust, 0.15)), p.inputs['Roughness'])
    return m

def _rim_material():
    """Painted steel disc wheel: 10 real hand holes (alpha cut-outs), brake-dust grime towards the hub."""
    m = _solid('T_Rim', (0.4, 0.405, 0.41), 0.42, metal=0.55, coat=0.15)
    nt = m.node_tree; N = nt.nodes; L = nt.links; p = N['Principled BSDF']
    r, ang, y, obj = _polar(N, L)
    a10 = _m(N, L, 'SUBTRACT', _m(N, L, 'FRACT', _m(N, L, 'ADD', _m(N, L, 'MULTIPLY', ang, 10 / (2 * math.pi)), 0.5)), 0.5)
    arc = _m(N, L, 'DIVIDE', _m(N, L, 'MULTIPLY', _m(N, L, 'MULTIPLY', a10, 2 * math.pi / 10), r), 0.036)
    rad_ = _m(N, L, 'DIVIDE', _m(N, L, 'SUBTRACT', r, 0.207), 0.026)
    d = _m(N, L, 'ADD', _m(N, L, 'MULTIPLY', arc, arc), _m(N, L, 'MULTIPLY', rad_, rad_))
    hole = _m(N, L, 'MULTIPLY', _m(N, L, 'LESS_THAN', d, 1.0), _m(N, L, 'LESS_THAN', r, 0.25))
    gn = N.new('ShaderNodeTexNoise'); gn.inputs['Scale'].default_value = 22; gn.inputs['Detail'].default_value = 3; L.new(obj, gn.inputs['Vector'])
    near_hub = N.new('ShaderNodeMapRange'); near_hub.inputs['From Min'].default_value = 0.26; near_hub.inputs['From Max'].default_value = 0.1
    L.new(r, near_hub.inputs['Value'])
    g = _m(N, L, 'MULTIPLY', _m(N, L, 'ADD', near_hub.outputs['Result'], 0.3), gn.outputs['Fac'], clamp=True)
    gm = N.new('ShaderNodeMapRange'); gm.inputs['From Min'].default_value = 0.3; gm.inputs['From Max'].default_value = 0.55; L.new(g, gm.inputs['Value'])
    col = N.new('ShaderNodeMix'); col.data_type = 'RGBA'; col.inputs['A'].default_value = (0.4, 0.405, 0.41, 1)
    col.inputs['B'].default_value = (0.17, 0.1, 0.055, 1); L.new(gm.outputs['Result'], col.inputs['Factor']); L.new(col.outputs['Result'], p.inputs['Base Color'])
    ro = N.new('ShaderNodeMapRange'); ro.inputs['To Min'].default_value = 0.42; ro.inputs['To Max'].default_value = 0.75; L.new(gm.outputs['Result'], ro.inputs['Value'])
    L.new(ro.outputs['Result'], p.inputs['Roughness'])
    mt = N.new('ShaderNodeMapRange'); mt.inputs['To Min'].default_value = 0.55; mt.inputs['To Max'].default_value = 0.15; L.new(gm.outputs['Result'], mt.inputs['Value'])
    L.new(mt.outputs['Result'], p.inputs['Metallic'])
    out = next(n for n in N if n.bl_idname == 'ShaderNodeOutputMaterial')
    tr = N.new('ShaderNodeBsdfTransparent'); mx = N.new('ShaderNodeMixShader')
    L.new(hole, mx.inputs['Fac']); L.new(p.outputs['BSDF'], mx.inputs[1]); L.new(tr.outputs['BSDF'], mx.inputs[2])
    L.new(mx.outputs['Shader'], out.inputs['Surface'])
    return m

def _container_side_material():
    """Navy corrugated side wall + BAAZ decal projected in trailer object space (follows the corrugation).
    The decal reads correctly from both sides: on the +Y (left) side the image runs towards -X."""
    m = _weathered(_solid('T_ContainerSide', NAVY_LIN, 0.42, coat=0.1), 0.22, 0.25, (1.4, 2.4))
    nt = m.node_tree; N = nt.nodes; L = nt.links; p = N['Principled BSDF']
    paint = p.inputs['Base Color'].links[0].from_socket
    tc = N.new('ShaderNodeTexCoord'); sep = N.new('ShaderNodeSeparateXYZ'); L.new(tc.outputs['Object'], sep.inputs['Vector'])
    nsep = N.new('ShaderNodeSeparateXYZ'); L.new(tc.outputs['Normal'], nsep.inputs['Vector'])
    xc = (CT_X0 + CT_X1) / 2
    u1 = N.new('ShaderNodeMapRange'); u1.inputs['From Min'].default_value = xc - DECAL_W / 2; u1.inputs['From Max'].default_value = xc + DECAL_W / 2
    u1.clamp = False; L.new(sep.outputs['X'], u1.inputs['Value'])
    u2 = N.new('ShaderNodeMath'); u2.operation = 'SUBTRACT'; u2.inputs[0].default_value = 1.0; L.new(u1.outputs['Result'], u2.inputs[1])
    side = N.new('ShaderNodeMath'); side.operation = 'GREATER_THAN'; side.inputs[1].default_value = 0.0; L.new(nsep.outputs['Y'], side.inputs[0])
    u = N.new('ShaderNodeMix'); u.data_type = 'FLOAT'; L.new(side.outputs[0], u.inputs['Factor']); L.new(u1.outputs['Result'], u.inputs['A']); L.new(u2.outputs[0], u.inputs['B'])
    v = N.new('ShaderNodeMapRange'); v.inputs['From Min'].default_value = DECAL_Z0; v.inputs['From Max'].default_value = DECAL_Z0 + DECAL_H
    v.clamp = False; L.new(sep.outputs['Z'], v.inputs['Value'])
    uv = N.new('ShaderNodeCombineXYZ'); L.new(u.outputs['Result'], uv.inputs['X']); L.new(v.outputs['Result'], uv.inputs['Y'])
    img = N.new('ShaderNodeTexImage'); img.extension = 'CLIP'
    img.image = bpy.data.images.load(os.path.join(ROOT, 'cinematic', 'data', 'branding_side.png'), check_existing=True)
    L.new(uv.outputs['Vector'], img.inputs['Vector'])
    mix = N.new('ShaderNodeMix'); mix.data_type = 'RGBA'; L.new(img.outputs['Alpha'], mix.inputs['Factor'])
    L.new(paint, mix.inputs['A']); L.new(img.outputs['Color'], mix.inputs['B'])
    L.new(mix.outputs['Result'], p.inputs['Base Color'])
    # trapezoidal corrugation (pitch 278 mm, depth 36 mm) as a bump: same look, letters stay whole
    pitch = 0.278
    t = _m(N, L, 'FRACT', _m(N, L, 'DIVIDE', _m(N, L, 'SUBTRACT', sep.outputs['X'], CT_X0 + 0.17), pitch))
    v = _m(N, L, 'PINGPONG', t, 0.5)
    h = _m(N, L, 'DIVIDE', _m(N, L, 'SUBTRACT', v, 0.18), 0.14, clamp=True)
    bp = N.new('ShaderNodeBump'); bp.inputs['Strength'].default_value = 1.0; bp.inputs['Distance'].default_value = 0.036
    L.new(h, bp.inputs['Height']); L.new(bp.outputs['Normal'], p.inputs['Normal'])
    return m

# ------------------------------------------------------------------ geometry helpers (truck space, metres)
class Part:
    """Collects geometry per material, then becomes one object per material."""
    def __init__(self): self.bms = {}
    def bm(self, key):
        if key not in self.bms: self.bms[key] = bmesh.new()
        return self.bms[key]
    def box(self, key, x0, x1, y0, y1, z0, z1, bevel=0.0):
        b = self.bm(key)
        dims = (abs(x1 - x0), abs(y1 - y0), abs(z1 - z0))
        r = bmesh.ops.create_cube(b, size=1.0, matrix=Matrix.Translation(((x0 + x1) / 2, (y0 + y1) / 2, (z0 + z1) / 2)) @
                                  Matrix.Diagonal((*dims, 1)))
        if not bevel: bevel = min(0.012, 0.3 * min(dims))     # automatic small round-over on every edge
        edges = list({e for v in r['verts'] for e in v.link_edges})
        bmesh.ops.bevel(b, geom=edges, offset=bevel, segments=3, affect='EDGES', profile=0.5)
    def cyl(self, key, center, r, length, axis='X', segs=20, r2=None, caps=True):
        rot = {'X': Matrix.Rotation(math.pi / 2, 4, 'Y'), 'Y': Matrix.Rotation(math.pi / 2, 4, 'X'), 'Z': Matrix.Identity(4)}[axis]
        bmesh.ops.create_cone(self.bm(key), cap_ends=caps, segments=segs, radius1=r, radius2=r if r2 is None else r2, depth=length,
                              matrix=Matrix.Translation(center) @ rot)
    def quad(self, key, pts):
        b = self.bm(key); b.faces.new([b.verts.new(p) for p in pts])
    def build(self, name, M, coll_, parent=None, smooth_keys=()):
        objs = []
        for key, b in self.bms.items():
            me = bpy.data.meshes.new(f'{name}_{key}'); b.normal_update(); b.to_mesh(me); b.free()
            me.materials.append(M[key])
            for pl in me.polygons: pl.use_smooth = True                  # smooth bevels, flats stay crisp
            try: me.set_sharp_from_angle(angle=math.radians(50 if key in smooth_keys else 35))
            except Exception: pass
            o = bpy.data.objects.new(f'{name}_{key}', me); coll_.objects.link(o)
            if parent: o.parent = parent
            objs.append(o)
        self.bms = {}
        return objs

def lathe(b, profile, segs, center, flip=False):
    """Revolve (radius, y) profile points around the local Y axis at center. Profile order sets the normal side."""
    rings = []
    for i in range(segs):
        a = 2 * math.pi * i / segs
        ring = [b.verts.new((center[0] + r * math.cos(a), center[1] + y, center[2] + r * math.sin(a))) for r, y in profile]
        rings.append(ring)
    for i in range(segs):
        r0, r1 = rings[i], rings[(i + 1) % segs]
        for j in range(len(profile) - 1):
            q = (r0[j], r0[j + 1], r1[j + 1], r1[j]); b.faces.new(q[::-1] if flip else q)

_TYRE_HALF = [(0.5225, 0.0), (0.5225, 0.024), (0.5085, 0.025), (0.5085, 0.036), (0.5225, 0.037), (0.5225, 0.069), (0.5085, 0.07),
              (0.5085, 0.081), (0.5225, 0.082), (0.5225, 0.11), (0.521, 0.12), (0.516, 0.128), (0.508, 0.134), (0.497, 0.138),
              (0.48, 0.142), (0.44, 0.146), (0.4, 0.148), (0.36, 0.147), (0.33, 0.143), (0.31, 0.135), (0.298, 0.122), (0.29, 0.112)]
TYRE_PROFILE = [(r, -y) for r, y in reversed(_TYRE_HALF[1:])] + _TYRE_HALF          # y ascending over the tread
RIM_BARREL = [(0.302, -0.114), (0.293, -0.106), (0.27, -0.094), (0.262, -0.07), (0.262, 0.06), (0.27, 0.09), (0.284, 0.099),
              (0.294, 0.106), (0.302, 0.112), (0.299, 0.118), (0.289, 0.114)]
RIM_DISC = [(0.262, 0.042), (0.25, 0.046), (0.232, 0.053), (0.2, 0.06), (0.17, 0.064), (0.12, 0.065), (0.108, 0.07)]
HUB_CAP = [(0.108, 0.07), (0.1, 0.082), (0.088, 0.098), (0.07, 0.11), (0.045, 0.118), (0.02, 0.1205), (0.006, 0.121)]
_WHEEL_MESHES = {}

def wheel_obj(name, M, coll_, outward, dual=False):
    """One wheel (or a dual pair) under an empty at the wheel centre: tyre, steel disc rim with real hand holes,
    brake drum, hub cap, 10 nuts. outward = +1 (truck's left) / -1 (right). Meshes are shared between wheels."""
    key = (outward, dual)
    if key not in _WHEEL_MESHES:
        parts = Part()
        def one(yc, s):
            lathe(parts.bm('rubber'), [(r, y + yc) for r, y in TYRE_PROFILE], 120, (0, 0, 0))
            lathe(parts.bm('rim'), [(r, y * s + yc) for r, y in RIM_BARREL], 72, (0, 0, 0), flip=s < 0)
            lathe(parts.bm('rim'), [(r, y * s + yc) for r, y in RIM_DISC], 72, (0, 0, 0), flip=s < 0)
            lathe(parts.bm('grey'), [(r, y * s + yc) for r, y in HUB_CAP], 48, (0, 0, 0), flip=s < 0)
            parts.cyl('drum', (0, yc - 0.03 * s, 0), 0.215, 0.16, 'Y', 48)
            parts.cyl('grey', (0, yc + 0.121 * s, 0), 0.012, 0.003, 'Y', 12)
            for k in range(10):
                a = 2 * math.pi * k / 10
                cx, cz = 0.143 * math.cos(a), 0.143 * math.sin(a)
                parts.cyl('nut', (cx, yc + 0.08 * s, cz), 0.0165, 0.03, 'Y', 6)
                parts.cyl('nut', (cx, yc + 0.1 * s, cz), 0.012, 0.012, 'Y', 12, r2=0.006)
        if dual:
            one(0.16 * outward, outward); one(-0.16 * outward, -outward)
        else:
            one(0.0, outward)
        objs = parts.build(f'Wheel{"D" if dual else "S"}{"L" if outward > 0 else "R"}', M, coll_, smooth_keys=('rubber', 'rim', 'grey', 'drum'))
        _WHEEL_MESHES[key] = [o.data for o in objs]
        for o in objs: bpy.data.objects.remove(o)
    e = bpy.data.objects.new(name, None); coll_.objects.link(e); e.empty_display_size = 0.6
    for me in _WHEEL_MESHES[key]:
        o = bpy.data.objects.new(f'{name}_{me.name.split("_")[-1]}', me); coll_.objects.link(o); o.parent = e
    return e

# ------------------------------------------------------------------ tractor
def build_tractor(name, M, coll_):
    root = bpy.data.objects.new(name, None); coll_.objects.link(root); root.empty_display_type = 'ARROWS'
    P = Part()
    # chassis rails + crossmembers
    for s in (-1, 1): P.box('chassis', -1.25, 4.95, s * 0.38, s * 0.47, 0.78, 1.08)
    for x in (-1.1, 0.0, 1.2, 2.6, 4.3): P.box('chassis', x - 0.05, x + 0.05, -0.38, 0.38, 0.85, 1.02)
    # cab: rounded box, front face leaning back, slightly narrower at the roof
    b = P.bm('cab')
    r = bmesh.ops.create_cube(b, size=1.0, matrix=Matrix.Translation(((CAB_X0 + CAB_X1) / 2, 0, (CAB_Z0 + CAB_Z1) / 2)) @
                              Matrix.Diagonal((CAB_X1 - CAB_X0, 2 * CAB_HW, CAB_Z1 - CAB_Z0, 1)))
    for v in r['verts']:
        if v.co.z > (CAB_Z0 + CAB_Z1) / 2:
            v.co.y *= 0.965
            if v.co.x > (CAB_X0 + CAB_X1) / 2: v.co.x -= 0.16
    edges = list({e for v in r['verts'] for e in v.link_edges})
    bmesh.ops.bevel(b, geom=edges, offset=0.15, segments=5, affect='EDGES', profile=0.55)
    xf = lambda z: CAB_X1 + 0.005 - 0.16 * max(0.0, (z - (CAB_Z0 + CAB_Z1) / 2)) / ((CAB_Z1 - CAB_Z0) / 2)
    # roof fairing (deflector): wedge rising towards the back
    fb = P.bm('cab')
    v = [fb.verts.new(p) for p in [(CAB_X0 + 0.15, -1.12, CAB_Z1 - 0.02), (CAB_X1 - 0.35, -1.0, CAB_Z1 - 0.02), (CAB_X1 - 0.35, 1.0, CAB_Z1 - 0.02), (CAB_X0 + 0.15, 1.12, CAB_Z1 - 0.02),
                                   (CAB_X0 + 0.15, -1.08, CAB_Z1 + 0.62), (CAB_X0 + 0.75, -0.98, CAB_Z1 + 0.6), (CAB_X0 + 0.75, 0.98, CAB_Z1 + 0.6), (CAB_X0 + 0.15, 1.08, CAB_Z1 + 0.62)]]
    for f in ((0, 1, 2, 3), (4, 7, 6, 5), (0, 4, 5, 1), (1, 5, 6, 2), (2, 6, 7, 3), (3, 7, 4, 0)): fb.faces.new([v[i] for i in f])
    bmesh.ops.recalc_face_normals(fb, faces=fb.faces[:])
    for yy in (-0.6, -0.3, 0.0, 0.3, 0.6):
        P.box('amber', xf(3.15) - 0.1, xf(3.15) - 0.02, yy - 0.05, yy + 0.05, 3.16, 3.22)
    # windscreen (glass over a dark interior), gasket, sun visor, wipers
    z0w, z1w, yw = 2.0, 3.02, 1.07
    gz0, gz1, gy = z0w - 0.03, z1w + 0.03, yw + 0.03
    P.quad('glass', [(xf(gz0) - 0.03, -gy, gz0), (xf(gz0) - 0.03, gy, gz0), (xf(gz1) - 0.03, gy, gz1), (xf(gz1) - 0.03, -gy, gz1)])
    # cabin interior: dashboard, right-hand-drive steering wheel, two seats with headrests
    P.box('interior', CAB_X1 - 0.62, CAB_X1 - 0.34, -1.1, 1.1, 1.62, 2.06, bevel=0.03)
    P.box('interior', CAB_X1 - 0.5, CAB_X1 - 0.36, -0.85, -0.25, 2.06, 2.14, bevel=0.02)        # instrument hood
    sw = P.bm('interior'); tilt = Matrix.Translation((4.5, -0.55, 2.2)) @ Matrix.Rotation(math.radians(-55), 4, 'Y')
    bmesh.ops.create_cone(sw, cap_ends=False, segments=32, radius1=0.23, radius2=0.23, depth=0.035, matrix=tilt)
    bmesh.ops.create_cone(sw, cap_ends=True, segments=12, radius1=0.035, radius2=0.035, depth=0.5,
                          matrix=Matrix.Translation((4.68, -0.55, 2.08)) @ Matrix.Rotation(math.radians(-55), 4, 'Y'))
    for yy in (-0.55, 0.55):
        P.box('interior', 3.62, 4.2, yy - 0.28, yy + 0.28, 1.45, 1.62, bevel=0.04)                # seat base
        P.box('interior', 3.5, 3.66, yy - 0.27, yy + 0.27, 1.6, 2.35, bevel=0.04)                 # backrest
        P.box('interior', 3.5, 3.62, yy - 0.15, yy + 0.15, 2.42, 2.62, bevel=0.03)                # headrest
    for yy in (-0.5, 0.48):                                                                    # parked wipers
        P.box('plastic', xf(2.03) + 0.0, xf(2.03) + 0.02, yy - 0.45, yy + 0.45, 2.02, 2.04)
    # side windows + door seams + handles + navy accent band (both sides)
    for s in (-1, 1):
        yo = s * (CAB_HW + 0.004)
        yg = s * (CAB_HW - 0.04)
        P.quad('glass', [(4.04, yg, 2.05), (4.99, yg, 2.05), (4.99, yg, 2.96), (4.04, yg, 2.96)])
        P.box('plastic', 3.3, 3.315, yo - 0.006 * s, yo + 0.006 * s, 1.15, 3.0)              # door rear seam
        P.box('plastic', 3.3, 4.6, yo - 0.006 * s, yo + 0.006 * s, 1.16, 1.175)              # door bottom seam
        P.box('plastic', 4.6, 4.615, yo - 0.006 * s, yo + 0.006 * s, 1.16, 2.0)            # door front seam
        P.box('chrome', 3.42, 3.62, yo + 0.01 * s, yo + 0.03 * s, 1.88, 1.92)               # handle
        P.box('navy', CAB_X0 + 0.12, CAB_X1 - 0.1, yo, yo + 0.006 * s, 1.55, 1.72)          # accent stripe
        # mirrors: arm from the A-pillar, big main mirror + wide-angle mirror
        P.box('plastic', 5.0, 5.06, s * CAB_HW, s * (CAB_HW + 0.32), 2.86, 2.9)
        P.box('plastic', 5.0, 5.06, s * CAB_HW, s * (CAB_HW + 0.32), 2.02, 2.06)
        P.box('plastic', 4.94, 5.06, s * (CAB_HW + 0.3), s * (CAB_HW + 0.5), 2.0, 2.92, bevel=0.02)
        P.box('mirror', 4.93, 4.94, s * (CAB_HW + 0.32), s * (CAB_HW + 0.48), 2.05, 2.87)
        P.box('plastic', 5.05, 5.15, s * (CAB_HW + 0.25), s * (CAB_HW + 0.42), 1.72, 1.95, bevel=0.015)
        # steps (two) below the door, aluminium tread
        P.box('plastic', 3.12, 3.18, s * (CAB_HW - 0.28), s * (CAB_HW - 0.02), 0.38, 1.06)   # step hanger
        P.box('plastic', 3.62, 3.68, s * (CAB_HW - 0.28), s * (CAB_HW - 0.02), 0.38, 1.06)
        for zz in (0.45, 0.8):
            P.box('plastic', 3.12, 3.68, s * (CAB_HW - 0.28), s * (CAB_HW - 0.02), zz - 0.04, zz)
            P.box('tread', 3.14, 3.66, s * (CAB_HW - 0.27), s * (CAB_HW - 0.03), zz, zz + 0.012)
        P.box('chrome', 3.08, 3.11, s * (CAB_HW + 0.01), s * (CAB_HW + 0.04), 1.3, 2.6)       # grab handle
        # cab-side wind deflector behind the cab (closes the gap to the container)
        P.box('cab', CAB_X0 - 0.42, CAB_X0 + 0.02, s * (CAB_HW - 0.03), s * (CAB_HW + 0.0), 1.45, CAB_Z1 + 0.45)
        P.box('amber', CAB_X0 + 0.5, CAB_X0 + 0.62, s * 0.3, s * 0.4, CAB_Z1 + 0.58, CAB_Z1 + 0.62)
        # front wheel mudguard (arc over the front wheel)
        guard = P.bm('plastic'); ring_o, ring_i = [], []
        for k in range(13):
            a = math.radians(10 + 160 * k / 12)
            ring_o.append(guard.verts.new((T_WB + 0.66 * math.cos(a), s * (CAB_HW - 0.02), 0.53 + 0.66 * math.sin(a))))
            ring_i.append(guard.verts.new((T_WB + 0.66 * math.cos(a), s * (CAB_HW - 0.36), 0.53 + 0.66 * math.sin(a))))
        for k in range(12): guard.faces.new((ring_o[k], ring_o[k + 1], ring_i[k + 1], ring_i[k]))
    # front: black grille with chrome slats, navy badge bar (no text), headlamps in the cab corners, bumper with fog lamps
    P.box('plastic', CAB_X1 - 0.02, CAB_X1 + 0.025, -0.95, 0.95, 1.38, 1.94, bevel=0.03)
    for k in range(4):
        z = 1.46 + k * 0.122
        P.box('chrome', CAB_X1 + 0.025, CAB_X1 + 0.045, -0.9, 0.9, z, z + 0.034, bevel=0.008)
    P.box('navy', CAB_X1 + 0.0, CAB_X1 + 0.014, -1.0, 1.0, 1.965, 1.995)
    P.box('plastic', CAB_X1 - 0.03, CAB_X1 + 0.015, -1.12, 1.12, 1.05, 1.1)                    # shut line cab / bumper
    P.box('bumper', X_BUMPER - 0.25, X_BUMPER + 0.12, -1.24, 1.24, 0.5, 1.04, bevel=0.05)
    P.box('plastic', X_BUMPER - 0.05, X_BUMPER + 0.124, -0.72, 0.72, 0.6, 0.9, bevel=0.012)     # lower intake
    P.box('plastic', X_BUMPER - 0.1, X_BUMPER + 0.13, -1.0, 1.0, 0.48, 0.54)                    # air dam
    P.box('cab', X_BUMPER + 0.124, X_BUMPER + 0.13, -0.26, 0.26, 0.68, 0.8)                     # blank number plate
    for s in (-1, 1):
        P.box('plastic', CAB_X1 - 0.02, CAB_X1 + 0.03, s * 0.6, s * 1.1, 1.12, 1.34, bevel=0.015)   # lamp housing
        for yc_ in (0.71, 0.89):                                                                  # twin reflector bowls
            P.cyl('chrome', (CAB_X1 + 0.024, s * yc_, 1.215), 0.07, 0.012, 'X', 28)
            P.cyl('head', (CAB_X1 + 0.032, s * yc_, 1.215), 0.028, 0.01, 'X', 16)
        P.box('head', CAB_X1 + 0.026, CAB_X1 + 0.034, s * 0.63, s * 0.98, 1.3, 1.318)               # LED daytime strip
        P.box('indL' if s > 0 else 'indR', CAB_X1 + 0.022, CAB_X1 + 0.034, s * 1.0, s * 1.08, 1.14, 1.31)
        P.box('lens', CAB_X1 + 0.034, CAB_X1 + 0.044, s * 0.62, s * 1.09, 1.13, 1.33)              # clear lens
        P.cyl('chrome', (X_BUMPER + 0.122, s * 0.97, 0.74), 0.055, 0.012, 'X', 20)               # fog lamp
        P.cyl('lens', (X_BUMPER + 0.13, s * 0.97, 0.74), 0.057, 0.01, 'X', 20)
        P.box('plastic', CAB_X0 + 0.12, CAB_X1 - 0.18, s * (CAB_HW - 0.01), s * (CAB_HW + 0.012), 1.07, 1.3)  # lower side skirt
        P.box('amber', CAB_X0 + 0.3, CAB_X0 + 0.4, s * (CAB_HW + 0.008), s * (CAB_HW + 0.02), 1.3, 1.36)  # side marker
        P.box('indL' if s > 0 else 'indR', 4.6, 4.75, s * (CAB_HW + 0.005), s * (CAB_HW + 0.02), 1.38, 1.44)  # side repeater
    # behind the cab: fuel tank (right), battery box + air tanks (left), fifth wheel, rear mudguards, exhaust
    P.cyl('alu', (2.15, -0.93, 0.78), 0.3, 1.25, 'X', 40)
    for xx in (1.72, 2.58): P.cyl('chassis', (xx, -0.93, 0.78), 0.306, 0.05, 'X', 40)
    P.cyl('plastic', (2.35, -0.93, 1.08), 0.06, 0.04, 'Z', 16)
    for xx in (1.6, 2.7): P.box('chassis', xx - 0.03, xx + 0.03, -1.23, -0.62, 0.45, 1.1)
    P.box('grey', 1.55, 2.6, 0.62, 1.15, 0.5, 1.02, bevel=0.03)
    P.cyl('grey', (2.95, 0.75, 0.95), 0.12, 0.9, 'X', 16)
    P.box('chassis', -0.3, 1.1, -0.48, 0.48, 1.08, 1.2)
    P.cyl('chassis', (T_KP, 0, 1.24), 0.48, 0.08, 'Z', 32)
    for s in (-1, 1):
        P.box('plastic', -1.3, 1.3, s * 0.62, s * 1.27, 1.2, 1.24)                            # flat rear guard
        P.box('plastic', -1.3, -1.25, s * 0.66, s * 1.2, 0.28, 1.2)                           # mud flap
        P.box('chassis', 1.25, 1.3, s * 0.62, s * 1.27, 0.9, 1.22)
        P.box('tail', -1.3, -1.27, s * 0.9, s * 1.15, 0.95, 1.05)                             # tractor rear lamp
    P.cyl('alu', (2.95, -0.55, 2.4), 0.07, 2.4, 'Z', 14)                                     # exhaust stack behind the cab
    P.cyl('plastic', (2.95, -0.55, 3.62), 0.075, 0.04, 'Z', 14)
    objs = P.build(name, M, coll_, parent=root, smooth_keys=('cab',))
    cab_o = next(o for o in objs if o.name.endswith('_cab'))
    cuts = bpy.data.collections.new(f'{name}_Cutters'); coll_.children.link(cuts)
    def cutter(nm, x0, x1, y0, y1, z0, z1, mat):
        cb = bmesh.new(); bmesh.ops.create_cube(cb, size=1.0, matrix=Matrix.Translation(((x0 + x1) / 2, (y0 + y1) / 2, (z0 + z1) / 2)) @
                                               Matrix.Diagonal((x1 - x0, y1 - y0, z1 - z0, 1)))
        me = bpy.data.meshes.new(f'{name}_{nm}'); cb.to_mesh(me); cb.free(); me.materials.append(mat)
        o = bpy.data.objects.new(f'{name}_{nm}', me); cuts.objects.link(o); o.parent = root
        o.hide_render = True; o.display_type = 'WIRE'; o.visible_camera = False; o.visible_shadow = False
    cutter('CutCabin', CAB_X0 + 0.12, CAB_X1 - 0.32, -(CAB_HW - 0.07), CAB_HW - 0.07, CAB_Z0 + 0.3, CAB_Z1 - 0.1, M['interior'])
    cutter('CutWindscreen', CAB_X1 - 0.45, CAB_X1 + 0.3, -yw, yw, z0w, z1w, M['plastic'])
    cutter('CutSideWindows', 4.08, 4.95, -(CAB_HW + 0.3), CAB_HW + 0.3, 2.08, 2.93, M['plastic'])
    bo = cab_o.modifiers.new('windows', 'BOOLEAN'); bo.operation = 'DIFFERENCE'; bo.operand_type = 'COLLECTION'
    bo.collection = cuts; bo.solver = 'EXACT'; bo.material_mode = 'TRANSFER'
    for o in objs:
        if o.name.endswith('_cab'):
            o.modifiers.new('ws', 'WEIGHTED_NORMAL').keep_sharp = True
    wheels = {}
    wheels['FL'] = wheel_obj(f'{name}_WheelFL', M, coll_, 1); wheels['FL'].location = (T_WB, 1.03, T_WR)
    wheels['FR'] = wheel_obj(f'{name}_WheelFR', M, coll_, -1); wheels['FR'].location = (T_WB, -1.03, T_WR)
    for i, x in enumerate((0.65, -0.65)):
        for s, tag in ((1, 'L'), (-1, 'R')):
            w = wheel_obj(f'{name}_Axle{i + 1}{tag}', M, coll_, s, dual=True); w.location = (x, s * 0.93, T_WR); wheels[f'R{i + 1}{tag}'] = w
    for w in wheels.values(): w.parent = root
    return root, wheels

# ------------------------------------------------------------------ trailer + 40 ft container
def corrugated_wall(b, x0, x1, z0, z1, y, out, pitch=0.278, depth=0.036):
    """Side wall: trapezoidal corrugation along X (out = +1 for +Y wall, -1 for -Y wall)."""
    n = int(round((x1 - x0) / pitch)); pitch = (x1 - x0) / n
    xs, ys = [], []
    for i in range(n):
        xa = x0 + i * pitch
        for f, d in ((0.0, 0), (0.18, 0), (0.32, 1), (0.68, 1), (0.82, 0)):
            xs.append(xa + f * pitch); ys.append(y + out * depth * (d - 0.5))
    xs.append(x1); ys.append(y - out * depth * 0.5)
    bot = [b.verts.new((x, yy, z0)) for x, yy in zip(xs, ys)]
    top = [b.verts.new((x, yy, z1)) for x, yy in zip(xs, ys)]
    for i in range(len(xs) - 1):
        f = b.faces.new((bot[i], bot[i + 1], top[i + 1], top[i]))
        if (f.normal.y > 0) != (out > 0): f.normal_flip()

def corrugated_end(b, y0, y1, z0, z1, x, out, pitch=0.3, depth=0.04):
    n = int(round((y1 - y0) / pitch)); pitch = (y1 - y0) / n
    ys, xs = [], []
    for i in range(n):
        ya = y0 + i * pitch
        for f, d in ((0.0, 0), (0.2, 0), (0.3, 1), (0.7, 1), (0.8, 0)):
            ys.append(ya + f * pitch); xs.append(x + out * depth * (d - 0.5))
    ys.append(y1); xs.append(x - out * depth * 0.5)
    bot = [b.verts.new((xx, yy, z0)) for xx, yy in zip(xs, ys)]
    top = [b.verts.new((xx, yy, z1)) for xx, yy in zip(xs, ys)]
    for i in range(len(ys) - 1):
        f = b.faces.new((bot[i], bot[i + 1], top[i + 1], top[i]))
        if (f.normal.x > 0) != (out > 0): f.normal_flip()

def build_trailer(name, M, coll_):
    root = bpy.data.objects.new(name, None); coll_.objects.link(root); root.empty_display_type = 'ARROWS'
    P = Part()
    x0, x1, hw = CT_X0, CT_X1, CT_HW
    zr0, zr1 = CT_Z0 + 0.16, CT_Z1 - 0.13          # between bottom and top side rails
    for s in (-1, 1):
        yw = s * (hw - 0.02); xa, xb = x0 + 0.17, x1 - 0.17
        pts = [(xa, yw, zr0), (xb, yw, zr0), (xb, yw, zr1), (xa, yw, zr1)]
        P.quad('ct_side', pts if s < 0 else pts[::-1])
    corrugated_end(P.bm('ct_paint'), -hw + 0.16, hw - 0.16, zr0, zr1, x1 - 0.03, 1)
    P.box('ct_paint', x0 + 0.1, x1 - 0.1, -hw + 0.05, hw - 0.05, CT_Z1 - 0.06, CT_Z1 - 0.01)          # roof
    P.box('ct_paint', x0, x1, -hw + 0.05, hw - 0.05, CT_Z0, CT_Z0 + 0.04)                              # floor/base
    for s in (-1, 1):
        P.box('ct_paint', x0, x1, s * (hw - 0.09), s * hw, CT_Z0, zr0)                                  # bottom side rail
        P.box('ct_paint', x0, x1, s * (hw - 0.07), s * hw, zr1, CT_Z1)                                  # top side rail
        for xx in (x0, x1 - 0.17): P.box('ct_paint', xx, xx + 0.17, s * (hw - 0.17), s * hw, CT_Z0, CT_Z1)   # corner posts
        for xx in (x0, x1 - 0.18):                                                                     # corner castings + holes
            for zz in (CT_Z0, CT_Z1 - 0.12):
                P.box('ct_steel', xx, xx + 0.18, s * (hw - 0.16), s * (hw + 0.003), zz, zz + 0.12)
                P.box('plastic', xx + 0.05, xx + 0.13, s * (hw + 0.003), s * (hw + 0.006), zz + 0.03, zz + 0.09)
    P.box('ct_paint', x1 - 0.17, x1, -hw, hw, CT_Z0, zr0); P.box('ct_paint', x1 - 0.17, x1, -hw, hw, zr1, CT_Z1)
    # door end (rear, x0): two doors, 4 locking bars with cam keepers, hinges, handles, gasket line
    P.box('ct_paint', x0, x0 + 0.06, -hw + 0.12, hw - 0.12, zr0 - 0.08, zr1 + 0.06)
    for zz in (CT_Z0 + 0.55, CT_Z0 + 1.15, CT_Z0 + 1.75):
        P.box('ct_paint', x0 - 0.035, x0, -hw + 0.14, hw - 0.14, zz, zz + 0.07)                         # door ribs
    P.box('plastic', x0 - 0.04, x0, -0.006, 0.006, zr0 - 0.06, zr1 + 0.05)                               # centre gap
    for yb in (-0.95, -0.45, 0.45, 0.95):
        P.cyl('ct_steel', (x0 - 0.06, yb, (CT_Z0 + CT_Z1) / 2), 0.016, CT_Z1 - CT_Z0 - 0.2, 'Z', 8)
        for zz in (CT_Z0 + 0.12, CT_Z1 - 0.12): P.box('ct_steel', x0 - 0.08, x0, yb - 0.04, yb + 0.04, zz - 0.04, zz + 0.04)
        P.box('ct_steel', x0 - 0.1, x0 - 0.05, yb - 0.01, yb + 0.012, CT_Z0 + 1.0, CT_Z0 + 1.35)          # handle
    for s in (-1, 1):
        for zz in (CT_Z0 + 0.35, CT_Z0 + 1.3, CT_Z1 - 0.45): P.box('ct_steel', x0 - 0.05, x0 + 0.02, s * (hw - 0.17), s * (hw - 0.05), zz, zz + 0.12)
    # skeletal chassis: main beams, gooseneck, crossmembers, twist-locks
    for s in (-1, 1):
        P.box('chassis', x0 + 0.05, x1 - 0.1, s * 0.42, s * 0.55, 1.02, 1.38)
        P.box('chassis', x0 + 0.05, x1 - 0.05, s * (hw - 0.12), s * hw, 1.25, 1.38)                       # outer rail under container
    for xx in [x0 + 0.1 + k * 1.2 for k in range(11)]: P.box('chassis', xx, xx + 0.1, -hw + 0.05, hw - 0.05, 1.28, 1.38)
    P.box('chassis', T_TL - 0.8, x1 - 0.1, -0.55, 0.55, 1.12, 1.38)                                       # gooseneck plate (kingpin at T_TL)
    P.cyl('grey', (T_TL, 0, 1.1), 0.045, 0.1, 'Z', 12)
    # landing gear
    for s in (-1, 1):
        P.box('grey', T_TL - 2.0, T_TL - 1.88, s * 0.55, s * 0.67, 0.28, 1.05)
        P.box('grey', T_TL - 2.08, T_TL - 1.8, s * 0.5, s * 0.72, 0.18, 0.24)
    P.box('grey', T_TL - 1.98, T_TL - 1.9, -0.55, 0.55, 0.62, 0.68)
    # tri-axle mudguards + mud flaps, side under-run rails, rear bumper, lamps, reflectors, number plate
    for s in (-1, 1):
        P.box('plastic', -2.0, 2.0, s * 0.62, s * 1.27, 1.18, 1.22)
        P.box('plastic', -2.05, -2.0, s * 0.66, s * 1.2, 0.25, 1.18)
        P.box('alu', 2.4, 7.8, s * 1.15, s * 1.22, 0.62, 0.74)
        P.box('alu', 2.4, 7.8, s * 1.15, s * 1.22, 0.92, 1.0)
        for xx in (2.4, 5.1, 7.7): P.box('chassis', xx, xx + 0.06, s * 0.55, s * 1.18, 0.62, 1.25)
        P.box('tail', x0 - 0.06, x0 - 0.02, s * 0.62, s * 0.8, 0.82, 0.96)
        P.box('brake', x0 - 0.06, x0 - 0.02, s * 0.8, s * 0.98, 0.82, 0.96)
        P.box('indL' if s > 0 else 'indR', x0 - 0.06, x0 - 0.02, s * 0.98, s * 1.12, 0.82, 0.96)
        P.box('reverse', x0 - 0.06, x0 - 0.02, s * 0.45, s * 0.6, 0.82, 0.96)
        for xx in (1.5, 4.5, 7.5): P.box('amber', xx, xx + 0.08, s * (hw + 0.002), s * (hw + 0.012), CT_Z0 + 0.04, CT_Z0 + 0.1)
    P.box('chassis', x0 - 0.05, x0 + 0.1, -1.05, 1.05, 0.44, 0.6)                                         # under-ride bar
    for s in (-1, 1): P.box('chassis', x0 + 0.0, x0 + 0.08, s * 0.55, s * 0.63, 0.6, 1.1)
    P.box('chassis', x0 - 0.02, x0 + 0.02, -1.15, 1.15, 0.78, 1.0)                                       # lamp bar
    P.box('reflector', x0 - 0.065, x0 - 0.06, -1.05, 1.05, 0.46, 0.58)
    P.box('cab', x0 - 0.065, x0 - 0.055, -0.26, 0.26, 0.62, 0.76)                                         # number plate (blank)
    P.build(name, M, coll_, parent=root)
    wheels = {}
    for i, x in enumerate((1.3, 0.0, -1.3)):
        for s, tag in ((1, 'L'), (-1, 'R')):
            w = wheel_obj(f'{name}_Axle{i + 1}{tag}', M, coll_, s, dual=True); w.location = (x, s * 0.93, T_WR); w.parent = root
            wheels[f'T{i + 1}{tag}'] = w
    return root, wheels

def build_truck(name, coll_):
    M = truck_materials()
    tr, tw = build_tractor(f'{name}_Tractor', M, coll_)
    tl, lw = build_trailer(f'{name}_Trailer', M, coll_)
    return {'tractor': tr, 'trailer': tl, 'wheels': {**tw, **lw}, 'mats': M}

def place_truck(parts, pose, ground=0.0):
    """pose: sim pose (config coords: x, z, heading = atan2(z, x); trailer tx, tz, tHeading)."""
    parts['tractor'].location = B(pose['x'], ground, pose['z']); parts['tractor'].rotation_euler = (0, 0, -pose['heading'])
    parts['trailer'].location = B(pose['tx'], ground, pose['tz']); parts['trailer'].rotation_euler = (0, 0, -pose['tHeading'])
    st = pose.get('steer', 0.0)
    for k in ('FL', 'FR'):
        if k in parts['wheels']: parts['wheels'][k].rotation_euler = (0, 0, -st)   # sim steer + = towards +z = Blender -yaw
