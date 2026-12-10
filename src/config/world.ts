// Typed helpers around world.json (the single source of truth for every position and size).
import world from './world.json' with { type: 'json' };
import { simulateHero, bayX, HERO_BAY_X } from '../sim/trajectory.ts';

export const WORLD = world;
export { bayX, HERO_BAY_X };

/** Prefix for files in /public so the build works from any folder. */
export const asset = (p: string) => `${import.meta.env.BASE_URL}${p.replace(/^\//, '')}`;

const cam = world.camera;
const beta = (cam.lookAngleFromRoadDeg * Math.PI) / 180;
export const CAMERA = {
  position: cam.position as [number, number, number],
  forward: [-Math.cos(beta), 0, -Math.sin(beta)] as [number, number, number],
  vFov: cam.verticalFovDeg,
  designAspect: cam.aspect,
};

/** Final parked pose of the hero (also used for every parked truck, shifted to its own bay). */
const sim = simulateHero();
export const PARKED_POSE = sim.poses[sim.poses.length - 1];
export const parkedPoseForBay = (n: number) => {
  const dx = bayX(n) - HERO_BAY_X;
  return { ...PARKED_POSE, x: PARKED_POSE.x + dx, tx: PARKED_POSE.tx + dx };
};
