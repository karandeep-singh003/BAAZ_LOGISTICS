// The single, undivided 2-lane highway: wet asphalt with real-time reflections (high quality),
// paved shoulders and Indian-style markings (continuous edge lines, dashed centre line).
import { useLayoutEffect, useMemo, useRef } from 'react';
import * as THREE from 'three';
import { WetRoad } from './WetRoad.tsx';
import { WORLD } from '../config/world.ts';
import { usePbr, wetMask } from './textures.ts';
import { settings, debug, noReflect, off } from '../state.ts';

const R = WORLD.road;
const HALF = R.carriagewayWidth / 2;
const X0 = R.fromX, X1 = R.toX, LEN = X1 - X0, XC = (X0 + X1) / 2;

const hideList = () => [...noReflect];

export function Highway() {
  const high = settings.rich;
  const asphalt = usePbr('clean_asphalt', ['diff', 'nor'], [LEN / 5, R.carriagewayWidth / 5], 16);
  const shoulder = usePbr('asphalt_02', ['diff', 'nor', 'rough'], [LEN / 4, 0.4], 16);
  const wet = useMemo(() => {
    const t = wetMask();
    t.wrapS = t.wrapT = THREE.RepeatWrapping;
    t.repeat.set(LEN / 160, 1);
    return t;
  }, []);
  return (
    <group>
      {high && debug !== 'road' && !off('refl') ? (
        <WetRoad width={R.carriagewayWidth} length={LEN} position={[XC, 0.02, 0]} map={asphalt.map} normalMap={asphalt.normalMap} wet={wet} color="#55555a" hide={hideList} />
      ) : (
        <mesh position={[XC, 0.02, 0]} rotation-x={-Math.PI / 2} receiveShadow>
          <planeGeometry args={[LEN, R.carriagewayWidth, 1, 1]} />
          {debug === 'road' ? <meshBasicMaterial color="#ff0000" /> : <meshStandardMaterial map={asphalt.map} normalMap={asphalt.normalMap} roughnessMap={wet} color="#3a3a3d" roughness={0.32} envMapIntensity={0.8} />}
        </mesh>
      )}
      {/* paved shoulders */}
      {[1, -1].map((s) => (
        <mesh key={s} position={[XC, 0.01, s * (HALF + R.pavedShoulder / 2)]} rotation-x={-Math.PI / 2} receiveShadow>
          <planeGeometry args={[LEN, R.pavedShoulder]} />
          <meshStandardMaterial {...shoulder} color="#55534f" roughness={0.5} envMapIntensity={0.45} />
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
