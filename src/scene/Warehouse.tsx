// The BAAZ distribution centre: very long, low, box-profile clad warehouse with 13 dock doors
// (one per numbered bay), dock seals, bumpers, canopy and dock lights. All positions from world.json.
import { useMemo } from 'react';
import * as THREE from 'three';
import { WORLD, bayX } from '../config/world.ts';
import { usePbr, canvasTexture } from './textures.ts';

const WH = WORLD.warehouse, DK = WORLD.docks;
const L = WH.rightX - WH.leftX, XC = (WH.leftX + WH.rightX) / 2;
const FZ = WH.frontZ, BZ = WH.frontZ - WH.depth, ZC = (FZ + BZ) / 2;
const EAVE = WH.eaveHeight, RIDGE = WH.ridgeHeight;
const DOCK_H = 1.2;   // dock floor height (truck bed height)

export function Warehouse() {
  const cladFront = usePbr('box_profile_metal_sheet', ['nor', 'rough'], [L / 1.0, EAVE / 2.0], 16);
  const cladSide = usePbr('box_profile_metal_sheet', ['nor', 'rough'], [WH.depth / 1.0, EAVE / 2.0], 16);
  const roofT = usePbr('box_profile_metal_sheet', ['nor', 'rough'], [L / 1.0, 20], 16);
  const shutter = usePbr('painted_metal_shutter', ['nor', 'rough'], [1, 1.6], 16);
  const plinth = usePbr('concrete_floor_02', ['diff', 'nor'], [L / 3, 0.4], 8);

  const mats = useMemo(() => ({
    clad: new THREE.MeshStandardMaterial({ color: '#b9c0c6', metalness: 0.55, roughness: 0.5, ...cladFront }),
    cladSide: new THREE.MeshStandardMaterial({ color: '#b9c0c6', metalness: 0.55, roughness: 0.5, ...cladSide }),
    fascia: new THREE.MeshStandardMaterial({ color: '#0c2a66', metalness: 0.45, roughness: 0.4 }),
    roof: new THREE.MeshStandardMaterial({ color: '#8f979e', metalness: 0.6, roughness: 0.45, ...roofT }),
    shutter: new THREE.MeshStandardMaterial({ color: '#c3c8cd', metalness: 0.55, roughness: 0.4, ...shutter }),
    plinth: new THREE.MeshStandardMaterial({ color: '#8b8a86', roughness: 0.9, ...plinth }),
    seal: new THREE.MeshStandardMaterial({ color: '#141414', roughness: 0.85 }),
    bumper: new THREE.MeshStandardMaterial({ color: '#0d0d0d', roughness: 0.7 }),
    steel: new THREE.MeshStandardMaterial({ color: '#7d8287', metalness: 0.8, roughness: 0.4 }),
    lamp: new THREE.MeshStandardMaterial({ color: '#fff1d6', emissive: new THREE.Color('#ffd08a'), emissiveIntensity: 6 }),
    window: new THREE.MeshStandardMaterial({ color: '#dfe6ea', metalness: 0.1, roughness: 0.25, transparent: false }),
    pipe: new THREE.MeshStandardMaterial({ color: '#9aa1a7', metalness: 0.7, roughness: 0.4 }),
    yellow: new THREE.MeshStandardMaterial({ color: '#d9a514', roughness: 0.5 }),
  }), [cladFront, cladSide, roofT, shutter, plinth]);

  const numbers = useMemo(() => Array.from({ length: DK.count }, (_, i) => canvasTexture(128, 96, (g) => {
    g.fillStyle = '#0c2a66'; g.fillRect(0, 0, 128, 96);
    g.fillStyle = '#ffffff'; g.font = '700 64px Archivo, Arial, sans-serif'; g.textAlign = 'center'; g.textBaseline = 'middle';
    g.fillText(String(i + 1).padStart(2, '0'), 64, 52);
  })), []);

  const roofGeo = useMemo(() => {
    // two shallow slopes, ridge along X
    const g = new THREE.BufferGeometry();
    const v = [
      WH.leftX - 0.3, EAVE + 0.6, FZ + 0.4, WH.rightX + 0.3, EAVE + 0.6, FZ + 0.4, WH.rightX + 0.3, RIDGE, ZC, WH.leftX - 0.3, RIDGE, ZC,
      WH.leftX - 0.3, RIDGE, ZC, WH.rightX + 0.3, RIDGE, ZC, WH.rightX + 0.3, EAVE + 0.6, BZ - 0.4, WH.leftX - 0.3, EAVE + 0.6, BZ - 0.4,
    ];
    const uv = [0, 0, 1, 0, 1, 1, 0, 1, 0, 0, 1, 0, 1, 1, 0, 1];
    g.setAttribute('position', new THREE.Float32BufferAttribute(v, 3));
    g.setAttribute('uv', new THREE.Float32BufferAttribute(uv, 2));
    g.setIndex([0, 1, 2, 0, 2, 3, 4, 5, 6, 4, 6, 7]);
    g.computeVertexNormals();
    return g;
  }, []);
  const gableGeo = useMemo(() => {
    const s = new THREE.Shape();
    s.moveTo(-WH.depth / 2, 0); s.lineTo(WH.depth / 2, 0); s.lineTo(0, RIDGE - EAVE - 0.6); s.closePath();
    return new THREE.ShapeGeometry(s);
  }, []);

  return (
    <group>
      {/* facade (road side) */}
      <mesh position={[XC, EAVE / 2, FZ]} material={mats.clad} castShadow receiveShadow>
        <planeGeometry args={[L, EAVE]} />
      </mesh>
      {/* back + end walls (closed box) */}
      <mesh position={[XC, EAVE / 2, BZ]} rotation-y={Math.PI} material={mats.clad} castShadow>
        <planeGeometry args={[L, EAVE]} />
      </mesh>
      {[WH.leftX, WH.rightX].map((x, i) => (
        <group key={x} position={[x, 0, ZC]} rotation-y={i === 0 ? -Math.PI / 2 : Math.PI / 2}>
          <mesh position={[0, EAVE / 2, 0]} material={mats.cladSide} castShadow receiveShadow><planeGeometry args={[WH.depth, EAVE]} /></mesh>
          <mesh position={[0, EAVE + 0.6, 0]} material={mats.cladSide} geometry={gableGeo} castShadow />
        </group>
      ))}
      {/* fascia band + roof */}
      <mesh position={[XC, EAVE - 0.35, FZ + 0.08]} material={mats.fascia} castShadow><boxGeometry args={[L + 0.2, 1.9, 0.16]} /></mesh>
      <mesh position={[XC, EAVE - 0.35, BZ - 0.08]} material={mats.fascia}><boxGeometry args={[L + 0.2, 1.9, 0.16]} /></mesh>
      <mesh geometry={roofGeo} material={mats.roof} castShadow receiveShadow />
      {/* concrete dock plinth */}
      <mesh position={[XC, DOCK_H / 2, FZ + 0.06]} material={mats.plinth} receiveShadow castShadow><boxGeometry args={[L, DOCK_H, 0.12]} /></mesh>
      {/* high strip windows */}
      {Array.from({ length: Math.floor(L / 12) }, (_, i) => (
        <mesh key={i} position={[WH.leftX + 6 + i * 12, 7.9, FZ + 0.03]} material={mats.window}><planeGeometry args={[8, 0.9]} /></mesh>
      ))}
      {/* rain-water down pipes */}
      {Array.from({ length: Math.floor(L / 24) + 1 }, (_, i) => (
        <mesh key={i} position={[WH.leftX + 2 + i * 24, EAVE / 2, FZ + 0.2]} material={mats.pipe} castShadow><cylinderGeometry args={[0.08, 0.08, EAVE, 10]} /></mesh>
      ))}
      {/* docks */}
      {Array.from({ length: DK.count }, (_, i) => <Dock key={i} n={i + 1} mats={mats} number={numbers[i]} />)}
      {/* continuous steel canopy over the dock row */}
      <mesh position={[(bayX(1) + bayX(DK.count)) / 2, 5.75, FZ + 1.6]} material={mats.steel} castShadow receiveShadow>
        <boxGeometry args={[Math.abs(bayX(DK.count) - bayX(1)) + 7, 0.25, 3.2]} />
      </mesh>
    </group>
  );
}

