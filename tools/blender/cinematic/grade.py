# Photographic finishing grade for the Cycles renders (Blender 5.x compositor node group).
# exec()'d by step1_environment.render_shot() when BAAZ_GRADE=1. Subtle on purpose: what a real camera + lens add.
#   bloom/halation on highlights, slight chromatic aberration at the edges, CG saturation pulled back a little,
#   cool shadows / warm highlights, soft vignette, fine film grain.
# Knobs: BAAZ_GRADE_SAT (0.9), BAAZ_GRADE_BLOOM (0.18), BAAZ_GRADE_GRAIN (0.05), BAAZ_GRADE_VIG (0.22)
def apply_grade(sc, frame=0):
    ng = bpy.data.node_groups.new('BAAZ_Grade', 'CompositorNodeTree')
    ng.interface.new_socket('Image', in_out='OUTPUT', socket_type='NodeSocketColor')
    N = ng.nodes; L = ng.links
    def setin(node, name, value):
        try: node.inputs[name].default_value = value
        except Exception as e: print('[GRADE] skip', node.bl_idname, name, e)
    rl = N.new('CompositorNodeRLayers')
    img = rl.outputs['Image']
    # 1) bloom / halation (only real highlights: sun glints, wet road, lamps)
    gl = N.new('CompositorNodeGlare')
    setin(gl, 'Type', 'Bloom'); setin(gl, 'Threshold', 1.0); setin(gl, 'Smoothness', 0.4)
    setin(gl, 'Strength', float(os.environ.get('BAAZ_GRADE_BLOOM', '0.12'))); setin(gl, 'Quality', 'High')
    L.new(img, gl.inputs['Image']); img = gl.outputs['Image']
    # 2) lens: a touch of chromatic aberration towards the frame edges (no distortion: framing stays exact)
    ld = N.new('CompositorNodeLensdist')
    setin(ld, 'Distortion', 0.0); setin(ld, 'Dispersion', 0.006)
    L.new(img, ld.inputs['Image']); img = ld.outputs['Image']
    # 3) colour: pull CG saturation back, cool lift / warm gain
    hs = N.new('CompositorNodeHueSat')
    setin(hs, 'Saturation', float(os.environ.get('BAAZ_GRADE_SAT', '0.96')))
    L.new(img, hs.inputs['Image']); img = hs.outputs['Image']
    cb = N.new('CompositorNodeColorBalance')
    for sock in cb.inputs:
        if sock.name == 'Lift' and sock.type == 'RGBA': sock.default_value = (0.985, 1.0, 1.02, 1)
        if sock.name == 'Gain' and sock.type == 'RGBA': sock.default_value = (1.02, 1.0, 0.975, 1)
    L.new(img, cb.inputs['Image']); img = cb.outputs['Image']
    bc = N.new('CompositorNodeBrightContrast'); setin(bc, 'Contrast', float(os.environ.get('BAAZ_GRADE_CONTRAST', '8')))
    L.new(img, bc.inputs['Image']); img = bc.outputs['Image']
    # 4) vignette: blurred ellipse, multiply
    em = N.new('CompositorNodeEllipseMask'); setin(em, 'Size', (0.95, 0.95))
    bl = N.new('CompositorNodeBlur'); setin(bl, 'Size', (400.0, 400.0))
    L.new(em.outputs['Mask'], bl.inputs['Image'])
    vg = N.new('ShaderNodeMix'); vg.data_type = 'RGBA'; vg.blend_type = 'MULTIPLY'
    vig = float(os.environ.get('BAAZ_GRADE_VIG', '0.18'))
    inv = N.new('ShaderNodeMix'); inv.data_type = 'RGBA'               # mask 1 -> white (no darkening), 0 -> (1-vig)
    inv.inputs['A'].default_value = (1 - vig, 1 - vig, 1 - vig, 1); inv.inputs['B'].default_value = (1, 1, 1, 1)
    L.new(bl.outputs['Image'], inv.inputs['Factor'])
    vg.inputs['Factor'].default_value = 1.0
    L.new(img, vg.inputs['A']); L.new(inv.outputs['Result'], vg.inputs['B']); img = vg.outputs['Result']
    # 5) film grain: fine noise, overlay (W = frame so it changes per frame in the animation)
    gn = N.new('ShaderNodeTexWhiteNoise'); gn.noise_dimensions = '4D'
    setin(gn, 'W', float(frame) * 0.37)
    gm = N.new('ShaderNodeMix'); gm.data_type = 'RGBA'; gm.blend_type = 'OVERLAY'
    gm.inputs['Factor'].default_value = float(os.environ.get('BAAZ_GRADE_GRAIN', '0.02'))
    L.new(img, gm.inputs['A']); L.new(gn.outputs['Color'], gm.inputs['B']); img = gm.outputs['Result']
    out = N.new('NodeGroupOutput'); L.new(img, out.inputs[0])
    sc.compositing_node_group = ng
    try: sc.render.use_compositing = True
    except Exception: pass
    print('[GRADE] finishing grade on', flush=True)
    return ng
