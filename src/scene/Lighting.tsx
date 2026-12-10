// Golden-hour lighting: low warm sun (direction from the rotated HDRI), image-based sky light,
// and a tight shadow frustum around everything the camera sees up close.
import { useLayoutEffect, useRef } from 'react';
import { useFrame, useThree } from '@react-three/fiber';
import * as THREE from 'three';
import { Environment } from '@react-three/drei';
import { asset } from '../config/world.ts';
import { SUN_DIR } from './Sky.tsx';
import { settings, story } from '../state.ts';

const TARGET = new THREE.Vector3(-60, 0, -40);   // centre of the action (road, gate, yard)

export function Lighting() {
  const sun = useRef<THREE.DirectionalLight>(null!);
  const gl = useThree((s) => s.gl);
  const last = useRef(-1);
  const warm = useRef(0);
  // everything except the hero truck and the barrier is static and the camera never moves,
  // so the shadow map is only re-rendered when the scroll story actually changes
  useLayoutEffect(() => { gl.shadowMap.autoUpdate = false; gl.shadowMap.needsUpdate = true; }, [gl]);
  useFrame(() => {
    if (story.progress !== last.current || warm.current < 30) { gl.shadowMap.needsUpdate = true; last.current = story.progress; warm.current++; }
  });
  useLayoutEffect(() => {
    const l = sun.current;
    l.position.copy(TARGET).addScaledVector(SUN_DIR, 600);
    l.target.position.copy(TARGET);
    l.target.updateMatrixWorld();
    const c = l.shadow.camera;
    c.left = -150; c.right = 150; c.top = 55; c.bottom = -55; c.near = 300; c.far = 1000;
    c.updateProjectionMatrix();
    l.shadow.bias = -0.00025;
    l.shadow.normalBias = 0.05;
  }, []);
  return (
    <>
      <directionalLight
        ref={sun}
        color="#ffb26a"
        intensity={4.6}
        castShadow
        shadow-mapSize={settings.ultra ? [4096, 4096] : [2048, 2048]}
        shadow-radius={3}
      />
      <Environment files={asset('assets/hdri/sky_rotated_1k.hdr')} environmentIntensity={0.5} />
    </>
  );
}
