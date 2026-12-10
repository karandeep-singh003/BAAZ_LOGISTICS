// Compound boundary: chain-link fence on galvanised posts, the single-lane gate with exactly ONE
// boom barrier (animated from the scroll timeline), the security cabin and yard light poles.
import { useLayoutEffect, useMemo, useRef } from 'react';
import { useFrame } from '@react-three/fiber';
import * as THREE from 'three';
import { WORLD } from '../config/world.ts';
import { chainLink, canvasTexture } from './textures.ts';
import { heroStateAt } from '../sim/timeline.ts';
import { story } from '../state.ts';

const CP = WORLD.compound, G = WORLD.gate;
const GL = G.centreX - G.clearWidth / 2, GR = G.centreX + G.clearWidth / 2;
const FH = CP.fenceHeight;

type Run = { a: [number, number]; b: [number, number] };
const RUNS: Run[] = [
  { a: [CP.fenceLeftX, CP.fenceFrontZ], b: [GL - 0.35, CP.fenceFrontZ] },
  { a: [GR + 0.35, CP.fenceFrontZ], b: [CP.fenceRightX, CP.fenceFrontZ] },
  { a: [CP.fenceLeftX, CP.fenceFrontZ], b: [CP.fenceLeftX, CP.fenceBackZ] },
  { a: [CP.fenceRightX, CP.fenceFrontZ], b: [CP.fenceRightX, CP.fenceBackZ] },
  { a: [CP.fenceLeftX, CP.fenceBackZ], b: [CP.fenceRightX, CP.fenceBackZ] },
];

export function Compound() {
  return (
    <group>
      <Fence />
      <Gate />
      <LightPoles />
    </group>
  );
}

function Fence() {
  const posts = useRef<THREE.InstancedMesh>(null!);
  const link = useMemo(() => chainLink(), []);
  const postList = useMemo(() => {
    const out: [number, number][] = [];
    for (const r of RUNS) {
      const len = Math.hypot(r.b[0] - r.a[0], r.b[1] - r.a[1]);
      const n = Math.max(1, Math.round(len / 3));
      for (let i = 0; i <= n; i++) out.push([r.a[0] + (r.b[0] - r.a[0]) * (i / n), r.a[1] + (r.b[1] - r.a[1]) * (i / n)]);
    }
    return out;
  }, []);
  const galv = useMemo(() => new THREE.MeshStandardMaterial({ color: '#a4abb1', metalness: 0.85, roughness: 0.35 }), []);
  useLayoutEffect(() => {
    const m = new THREE.Matrix4();
    postList.forEach(([x, z], i) => { m.makeTranslation(x, FH / 2 + 0.05, z); posts.current.setMatrixAt(i, m); });
    posts.current.instanceMatrix.needsUpdate = true;
  }, [postList]);
  return (
    <group>
      <instancedMesh ref={posts} args={[undefined, galv, postList.length]} castShadow>
        <cylinderGeometry args={[0.045, 0.045, FH + 0.1, 8]} />
      </instancedMesh>
      {RUNS.map((r, i) => {
        const len = Math.hypot(r.b[0] - r.a[0], r.b[1] - r.a[1]);
        const ang = Math.atan2(r.b[1] - r.a[1], r.b[0] - r.a[0]);
        const mid: [number, number] = [(r.a[0] + r.b[0]) / 2, (r.a[1] + r.b[1]) / 2];
        const tex = link.clone(); tex.repeat.set(len / 0.06, FH / 0.06); tex.needsUpdate = true;
        return (
          <group key={i} position={[mid[0], 0, mid[1]]} rotation-y={-ang}>
            <mesh position={[0, FH / 2, 0]} castShadow>
              <planeGeometry args={[len, FH]} />
              <meshStandardMaterial color="#9ba3a9" metalness={0.7} roughness={0.45} alphaMap={tex} transparent opacity={0.9} depthWrite={false} side={THREE.DoubleSide} />
            </mesh>
            {[FH, 0.12].map((y) => (
              <mesh key={y} position={[0, y, 0]} rotation-z={Math.PI / 2} material={galv}><cylinderGeometry args={[0.025, 0.025, len, 6]} /></mesh>
            ))}
          </group>
        );
      })}
    </group>
  );
}

