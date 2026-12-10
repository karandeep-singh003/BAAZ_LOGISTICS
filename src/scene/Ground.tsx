// Ground layers: forest floor, grass verges, the cleared concrete yard and the gate driveway.
// Heights are separated by a few cm so nothing flickers in the distance.
import * as THREE from 'three';
import { WORLD } from '../config/world.ts';
import { usePbr } from './textures.ts';

const R = WORLD.road, CP = WORLD.compound, G = WORLD.gate;
const SH = R.carriagewayWidth / 2 + R.pavedShoulder;   // paved edge (5 m)

function Plane({ x0, x1, z0, z1, y, children, receive = true }: { x0: number; x1: number; z0: number; z1: number; y: number; children: React.ReactNode; receive?: boolean }) {
  return (
    <mesh position={[(x0 + x1) / 2, y, (z0 + z1) / 2]} rotation-x={-Math.PI / 2} receiveShadow={receive}>
      <planeGeometry args={[x1 - x0, z1 - z0]} />
      {children}
    </mesh>
  );
}

export function Ground() {
  const forest = usePbr('forest_ground_04', ['diff', 'nor'], [1600, 1600], 4);
  const grassNear = usePbr('leafy_grass', ['diff', 'nor'], [1100, 6], 16);
  const grassFar = usePbr('leafy_grass', ['diff', 'nor'], [1100, 4], 16);
  const grassFront = usePbr('leafy_grass', ['diff', 'nor'], [70, 4], 16);
  const yard = usePbr('concrete_floor_02', ['diff', 'nor', 'rough'], [60, 38], 16);
  const drive = usePbr('asphalt_02', ['diff', 'nor', 'rough'], [3, 3], 16);
  const gx = G.centreX;
  return (
    <group>
      {/* forest floor everywhere (mostly hidden under trees) */}
      <Plane x0={-4500} x1={1500} z0={-3000} z1={3000} y={-0.3}>
        <meshStandardMaterial {...forest} color="#6f6a58" roughness={0.95} normalScale={new THREE.Vector2(0.8, 0.8)} />
      </Plane>
      {/* grass verges along both sides of the highway */}
      <Plane x0={-3000} x1={600} z0={SH} z1={SH + 14} y={-0.06}>
        <meshStandardMaterial {...grassNear} color="#a8b38a" roughness={0.92} />
      </Plane>
      <Plane x0={-3000} x1={600} z0={-SH - 9} z1={-SH} y={-0.06}>
        <meshStandardMaterial {...grassFar} color="#a8b38a" roughness={0.92} />
      </Plane>
      {/* mown grass strip in front of the compound fence */}
      <Plane x0={CP.fenceLeftX - 8} x1={CP.fenceRightX + 8} z0={CP.fenceFrontZ} z1={-SH - 9} y={-0.05}>
        <meshStandardMaterial {...grassFront} color="#b4bc93" roughness={0.9} />
      </Plane>
      {/* cleared concrete yard (whole compound) - slightly wet after rain */}
      <Plane x0={CP.fenceLeftX} x1={CP.fenceRightX} z0={CP.fenceBackZ} z1={CP.fenceFrontZ} y={0.01}>
        <meshStandardMaterial {...yard} color="#c9c7c0" roughness={0.75} metalness={0} envMapIntensity={1.2} />
      </Plane>
      {/* flared driveway from the road into the gate (wide mouth so the trailer can swing in) */}
      <mesh position={[0, 0.015, 0]} rotation-x={-Math.PI / 2} receiveShadow>
        <shapeGeometry args={[driveway(gx)]} />
        <meshStandardMaterial {...drive} color="#6e6e6e" roughness={0.55} />
      </mesh>
    </group>
  );
}

function driveway(gx: number) {
  // shape drawn in the X / -Z plane (mesh is rotated -90 deg about X, so shape Y = -world Z)
  const s = new THREE.Shape();
  const w = G.clearWidth / 2 + 1.5;
  s.moveTo(gx - 24, SH - 0.2);
  s.quadraticCurveTo(gx - w - 2, SH + 1, gx - w, -CP.fenceFrontZ - 6);
  s.lineTo(gx - w, -CP.fenceFrontZ + 0.5);
  s.lineTo(gx + w, -CP.fenceFrontZ + 0.5);
  s.lineTo(gx + w, -CP.fenceFrontZ - 6);
  s.quadraticCurveTo(gx + w + 2, SH + 1, gx + 16, SH - 0.2);
  s.closePath();
  return s;
}
