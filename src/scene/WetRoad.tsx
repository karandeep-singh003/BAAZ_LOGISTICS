// Physically-motivated wet asphalt.
// A planar mirror (three.js Reflector, colour-masked so it is invisible) renders the scene reflected
// in the road plane every frame. The asphalt's normal PBR material then adds that reflection as a
// Fresnel-weighted specular layer: standing water (black in the wet mask) is near-mirror, damp asphalt
// gets a weaker, blurred reflection broken up by the asphalt normal map.
import { useLayoutEffect, useMemo, useRef } from 'react';
import { useThree } from '@react-three/fiber';
import * as THREE from 'three';
import { Reflector } from 'three/examples/jsm/objects/Reflector.js';
import { debug, settings, story } from '../state.ts';

const RES = () => (settings.ultra ? 0.5 : 0.35);

type Props = {
  width: number; length: number; position: [number, number, number];
  map?: THREE.Texture; normalMap?: THREE.Texture; wet: THREE.Texture;
  color: string; hide?: () => THREE.Object3D[];
};

export function WetRoad({ width, length, position, map, normalMap, wet, color, hide }: Props) {
  const size = useThree((s) => s.size);
  const dpr = useThree((s) => s.viewport.dpr);
  const road = useRef<THREE.Mesh>(null!);
  const lastP = useRef(-1);
  const frames = useRef(0);
  const geo = useMemo(() => new THREE.PlaneGeometry(length, width), [length, width]);

  const reflector = useMemo(() => {
    const r = new Reflector(geo, {
      textureWidth: Math.round(size.width * dpr * RES()),
      textureHeight: Math.round(size.height * dpr * RES()),
      clipBias: 0.003,
      color: 0x000000,
    });
    // invisible in the colour pass, but still triggers its reflection render every frame
    const m = r.material as THREE.ShaderMaterial;
    m.colorWrite = false; m.depthWrite = false;
    r.renderOrder = -2;
    return r;
  }, [geo]);
  useLayoutEffect(() => {
    reflector.getRenderTarget().setSize(Math.round(size.width * dpr * RES()), Math.round(size.height * dpr * RES()));
    frames.current = 0;
  }, [reflector, size, dpr]);

  const mat = useMemo(() => {
    const m = new THREE.MeshStandardMaterial({ map, normalMap, color, roughness: 0.55, metalness: 0, envMapIntensity: 0.35 });
    m.normalScale.set(0.7, 0.7);
    const uniforms = {
      tReflect: { value: reflector.getRenderTarget().texture },
      reflMatrix: { value: (reflector.material as THREE.ShaderMaterial).uniforms.textureMatrix.value },
      tWet: { value: wet },
      wetRepeat: { value: wet.repeat },
      texel: { value: new THREE.Vector2(1 / 960, 1 / 540) },
    };
    m.onBeforeCompile = (sh) => {
      Object.assign(sh.uniforms, uniforms);
      sh.vertexShader = sh.vertexShader
        .replace('#include <common>', '#include <common>\nuniform mat4 reflMatrix;\nvarying vec4 vReflUv;\nvarying vec2 vWetUv;\nuniform vec2 wetRepeat;')
        .replace('#include <begin_vertex>', '#include <begin_vertex>\nvReflUv = reflMatrix * vec4(position, 1.0);\nvWetUv = uv * wetRepeat;');
      sh.fragmentShader = sh.fragmentShader
        .replace('#include <common>', '#include <common>\nuniform sampler2D tReflect;\nuniform sampler2D tWet;\nuniform vec2 texel;\nvarying vec4 vReflUv;\nvarying vec2 vWetUv;')
        // wetness drives the surface roughness and darkens the asphalt (wet surfaces look darker)
        .replace('#include <roughnessmap_fragment>', `#include <roughnessmap_fragment>
          float wetMask = texture2D(tWet, vWetUv).g;          // 0 = standing water, ~0.6 = damp
          float water = 1.0 - smoothstep(0.08, 0.45, wetMask);
          roughnessFactor = mix(0.42, 0.05, water);
          diffuseColor.rgb *= mix(0.72, 0.45, water);`)
        .replace('#include <opaque_fragment>', /* glsl */ `
          float ndv = clamp(dot(normalize(normal), normalize(vViewPosition)), 0.0, 1.0);
          float fres = 0.02 + 0.98 * pow(1.0 - ndv, 5.0);
          // distort the mirror by the asphalt bumps (less in standing water)
          vec2 offs = normal.xy * mix(0.035, 0.006, water);
          vec2 ruv = vReflUv.xy / vReflUv.w + offs;
          float spread = mix(6.0, 1.0, water);
          vec3 refl = texture2D(tReflect, ruv).rgb * 0.4;
          refl += texture2D(tReflect, ruv + vec2(texel.x, 0.0) * spread).rgb * 0.15;
          refl += texture2D(tReflect, ruv - vec2(texel.x, 0.0) * spread).rgb * 0.15;
          refl += texture2D(tReflect, ruv + vec2(0.0, texel.y) * spread * 3.0).rgb * 0.15;
          refl += texture2D(tReflect, ruv - vec2(0.0, texel.y) * spread * 3.0).rgb * 0.15;
          float strength = fres * mix(0.55, 1.0, water);
          outgoingLight = mix(outgoingLight, refl, clamp(strength, 0.0, 0.92));
          ${debug === 'refl' ? 'outgoingLight = refl;' : ''}${debug === 'base' ? 'outgoingLight = vec3(fres);' : ''}
          #include <opaque_fragment>`);
    };
    return m;
  }, [map, normalMap, color, wet, reflector]);

  // the road and other listed objects must not appear in (or sample) their own reflection pass
  useLayoutEffect(() => {
    const orig = reflector.onBeforeRender.bind(reflector);
    reflector.onBeforeRender = (renderer, scene, camera, ...rest) => {
      // fixed camera: the mirror image only changes when the truck / barrier move
      if (story.progress === lastP.current && frames.current > 30) return;
      lastP.current = story.progress; frames.current++;
      const extra = hide?.() ?? [];
      const prev = extra.map((o) => o.visible);
      road.current.visible = false;
      extra.forEach((o) => (o.visible = false));
      orig(renderer, scene, camera, ...(rest as [THREE.BufferGeometry, THREE.Material, THREE.Group]));
      road.current.visible = true;
      extra.forEach((o, i) => (o.visible = prev[i]));
    };
  }, [reflector, hide]);

  return (
    <group position={position} rotation-x={-Math.PI / 2}>
      <primitive object={reflector} />
      <mesh ref={road} geometry={geo} material={mat} receiveShadow />
    </group>
  );
}