function Gate() {
  const arm = useRef<THREE.Group>(null!);
  const stripes = useMemo(() => {
    const t = canvasTexture(256, 16, (g) => {
      for (let i = 0; i < 8; i++) { g.fillStyle = i % 2 ? '#f2f2f2' : '#c8191a'; g.fillRect(i * 32, 0, 32, 16); }
    });
    return t;
  }, []);
  const pillarTex = useMemo(() => canvasTexture(64, 256, (g) => {
    g.fillStyle = '#e9e6df'; g.fillRect(0, 0, 64, 256);
    g.fillStyle = '#0c2a66'; g.fillRect(0, 0, 64, 40);
  }), []);
  const sign = useMemo(() => canvasTexture(512, 128, (g) => {
    g.fillStyle = '#0c2a66'; g.fillRect(0, 0, 512, 128);
    g.fillStyle = '#ffffff'; g.font = '700 64px Archivo, Arial, sans-serif'; g.textAlign = 'center'; g.textBaseline = 'middle';
    g.fillText('SECURITY', 256, 68);
  }), []);
  const armLen = G.barrierArmLength;
  const pivotX = GR + 0.55, pivotZ = G.z - 0.9;
  useFrame(() => {
    const s = heroStateAt(story.progress);
    const e = s.barrier;
    arm.current.rotation.z = -THREE.MathUtils.degToRad(86) * (e * e * (3 - 2 * e));
  });
  const sc = G.securityCabin;
  return (
    <group>
      {/* gate pillars (modest, single lane) */}
      {[GL - 0.35, GR + 0.35].map((x) => (
        <mesh key={x} position={[x, 1.5, G.z]} castShadow receiveShadow>
          <boxGeometry args={[0.6, 3.0, 0.6]} />
          <meshStandardMaterial map={pillarTex} roughness={0.8} />
        </mesh>
      ))}
      {/* barrier housing + ONE boom arm (pivots up) + arm rest */}
      <mesh position={[pivotX + 0.25, 0.6, pivotZ]} castShadow><boxGeometry args={[0.45, 1.2, 0.45]} /><meshStandardMaterial color="#e3ded2" roughness={0.6} /></mesh>
      <group ref={arm} position={[pivotX, 1.05, pivotZ]}>
        <mesh position={[-armLen / 2, 0, 0]} castShadow>
          <boxGeometry args={[armLen, 0.11, 0.08]} />
          <meshStandardMaterial map={stripes} roughness={0.4} />
        </mesh>
      </group>
      <mesh position={[GL - 0.2, 0.5, pivotZ]} castShadow><boxGeometry args={[0.12, 1.0, 0.12]} /><meshStandardMaterial color="#565b60" metalness={0.6} roughness={0.5} /></mesh>
      {/* security cabin */}
      <group position={[sc.centreX, 0, sc.z]}>
        <mesh position={[0, sc.size[1] / 2, 0]} castShadow receiveShadow><boxGeometry args={[sc.size[0], sc.size[1], sc.size[2]]} /><meshStandardMaterial color="#e6e1d6" roughness={0.75} /></mesh>
        <mesh position={[0, sc.size[1] + 0.1, 0]} castShadow><boxGeometry args={[sc.size[0] + 0.6, 0.2, sc.size[2] + 0.6]} /><meshStandardMaterial color="#0c2a66" roughness={0.5} /></mesh>
        <mesh position={[0, 1.65, sc.size[2] / 2 + 0.01]}><planeGeometry args={[sc.size[0] - 0.6, 0.95]} /><meshStandardMaterial color="#2a2c2e" emissive="#ffcf8f" emissiveIntensity={0.55} roughness={0.1} /></mesh>
        <mesh position={[-sc.size[0] / 2 - 0.01, 1.65, 0]} rotation-y={-Math.PI / 2}><planeGeometry args={[sc.size[2] - 0.6, 0.95]} /><meshStandardMaterial color="#2a2c2e" emissive="#ffcf8f" emissiveIntensity={0.55} roughness={0.1} /></mesh>
        <mesh position={[0.9, 1.0, sc.size[2] / 2 + 0.01]}><planeGeometry args={[0.8, 2.0]} /><meshStandardMaterial color="#5d6166" roughness={0.6} /></mesh>
        <mesh position={[0, sc.size[1] + 0.45, sc.size[2] / 2 + 0.25]}><planeGeometry args={[1.8, 0.45]} /><meshStandardMaterial map={sign} roughness={0.5} /></mesh>
      </group>
    </group>
  );
}

function LightPoles() {
  const xs = [-200, -160, -120, -84, -45, 5];
  return (
    <group>
      {xs.map((x) => (
        <group key={x} position={[x, 0, CP.fenceFrontZ - 3]}>
          <mesh position={[0, 5, 0]} castShadow><cylinderGeometry args={[0.07, 0.11, 10, 10]} /><meshStandardMaterial color="#a4abb1" metalness={0.85} roughness={0.35} /></mesh>
          <mesh position={[0, 9.95, -1.0]} castShadow><boxGeometry args={[0.12, 0.1, 2.0]} /><meshStandardMaterial color="#a4abb1" metalness={0.85} roughness={0.35} /></mesh>
          <mesh position={[0, 9.85, -1.9]}><boxGeometry args={[0.5, 0.12, 0.7]} /><meshStandardMaterial color="#fff3dc" emissive="#ffd59a" emissiveIntensity={5} /></mesh>
        </group>
      ))}
    </group>
  );
}
