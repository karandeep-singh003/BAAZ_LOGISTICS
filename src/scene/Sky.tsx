// Sky: a high-resolution backplate cropped (in Blender) to exactly what the fixed camera sees,
// mapped onto a far dome by direction. Lighting comes from the matching (rotated) HDRI.
import { useMemo } from 'react';
import * as THREE from 'three';
import { useTexture } from '@react-three/drei';
import sky from '../config/sky.json' with { type: 'json' };
import { asset, CAMERA } from '../config/world.ts';

export const SUN_DIR = new THREE.Vector3(...(sky.sunDirection as [number, number, number])).normalize();

export function SkyDome() {
  const tex = useTexture(asset('assets/sky/backplate.jpg'));
  const mat = useMemo(() => {
    tex.colorSpace = THREE.SRGBColorSpace;
    tex.minFilter = THREE.LinearFilter;
    tex.generateMipmaps = false;
    return new THREE.ShaderMaterial({
      side: THREE.BackSide,
      depthWrite: false,
      uniforms: {
        map: { value: tex },
        az0: { value: sky.az0 }, az1: { value: sky.az1 }, el0: { value: sky.el0 }, el1: { value: sky.el1 },
        sunDir: { value: SUN_DIR },
        exposure: { value: 1.0 },
      },
      vertexShader: /* glsl */ `
        varying vec3 vDir;
        void main() {
          vDir = normalize(position);
          vec4 p = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
          gl_Position = p.xyww;   // always on the far plane
        }`,
      fragmentShader: /* glsl */ `
        uniform sampler2D map; uniform float az0, az1, el0, el1, exposure; uniform vec3 sunDir;
        varying vec3 vDir;
        #define PI 3.141592653589793
        void main() {
          vec3 d = normalize(vDir);
          float az = atan(d.z, d.x);
          if (az < az0) az += 2.0 * PI;
          float u = (az - az0) / (az1 - az0);
          float el = asin(clamp(d.y, -1.0, 1.0));
          float v = (el - el0) / (el1 - el0);
          vec3 c = texture2D(map, vec2(clamp(u, 0.001, 0.999), clamp(v, 0.002, 0.998))).rgb;
          // the backplate is tone-mapped LDR: lift the sun glow back above 1.0 so bloom picks it up
          float s = max(dot(d, sunDir), 0.0);
          c *= exposure * (1.0 + 2.5 * pow(s, 60.0) + 0.35 * pow(s, 6.0));
          gl_FragColor = vec4(c, 1.0);
          #include <tonemapping_fragment>
          #include <colorspace_fragment>
        }`,
    });
  }, [tex]);
  return (
    <mesh position={CAMERA.position} material={mat} frustumCulled={false} renderOrder={-1}>
      <sphereGeometry args={[4000, 64, 32]} />
    </mesh>
  );
}
