// Trucks: one Blender-built model (public/models/truck.glb) used for the whole fleet.
//  - Fleet: the 12 parked trucks, instanced, at their permanent bays (never move, never regenerated).
//  - Hero: the same model, driven every frame from the scroll timeline (articulated trailer,
//    steering, wheel spin, brake / reverse / indicator lights).
// Branding (BAAZ / LOGISTICS / address) is painted ONLY on the container side walls.
import { useLayoutEffect, useMemo, useRef } from 'react';
import { useFrame } from '@react-three/fiber';
import { useGLTF } from '@react-three/drei';
import * as THREE from 'three';
import { WORLD, asset, parkedPoseForBay } from '../config/world.ts';
import { BRAND } from '../config/content.ts';
import { heroStateAt } from '../sim/timeline.ts';
import { TRUCK, type Pose } from '../sim/trajectory.ts';
import { canvasTexture } from './textures.ts';
import { story } from '../state.ts';

const URL = asset('models/truck.glb');
useGLTF.preload(URL);

// container geometry in trailer space (see tools/blender/build_truck.py)
const C_FRONT = TRUCK.trailerLen + TRUCK.containerFrontAhead;   // 10.05
const C_REAR = -TRUCK.trailerRearOverhang;                     // -2.14
const C_MID = (C_FRONT + C_REAR) / 2, C_LEN = C_FRONT - C_REAR - 0.4;
const C_BASE = 1.4, C_H = 2.59, C_HALF_W = 1.22 + 0.036 + 0.012;

let brandTex: THREE.Texture | null = null;
function brandTexture() {
  if (brandTex) return brandTex;
  brandTex = canvasTexture(4096, 820, (g) => {
    g.clearRect(0, 0, 4096, 820);
    g.fillStyle = BRAND.letteringColor;
    g.textAlign = 'center';
    g.textBaseline = 'alphabetic';
    g.font = '400 470px "Archivo Black", "Arial Black", Arial, sans-serif';
    (g as CanvasRenderingContext2D & { letterSpacing?: string }).letterSpacing = '30px';
    g.fillText(BRAND.name, 2048, 470);
    g.font = '700 150px Archivo, Arial, sans-serif';
    (g as CanvasRenderingContext2D & { letterSpacing?: string }).letterSpacing = '70px';
    g.fillText(BRAND.sub, 2048, 650);
    g.font = '600 70px Archivo, Arial, sans-serif';
    (g as CanvasRenderingContext2D & { letterSpacing?: string }).letterSpacing = '8px';
    g.fillText(BRAND.containerAddress, 2048, 770);
  });
  brandTex.anisotropy = 16;
  return brandTex;
}

function BrandDecals() {
  const tex = useMemo(() => brandTexture(), []);
  const mat = useMemo(() => new THREE.MeshStandardMaterial({ map: tex, transparent: true, roughness: 0.45, metalness: 0.1, polygonOffset: true, polygonOffsetFactor: -2, depthWrite: false }), [tex]);
  const h = C_H * 0.86;
  const w = h * (4096 / 820);
  return (
    <group>
      {/* left side (-Z in trailer space) and right side (+Z) */}
      <mesh position={[C_MID, C_BASE + C_H / 2 + 0.02, C_HALF_W]} material={mat}><planeGeometry args={[Math.min(w, C_LEN), h]} /></mesh>
      <mesh position={[C_MID, C_BASE + C_H / 2 + 0.02, -C_HALF_W]} rotation-y={Math.PI} material={mat}><planeGeometry args={[Math.min(w, C_LEN), h]} /></mesh>
    </group>
  );
}

type Parts = { tractor: THREE.Object3D; trailer: THREE.Object3D };
function useTruckParts(): Parts {
  const gltf = useGLTF(URL);
  return useMemo(() => {
    const tractor = gltf.scene.getObjectByName('Tractor')!;
    const trailer = gltf.scene.getObjectByName('Trailer')!;
    gltf.scene.traverse((o) => {
      const m = o as THREE.Mesh;
      if (m.isMesh) {
        m.castShadow = true; m.receiveShadow = true;
        const mat = m.material as THREE.MeshStandardMaterial;
        if (mat.name === 'Glass') { mat.envMapIntensity = 1.6; }
        if (mat.name === 'CabPaint' || mat.name === 'ContainerPaint') mat.envMapIntensity = 1.1;
      }
    });
    return { tractor, trailer };
  }, [gltf]);
}

/** Place tractor + trailer groups from a pose (pose angles are atan2(z, x); three rotation.y = -angle). */
function applyPose(tractor: THREE.Object3D, trailer: THREE.Object3D, p: Pose) {
  tractor.position.set(p.x, 0, p.z);
  tractor.rotation.set(0, -p.heading, 0);
  trailer.position.set(p.tx, 0, p.tz);
  trailer.rotation.set(0, -p.tHeading, 0);
}