function Dock({ n, mats, number }: { n: number; mats: Record<string, THREE.Material>; number: THREE.Texture }) {
  const x = bayX(n), w = DK.doorWidth, h = DK.doorHeight;
  const z = FZ;
  return (
    <group position={[x, 0, z]}>
      <mesh position={[0, DOCK_H + h / 2, 0.05]} material={mats.shutter} receiveShadow><planeGeometry args={[w, h]} /></mesh>
      {/* dock shelter / seal */}
      <mesh position={[-(w / 2 + 0.18), DOCK_H + h / 2 + 0.1, 0.25]} material={mats.seal} castShadow><boxGeometry args={[0.36, h + 0.6, 0.5]} /></mesh>
      <mesh position={[w / 2 + 0.18, DOCK_H + h / 2 + 0.1, 0.25]} material={mats.seal} castShadow><boxGeometry args={[0.36, h + 0.6, 0.5]} /></mesh>
      <mesh position={[0, DOCK_H + h + 0.3, 0.3]} material={mats.seal} castShadow><boxGeometry args={[w + 0.72, 0.6, 0.6]} /></mesh>
      {/* bumpers + leveller lip + yellow safety edge */}
      {[-1.1, 1.1].map((bx) => <mesh key={bx} position={[bx, 0.95, 0.2]} material={mats.bumper} castShadow><boxGeometry args={[0.3, 0.45, 0.16]} /></mesh>)}
      <mesh position={[0, DOCK_H - 0.02, 0.17]} material={mats.yellow}><boxGeometry args={[w, 0.05, 0.1]} /></mesh>
      {/* dock light + bay number */}
      <mesh position={[w / 2 + 0.75, 5.0, 0.25]} material={mats.lamp}><boxGeometry args={[0.35, 0.14, 0.35]} /></mesh>
      <mesh position={[0, DOCK_H + h + 1.25, 0.04]}>
        <planeGeometry args={[0.9, 0.68]} />
        <meshStandardMaterial map={number} roughness={0.5} />
      </mesh>
    </group>
  );
}
