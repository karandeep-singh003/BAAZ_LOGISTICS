// Dense forest outside the compound, built from pre-lit tree sprites rendered in Blender from CC0
// tree models (tools/blender/prepare_environment.py). Because the camera never moves, camera-facing
// sprites are visually exact. Each tree also gets an invisible sun-facing card so it casts a real shadow.
import { useLayoutEffect, useMemo, useRef } from 'react';
import { useLoader } from '@react-three/fiber';
import { useTexture } from '@react-three/drei';
import * as THREE from 'three';
import { WORLD, CAMERA, asset } from '../config/world.ts';
import { rng } from './textures.ts';
import { SUN_DIR } from './Sky.tsx';
import { settings } from '../state.ts';

type SpriteDef = { id: string; kind: 'tree' | 'shrub'; files: Record<string, string>; span: number; height: number; width: number; baseMargin: number };
type Manifest = { angles: number[]; sprites: SpriteDef[] };
type Inst = { x: number; z: number; h: number; flip: boolean; caster: boolean };

const CP = WORLD.compound, G = WORLD.gate;
const [CX, , CZ] = CAMERA.position;
const FWD = new THREE.Vector2(CAMERA.forward[0], CAMERA.forward[2]);
const HALF_H = Math.atan(Math.tan(THREE.MathUtils.degToRad(CAMERA.vFov / 2)) * CAMERA.designAspect);
const SUN_H = new THREE.Vector2(SUN_DIR.x, SUN_DIR.z).normalize();

function visible(x: number, z: number, marginDeg = 7) {
  const dx = x - CX, dz = z - CZ;
  const f = dx * FWD.x + dz * FWD.y;
  if (f < 2) return false;
  const r = dx * -FWD.y + dz * FWD.x;   // right = (-fz, fx)
  return Math.abs(Math.atan2(r, f)) < HALF_H + THREE.MathUtils.degToRad(marginDeg);
}
function inCompound(x: number, z: number, pad: number) {
  return x > CP.fenceLeftX - pad && x < CP.fenceRightX + pad && z < CP.fenceFrontZ + pad && z > CP.fenceBackZ - pad;
}
// shadow-relevant area (inside the sun's shadow frustum, near the action)
const nearAction = (x: number, z: number) => x > -330 && x < 80 && z > -140 && z < 60;

function layout(m: Manifest, high: boolean) {
  const r = rng(20251211);
  const trees = m.sprites.filter((s) => s.kind === 'tree');
  const shrubs = m.sprites.filter((s) => s.kind === 'shrub');
  const buckets = new Map<string, { def: SpriteDef; file: string; list: Inst[] }>();
  const put = (def: SpriteDef, x: number, z: number, h: number) => {
    // which pre-lit variant: angle between view direction and the sun (sun rendered on the LEFT)
    const v = new THREE.Vector2(x - CX, z - CZ).normalize();
    const cross = v.x * SUN_H.y - v.y * SUN_H.x;            // > 0 : sun to the right of the view
    const ang = THREE.MathUtils.radToDeg(Math.acos(THREE.MathUtils.clamp(v.dot(SUN_H), -1, 1)));
    const pick = m.angles.reduce((a, b) => (Math.abs(b - ang) < Math.abs(a - ang) ? b : a));
    const key = `${def.id}@${pick}`;
    if (!buckets.has(key)) buckets.set(key, { def, file: def.files[String(pick)], list: [] });
    buckets.get(key)!.list.push({ x, z, h, flip: cross > 0, caster: nearAction(x, z) });
  };
  const regions = [
    { x0: -1000, x1: 320, z0: -460, z1: 220, step: high ? 6.2 : 8.5 },
    { x0: -2700, x1: -1000, z0: -360, z1: 360, step: high ? 10 : 15 },
  ];
  for (const g of regions) {
    for (let x = g.x0; x < g.x1; x += g.step) {
      for (let z = g.z0; z < g.z1; z += g.step) {
        const px = x + r() * g.step * 0.9, pz = z + r() * g.step * 0.9, keep = r(), pick = r(), hh = r();
        if (keep < 0.1) continue;
        if (pz > -8 && pz < 12) continue;                               // road corridor + verges
        if (inCompound(px, pz, 6)) continue;                            // compound + clear margin
        if (px > CP.fenceLeftX - 6 && px < CP.fenceRightX + 6 && pz > CP.fenceFrontZ && pz < -8) continue; // clean frontage
        if (Math.hypot(px - CX, pz - CZ) < 24) continue;                // clearing where the viewer stands
        if (Math.hypot(px - G.centreX, pz - G.z) < 40 && keep < 0.8) continue; // sparse near the gate
        if (!visible(px, pz)) continue;
        if (Math.hypot(px - CX, pz - CZ) > 2700) continue;
        // tall mature forest behind / beside the compound so a treeline frames the warehouse roof
        const tall = pz < CP.fenceBackZ - 4 || (pz < CP.fenceFrontZ && (px < CP.fenceLeftX || px > CP.fenceRightX));
        put(trees[Math.floor(pick * trees.length)], px, pz, tall ? 24 + hh * 14 : 13 + hh * 13);
      }
    }
  }
  // undergrowth along the forest edges (never in front of the compound: it would hide the yard)
  for (let i = 0; i < (high ? 5000 : 2000); i++) {
    const px = -1100 + r() * 1350, side = r(), pick = r(), hh = r();
    const pz = side < 0.5 ? 12 + r() * 6 : -8 - r() * 6;
    if (inCompound(px, pz, 6) || (px > CP.fenceLeftX - 6 && px < CP.fenceRightX + 6 && pz > CP.fenceFrontZ)) continue;
    if (Math.hypot(px - CX, pz - CZ) < 14 || !visible(px, pz)) continue;
    put(shrubs[Math.floor(pick * shrubs.length)], px, pz, 1.3 + hh * 2.2);
  }
  return [...buckets.values()];
}

