// The whole 3D world in ONE persistent scene and ONE coordinate system (world.json).
import { Suspense } from 'react';
import { Canvas } from '@react-three/fiber';
import * as THREE from 'three';
import { FixedCamera } from './FixedCamera.tsx';
import { SkyDome } from './Sky.tsx';
import { Lighting } from './Lighting.tsx';
import { Ground } from './Ground.tsx';
import { Highway } from './Highway.tsx';
import { Warehouse } from './Warehouse.tsx';
import { Compound } from './Compound.tsx';
import { Forest } from './Forest.tsx';
import { Grass } from './Grass.tsx';
import { Fleet, HeroTruck } from './Trucks.tsx';
import { Effects } from './Effects.tsx';
import { settings } from '../state.ts';
import { CAMERA } from '../config/world.ts';

export function Experience({ onReady }: { onReady: () => void }) {
  const high = settings.quality === 'high';
  return (
    <Canvas
      className="scene"
      flat
      shadows={{ type: THREE.PCFSoftShadowMap }}
      dpr={high ? [1, 1.75] : [1, 1.25]}
      gl={{ antialias: false, powerPreference: 'high-performance', stencil: false }}
      camera={{ position: CAMERA.position, fov: CAMERA.vFov, near: 1, far: 7000 }}
      onCreated={({ gl }) => { gl.outputColorSpace = THREE.SRGBColorSpace; }}
    >
      <fogExp2 attach="fog" args={['#cdbda6', 0.00038]} />
      <FixedCamera />
      <Suspense fallback={null}>
        <SkyDome />
        <Lighting />
        <Ground />
        <Highway />
        <Warehouse />
        <Compound />
        <Forest />
        <Grass />
        <Fleet />
        <HeroTruck />
        <Effects />
        <Ready onReady={onReady} />
      </Suspense>
    </Canvas>
  );
}

/** Renders inside Suspense: mounts only once every asset above has loaded. */
function Ready({ onReady }: { onReady: () => void }) {
  queueMicrotask(onReady);
  return null;
}