// ------------------------------------------------------------------ parked fleet (instanced)
export function Fleet() {
  const parts = useTruckParts();
  const bays = WORLD.fleet.bays;
  const batches = useMemo(() => {
    const out: { geo: THREE.BufferGeometry; mat: THREE.Material; mats: THREE.Matrix4[] }[] = [];
    const tractor = new THREE.Group(), trailer = new THREE.Group();
    for (const [root, holder] of [[parts.tractor, tractor], [parts.trailer, trailer]] as const) {
      const copy = root.clone(true);
      copy.position.set(0, 0, 0); copy.rotation.set(0, 0, 0); copy.scale.set(1, 1, 1);
      holder.add(copy);
    }
    for (const n of bays) {
      applyPose(tractor, trailer, parkedPoseForBay(n));
      tractor.updateMatrixWorld(true); trailer.updateMatrixWorld(true);
      let k = 0;
      for (const holder of [tractor, trailer]) {
        holder.traverse((o) => {
          const m = o as THREE.Mesh;
          if (!m.isMesh) return;
          if (!out[k]) out[k] = { geo: m.geometry, mat: m.material as THREE.Material, mats: [] };
          out[k].mats.push(m.matrixWorld.clone());
          k++;
        });
      }
    }
    return out;
  }, [parts, bays]);
  return (
    <group>
      {batches.map((b, i) => <FleetBatch key={i} {...b} />)}
      {bays.map((n) => {
        const p = parkedPoseForBay(n);
        return (
          <group key={n} position={[p.tx, 0, p.tz]} rotation-y={-p.tHeading}>
            <BrandDecals />
          </group>
        );
      })}
    </group>
  );
}
function FleetBatch({ geo, mat, mats }: { geo: THREE.BufferGeometry; mat: THREE.Material; mats: THREE.Matrix4[] }) {
  const ref = useRef<THREE.InstancedMesh>(null!);
  useLayoutEffect(() => {
    mats.forEach((m, i) => ref.current.setMatrixAt(i, m));
    ref.current.instanceMatrix.needsUpdate = true;
    ref.current.computeBoundingSphere();
  }, [mats]);
  return <instancedMesh ref={ref} args={[geo, mat, mats.length]} castShadow receiveShadow />;
}

// ------------------------------------------------------------------ hero truck
const LAMP = {
  head: new THREE.Color('#fff1d8'), tail: new THREE.Color('#ff1a0a'), brake: new THREE.Color('#ff1405'),
  reverse: new THREE.Color('#ffffff'), indicator: new THREE.Color('#ff8a00'),
};

export function HeroTruck() {
  const parts = useTruckParts();
  const { tractor, trailer, wheels, lamps } = useMemo(() => {
    const tractor = parts.tractor.clone(true);
    const trailer = parts.trailer.clone(true);
    // hero gets its own light materials so the parked fleet stays dark
    const lamps: Record<string, THREE.MeshStandardMaterial[]> = {};
    for (const root of [tractor, trailer]) {
      root.traverse((o) => {
        const m = o as THREE.Mesh;
        if (!m.isMesh || !o.name.startsWith('Light_') && !(o.parent && o.parent.name.startsWith('Light_'))) return;
        const name = o.name.startsWith('Light_') ? o.name : o.parent!.name;
        const mat = (m.material as THREE.MeshStandardMaterial).clone();
        m.material = mat;
        (lamps[name] ??= []).push(mat);
      });
    }
    const get = (r: THREE.Object3D, n: string) => r.getObjectByName(n)!;
    const wheels = {
      fl: get(tractor, 'Wheel_FL'), fr: get(tractor, 'Wheel_FR'),
      axles: [get(tractor, 'Axle_R1'), get(tractor, 'Axle_R2'), get(trailer, 'Axle_T1'), get(trailer, 'Axle_T2'), get(trailer, 'Axle_T3')],
    };
    return { tractor, trailer, wheels, lamps };
  }, [parts]);

  const setLamp = (name: string, color: THREE.Color, intensity: number) => {
    for (const m of lamps[name] ?? []) { m.emissive.copy(color); m.emissiveIntensity = intensity; }
  };

  useFrame(({ clock }) => {
    const s = heroStateAt(story.progress);
    const p = s.pose;
    applyPose(tractor, trailer, p);
    const spin = -p.dist / TRUCK.wheelRadius;
    wheels.fl.rotation.set(0, -p.steer, spin);
    wheels.fr.rotation.set(0, -p.steer, spin);
    for (const a of wheels.axles) a.rotation.set(0, 0, spin);
    // tiny suspension pitch: nose dips under braking, rises on acceleration
    tractor.rotation.z = s.brake && !p.reverse ? -0.006 : 0;
    const blink = Math.floor(clock.elapsedTime * 1.6) % 2 === 0;
    setLamp('Light_Head', LAMP.head, 7);
    setLamp('Light_Tail', LAMP.tail, 1.4);
    setLamp('Light_Brake', LAMP.brake, s.brake ? 9 : 0);
    setLamp('Light_Reverse', LAMP.reverse, s.reverseLights ? 8 : 0);
    setLamp('Light_IndicatorL', LAMP.indicator, s.indicatorLeft && blink ? 9 : 0);
    setLamp('Light_IndicatorRL', LAMP.indicator, s.indicatorLeft && blink ? 9 : 0);
    setLamp('Light_IndicatorR', LAMP.indicator, 0);
    setLamp('Light_IndicatorRR', LAMP.indicator, 0);
    setLamp('Light_Marker', LAMP.indicator, 1.2);
  });

  return (
    <group>
      <primitive object={tractor} />
      <primitive object={trailer}>
        <BrandDecals />
      </primitive>
    </group>
  );
}
