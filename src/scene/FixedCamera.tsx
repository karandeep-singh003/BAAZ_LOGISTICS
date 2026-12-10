// The ONE fixed camera. It never moves.
// Wide screens keep the exact designed horizontal view. Portrait phones see a lens crop of the same
// frame (setViewOffset) that follows the action - the camera position and direction stay identical.
import { useThree, useFrame } from '@react-three/fiber';
import { useLayoutEffect } from 'react';
import * as THREE from 'three';
import { CAMERA } from '../config/world.ts';
import { story } from '../state.ts';

const designHalfH = Math.atan(Math.tan(THREE.MathUtils.degToRad(CAMERA.vFov / 2)) * CAMERA.designAspect);

export function FixedCamera() {
  const camera = useThree((s) => s.camera) as THREE.PerspectiveCamera;
  const size = useThree((s) => s.size);
  const aspect = size.width / size.height;
  const portrait = aspect < 1.2;

  useLayoutEffect(() => {
    const [x, y, z] = CAMERA.position;
    camera.position.set(x, y, z);
    camera.near = 1.0;
    camera.far = 7000;
    camera.lookAt(x + CAMERA.forward[0] * 100, y, z + CAMERA.forward[2] * 100);
    camera.clearViewOffset();
    if (!portrait) {
      camera.fov = THREE.MathUtils.radToDeg(2 * Math.atan(Math.tan(designHalfH) / aspect));
    } else {
      camera.fov = 56;
    }
    camera.updateProjectionMatrix();
  }, [camera, aspect, portrait]);

  // portrait only: slide the crop window towards the action as the story progresses
  useFrame(() => {
    if (!portrait) return;
    const p = story.progress;
    const focus = p < 0.3 ? 0.22 : p < 0.45 ? THREE.MathUtils.lerp(0.22, 0.62, (p - 0.3) / 0.15) : 0.62;
    const fullH = size.height;
    const fullW = fullH * (Math.tan(designHalfH) / Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)));
    const x = THREE.MathUtils.clamp(focus * fullW - size.width / 2, 0, Math.max(0, fullW - size.width));
    camera.setViewOffset(fullW, fullH, x, 0, size.width, size.height);
  });
  return null;
}