export function Forest() {
  const json = useLoader(THREE.FileLoader, asset('assets/trees/trees.json')) as string;
  const manifest = useMemo(() => JSON.parse(json) as Manifest, [json]);
  const high = settings.rich;
  const groups = useMemo(() => layout(manifest, high), [manifest, high]);
  const textures = useTexture(groups.map((g) => asset(`assets/trees/${g.file}`))) as THREE.Texture[];
  return (
    <group>
      {groups.map((g, i) => <SpriteBatch key={g.file + g.def.id} def={g.def} list={g.list} tex={textures[i]} shadows={high} />)}
    </group>
  );
}

const QUAD = new THREE.PlaneGeometry(1, 1).translate(0, 0.5, 0);

function SpriteBatch({ def, list, tex, shadows }: { def: SpriteDef; list: Inst[]; tex: THREE.Texture; shadows: boolean }) {
  const mesh = useRef<THREE.InstancedMesh>(null!);
  const caster = useRef<THREE.InstancedMesh>(null!);
  const casters = useMemo(() => list.filter((t) => t.caster), [list]);
  const mat = useMemo(() => {
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.anisotropy = 4;
    return new THREE.MeshBasicMaterial({ map: tex, alphaTest: 0.42, side: THREE.DoubleSide, color: new THREE.Color(1.0, 0.97, 0.92), alphaToCoverage: true });
  }, [tex]);
  const casterMat = useMemo(() => new THREE.MeshBasicMaterial({ map: tex, alphaTest: 0.5, colorWrite: false, depthWrite: false, side: THREE.DoubleSide }), [tex]);
  const depthMat = useMemo(() => new THREE.MeshDepthMaterial({ depthPacking: THREE.RGBADepthPacking, map: tex, alphaTest: 0.5, side: THREE.DoubleSide }), [tex]);
  useLayoutEffect(() => {
    const m = new THREE.Matrix4(), q = new THREE.Quaternion(), p = new THREE.Vector3(), s = new THREE.Vector3();
    const up = new THREE.Vector3(0, 1, 0);
    list.forEach((t, i) => {
      const k = t.h / def.height;
      q.setFromAxisAngle(up, Math.atan2(CX - t.x, CZ - t.z));
      p.set(t.x, -def.baseMargin * k, t.z);
      s.set(def.span * k * (t.flip ? -1 : 1), def.span * k, 1);
      m.compose(p, q, s);
      mesh.current.setMatrixAt(i, m);
    });
    mesh.current.instanceMatrix.needsUpdate = true;
    mesh.current.computeBoundingSphere();
    if (caster.current) {
      const sunYaw = Math.atan2(SUN_DIR.x, SUN_DIR.z);
      casters.forEach((t, i) => {
        const k = t.h / def.height;
        q.setFromAxisAngle(up, sunYaw);
        p.set(t.x, -def.baseMargin * k, t.z);
        s.set(def.span * k, def.span * k, 1);
        m.compose(p, q, s);
        caster.current.setMatrixAt(i, m);
      });
      caster.current.instanceMatrix.needsUpdate = true;
      caster.current.computeBoundingSphere();
    }
  }, [list, casters, def]);
  return (
    <>
      <instancedMesh ref={mesh} args={[QUAD, mat, list.length]} frustumCulled={false} />
      {shadows && casters.length > 0 && (
        <instancedMesh ref={caster} args={[QUAD, casterMat, casters.length]} castShadow customDepthMaterial={depthMat} frustumCulled={false} />
      )}
    </>
  );
}
