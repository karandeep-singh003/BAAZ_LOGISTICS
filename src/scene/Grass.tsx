// Real 3D grass blades on the verge around the viewer (instanced, wind-swayed, lit + shadowed).
import { useLayoutEffect, useMemo, useRef } from 'react';
import { useFrame } from '@react-three/fiber';
import * as THREE from 'three';
import { WORLD, CAMERA } from '../config/world.ts';
import { rng } from './textures.ts';
import { settings, noReflect } from '../state.ts';

const SH = WORLD.road.carriagewayWidth / 2 + WORLD.road.pavedShoulder;
const [CX, , CZ] = CAMERA.position;

function bladeGeometry() {
  // tapered blade, 4 segments, bends forward along +Z
  const seg = 4, w = 0.018, pos: number[] = [], idx: number[] = [];
  for (let i = 0; i <= seg; i++) {
    const t = i / seg, ww = w * (1 - t * 0.92);
    pos.push(-ww, t, t * t * 0.18, ww, t, t * t * 0.18);
  }
  for (let i = 0; i < seg; i++) { const a = i * 2; idx.push(a, a + 1, a + 3, a, a + 3, a + 2); }
  const g = new THREE.BufferGeometry();
  g.setAttribute('position', new THREE.Float32BufferAttribute(pos, 3));
  g.setIndex(idx); g.computeVertexNormals();
  return g;
}

export function Grass() {
  const ref = useRef<THREE.InstancedMesh>(null!);
  const count = settings.ultra ? 190000 : settings.rich ? 120000 : 50000;
  const uniforms = useMemo(() => ({ uTime: { value: 0 } }), []);
  const mat = useMemo(() => {
    const m = new THREE.MeshStandardMaterial({ roughness: 0.6, side: THREE.DoubleSide, vertexColors: false });
    m.onBeforeCompile = (sh) => {
      sh.uniforms.uTime = uniforms.uTime;
      sh.vertexShader = sh.vertexShader
        .replace('#include <common>', '#include <common>\nuniform float uTime;')
        .replace('#include <begin_vertex>', `#include <begin_vertex>
          float h = position.y;
          vec4 wp = instanceMatrix * vec4(0.0, 0.0, 0.0, 1.0);
          float sway = sin(uTime * 1.3 + wp.x * 0.35 + wp.z * 0.21) * 0.5 + sin(uTime * 2.1 + wp.x * 0.9) * 0.25;
          transformed.x += sway * 0.06 * h * h;
          transformed.z += sway * 0.03 * h * h;`);
      // darker at the root (self shadowing), lighter tips
      sh.fragmentShader = sh.fragmentShader.replace('#include <color_fragment>', '#include <color_fragment>');
    };
    return m;
  }, [uniforms]);
  const geo = useMemo(() => bladeGeometry(), []);
  useLayoutEffect(() => {
    const r = rng(77), m = new THREE.Matrix4(), q = new THREE.Quaternion(), e = new THREE.Euler(), p = new THREE.Vector3(), s = new THREE.Vector3();
    const c = new THREE.Color();
    let i = 0;
    while (i < count) {
      // dense near the viewer, thinning out along the verge
      const x = CX - 70 + r() * 95;
      const z = SH + 0.4 + Math.pow(r(), 1.3) * 22;
      const d = Math.hypot(x - CX, z - CZ);
      if (r() > Math.min(1, 9 / Math.max(d, 1)) + 0.12) continue;
      // mown roadside verge: short grass with the odd taller tuft
      const h = 0.09 + r() * 0.16 + (r() < 0.05 ? 0.22 : 0);
      e.set((r() - 0.5) * 0.5, r() * Math.PI * 2, (r() - 0.5) * 0.5);
      q.setFromEuler(e); p.set(x, -0.06, z); s.set(1 + r() * 0.8, h, 1);
      m.compose(p, q, s);
      ref.current.setMatrixAt(i, m);
      const dry = r();
      c.setRGB(0.07 + dry * 0.12, 0.14 + dry * 0.08, 0.03 + dry * 0.03);
      ref.current.setColorAt(i, c);
      i++;
    }
    ref.current.instanceMatrix.needsUpdate = true;
    if (ref.current.instanceColor) ref.current.instanceColor.needsUpdate = true;
    ref.current.computeBoundingSphere();
    const mesh = ref.current; noReflect.add(mesh);
    return () => { noReflect.delete(mesh); };
  }, [count]);
  useFrame((_, dt) => { uniforms.uTime.value += dt; });
  return <instancedMesh ref={ref} args={[geo, mat, count]} receiveShadow frustumCulled={false} />;
}
