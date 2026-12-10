// The single, undivided 2-lane highway: wet asphalt with real-time reflections (high quality),
// paved shoulders and Indian-style markings (continuous edge lines, dashed centre line).
import { useLayoutEffect, useMemo, useRef } from 'react';
import * as THREE from 'three';
import { MeshReflectorMaterial } from '@react-three/drei';
import { WORLD } from '../config/world.ts';
import { usePbr, wetMask } from './textures.ts';
import { settings } from '../state.ts';

const R = WORLD.road;
const HALF = R.carriagewayWidth / 2;
const X0 = R.fromX, X1 = R.toX, LEN = X1 - X0, XC = (X0 + X1) / 2;

export function Highway() {
  const high = settings.quality === 'high';
  const asphalt = usePbr('clean_asphalt', ['diff', 'nor', 'rough'], [LEN / 5, R.carriagewayWidth / 5], 16);
  const shoulder = usePbr('asphalt_02', ['diff', 'nor', 'rough'], [LEN / 4, 0.4], 16);
  const wet = useMemo(() => {
    const t = wetMask();
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    t.repeat.set(LEN / 160, 1);
    return t;
  }, []);
  return (
    <group>
      <mesh position={[XC, 0.02, 0]} rotation-x={-Math.PI / 2} receiveShadow>
        <planeGeometry args={[LEN, R.carriagewayWidth, 1, 1]} />
        {high ? (
          <MeshReflectorMaterial
            map={asphalt.map}
            normalMap={asphalt.normalMap}
            normalScale={new THREE.Vector2(0.6, 0.6)}
            roughnessMap={wet}
            color="#5b5b5d"
            roughness={0.62}
            metalness={0}
            envMapIntensity={0.9}
            resolution={1024}
            mirror={0.72}
            mixStrength={1.6}
            mixBlur={0.9}
            mixContrast={1.05}
            blur={[260, 60]}
            depthScale={0.9}
            minDepthThreshold={0.6}
            maxDepthThreshold={1.6}
            distortion={0.12}
            distortionMap={wet}
          />
        ) : (
          <meshStandardMaterial map={asphalt.map} normalMap={asphalt.normalMap} roughnessMap={wet} color="#5b5b5d" roughness={0.35} envMapIntensity={1.4} />
        )}
      </mesh>
      {/* paved shoulders */}
      {[1, -1].map((s) => (
        <mesh key={s} position={[XC, 0.01, s * (HALF + R.pavedShoulder / 2)]} rotation-x={-Math.PI / 2} receiveShadow>
          <planeGeometry args={[LEN, R.pavedShoulder]} />
          <meshStandardMaterial {...shoulder} color="#8d8b87" roughness={0.5} envMapIntensity={1.2} />
        </mesh>
      ))}
      <Markings />
    </group>
  );
}

function Markings() {
  const dashes = useRef<THREE.InstancedMesh>(null!);
  const count = Math.floor(LEN / 7.5);
  const mat = useMemo(() => new THREE.MeshStandardMaterial({ color: '#e9e8e2', roughness: 0.42, polygonOffset: true, polygonOffsetFactor: -2, polygonOffsetUnits: -4 }), []);
  useLayoutEffect(() => {
    const m = new THREE.Matrix4();
    for (let i = 0; i < count; i++) {
      m.makeTranslation(X0 + i * 7.5 + 1.5, 0.035, 0);
      dashes.current.setMatrixAt(i, m);
    }
    dashes.current.instanceMatrix.needsUpdate = true;
  }, [count]);
  const dashGeo = useMemo(() => new THREE.PlaneGeometry(3, 0.15).rotateX(-Math.PI / 2), []);
  return (
    <group>
      <instancedMesh ref={dashes} args={[dashGeo, mat, count]} receiveShadow />
      {[HALF - 0.25, -HALF + 0.25].map((z) => (
        <mesh key={z} position={[XC, 0.035, z]} rotation-x={-Math.PI / 2} material={mat} receiveShadow>
          <planeGeometry args={[LEN, 0.15]} />
        </mesh>
      ))}
    </group>
  );
}
