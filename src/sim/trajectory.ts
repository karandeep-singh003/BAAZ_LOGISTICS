// Hero truck motion: a real tractor + semi-trailer kinematic model.
//
// Forward driving: the tractor's rear axle follows a smooth path (straight / clothoid turns),
// the trailer is pulled by the kingpin and swings behind it (standard trailer equation).
// Reversing into the dock: the TRAILER axle follows a planned path backwards into the bay and the
// tractor heading is solved from it (hitch angle = atan(trailer curvature * trailer length)).
//
// Everything is in world metres, three.js convention: X along the road, Y up, Z across.
// Headings are angles in the X-Z plane: theta = atan2(z, x).  (+X = 0, -Z = -90 deg)
//
// This file has no three.js imports so it can also be run/tested with plain Node.

import world from '../config/world.json' with { type: 'json' };

export const TRUCK = {
  // measured from the very front of the cab, backwards
  frontAxle: 1.25,          // front bumper -> front axle
  wheelbase: 4.1,           // front axle -> tractor tandem centre
  kingpinAhead: 0.4,        // kingpin sits this far ahead of the tandem centre
  trailerLen: 8.95,         // kingpin -> trailer tri-axle centre
  trailerRearOverhang: 2.14, // trailer axle centre -> rear of container
  containerFrontAhead: 1.1, // container front is this far ahead of the kingpin
  width: world.truck.width,
  tractorRearOverhang: 1.25, // tandem centre -> tractor chassis end
  wheelRadius: 0.53,
  maxSteer: (38 * Math.PI) / 180,
};

export type Pose = {
  x: number; z: number; heading: number;          // tractor rear-axle (tandem) centre + heading
  tx: number; tz: number; tHeading: number;       // trailer axle centre + heading (facing direction)
  steer: number;                                  // front wheel steering angle (rad, + = left)
  dist: number;                                   // signed cumulative distance travelled (for wheel spin)
  reverse: boolean;
};

const DS = 0.05;

// ------------------------------------------------------------------ path building (curvature integration)
type Seg = { kind: 'straight'; len: number } | { kind: 'turn'; angle: number; radius: number; ramp: number };
type PathPt = { x: number; z: number; h: number; k: number };

function buildPath(start: PathPt, segs: Seg[]): PathPt[] {
  const pts: PathPt[] = [{ ...start, k: 0 }];
  let { x, z, h } = start;
  const push = (k: number) => {
    h += k * DS; x += Math.cos(h) * DS; z += Math.sin(h) * DS;
    pts.push({ x, z, h, k });
  };
  for (const s of segs) {
    if (s.kind === 'straight') {
      for (let d = 0; d < s.len; d += DS) push(0);
    } else {
      // clothoid ramp in, constant arc, clothoid ramp out => smooth steering.
      // Step counts are integers and the last arc step absorbs the remainder, so the turn angle is exact.
      const sign = Math.sign(s.angle), kMax = 1 / s.radius;
      const nr = Math.round(s.ramp / DS);
      const rampAngle = kMax * DS * nr / 2;
      let remaining = Math.abs(s.angle) - 2 * rampAngle;
      for (let i = 0; i < nr; i++) push(sign * kMax * ((i + 0.5) / nr));
      while (remaining > 1e-12) { const step = Math.min(kMax * DS, remaining); push(sign * step / DS); remaining -= step; }
      for (let i = 0; i < nr; i++) push(sign * kMax * (1 - (i + 0.5) / nr));
    }
  }
  return pts;
}
const end = (p: PathPt[]) => p[p.length - 1];

// ------------------------------------------------------------------ layout values from the single config
const G = world.gate, CP = world.compound, WH = world.warehouse, DK = world.docks, HR = world.heroRoute;
export const bayX = (n: number) => DK.firstBayX + (n - 1) * DK.spacing;
export const HERO_BAY_X = bayX(DK.reservedBay);
// trailer axle centre when docked: container rear 0.3 m off the wall (dock bumpers)
const DOCKED_AXLE_Z = WH.frontZ + 0.3 + TRUCK.trailerRearOverhang;

// ------------------------------------------------------------------ 1) reverse leg, planned as "driving forward OUT of the bay", then reversed
// Driving out of the bay faces +Z (towards the road). To end facing -X (left) we turn by +90 deg (h: 90 -> 180).
// Played backwards this is the reverse-in manoeuvre: truck faces -X, trailer swings round into the bay.
function reverseOutPath(radius: number) {
  return buildPath({ x: HERO_BAY_X, z: DOCKED_AXLE_Z, h: Math.PI / 2, k: 0 }, [
    { kind: 'straight', len: HR.dockStraight },
    { kind: 'turn', angle: Math.PI / 2, radius, ramp: HR.reverseRamp },
    { kind: 'straight', len: HR.reverseLeadIn },
  ]);
}
// solve the reverse radius so the trailer starts reversing exactly from the yard lane
function solveReverse() {
  let lo = 8, hi = 60;
  for (let i = 0; i < 50; i++) {
    const mid = (lo + hi) / 2;
    const p = reverseOutPath(mid);
    if (end(p).z > HR.insideLaneZ) hi = mid; else lo = mid;   // bigger radius -> ends further from the wall
  }
  return reverseOutPath((lo + hi) / 2);
}

// ------------------------------------------------------------------ 2) forward leg: road -> gate -> yard lane
function forwardPath(trailerStopX: number) {
  const R1 = HR.turnIntoGateRadius, R2 = HR.yardTurnRadius;
  // turn into the gate: built from the origin, then shifted so that it lines up with the gate centre
  const probe = buildPath({ x: 0, z: HR.laneZ, h: 0, k: 0 }, [
    { kind: 'turn', angle: -Math.PI / 2, radius: R1, ramp: HR.turnRamp },
  ]);
  const shiftX = G.centreX - end(probe).x;
  const turnStartX = shiftX;
  const afterTurnZ = end(probe).z;
  // straight through the gate until the yard turn so that the turn ends on the lane
  const probe2 = buildPath({ x: 0, z: 0, h: -Math.PI / 2, k: 0 }, [{ kind: 'turn', angle: -Math.PI / 2, radius: R2, ramp: HR.turnRamp }]);
  const turn2Drop = end(probe2).z;  // (negative) z change of the yard turn
  const throughLen = afterTurnZ - (HR.insideLaneZ - turn2Drop);
  const path = buildPath({ x: HR.startX, z: HR.laneZ, h: 0, k: 0 }, [
    { kind: 'straight', len: turnStartX - HR.startX },
    { kind: 'turn', angle: -Math.PI / 2, radius: R1, ramp: HR.turnRamp },
    { kind: 'straight', len: Math.max(0, throughLen) },
    { kind: 'turn', angle: -Math.PI / 2, radius: R2, ramp: HR.turnRamp },
    { kind: 'straight', len: 200 },
  ]);
  return { path, stopTrailerX: trailerStopX };
}

// ------------------------------------------------------------------ simulate
function wrap(a: number) { while (a > Math.PI) a -= 2 * Math.PI; while (a < -Math.PI) a += 2 * Math.PI; return a; }

let cached: { poses: Pose[]; forwardCount: number } | null = null;
export function simulateHero() {
  if (cached) return cached;
  const rev = solveReverse();                              // trailer-axle path, OUT of the bay
  const revStart = end(rev);                               // where the trailer axle must be when reversing starts
  const { path } = forwardPath(revStart.x);
  const poses: Pose[] = [];
  // --- forward: tractor rear axle follows path, trailer by ODE
  let th = 0; // trailer heading
  let dist = 0;
  let prevK: { x: number; z: number } | null = null;
  for (let i = 0; i < path.length; i++) {
    const p = path[i];
    const kx = p.x + Math.cos(p.h) * TRUCK.kingpinAhead, kz = p.z + Math.sin(p.h) * TRUCK.kingpinAhead;
    if (prevK) {
      const dx = kx - prevK.x, dz = kz - prevK.z, ds = Math.hypot(dx, dz);
      if (ds > 1e-9) th += (ds / TRUCK.trailerLen) * Math.sin(wrap(Math.atan2(dz, dx) - th));
    }
    prevK = { x: kx, z: kz };
    const tx = kx - Math.cos(th) * TRUCK.trailerLen, tz = kz - Math.sin(th) * TRUCK.trailerLen;
    if (i > 0) dist += DS;
    poses.push({ x: p.x, z: p.z, heading: p.h, tx, tz, tHeading: th, steer: Math.atan(TRUCK.wheelbase * p.k), dist, reverse: false });
    // stop when the trailer axle has reached the reversing start point (on the lane, past the bay)
    // stop once heading ~ -X (yard lane) and the trailer axle has reached the reversing start point
    if (Math.abs(wrap(p.h - Math.PI)) < 0.02 && tx <= revStart.x) break;
  }
  const forwardCount = poses.length;
  // --- reverse: walk the out-of-bay path backwards; tractor solved from trailer curvature
  for (let i = rev.length - 1; i >= 0; i--) {
    const a = rev[i];
    const tHeading = a.h;                                         // trailer faces "out" direction
    const hitch = Math.atan(a.k * TRUCK.trailerLen);
    const heading = tHeading + hitch;
    const kx = a.x + Math.cos(tHeading) * TRUCK.trailerLen, kz = a.z + Math.sin(tHeading) * TRUCK.trailerLen;
    const x = kx - Math.cos(heading) * TRUCK.kingpinAhead, z = kz - Math.sin(heading) * TRUCK.kingpinAhead;
    const prev = poses[poses.length - 1];
    dist -= Math.hypot(x - prev.x, z - prev.z);
    poses.push({ x, z, heading, tx: a.x, tz: a.z, tHeading, steer: 0, dist, reverse: true });
  }
  // tractor steering in reverse from its own path curvature
  const n = 8; // finite-difference window (0.4 m each side) keeps the steering smooth
  for (let i = forwardCount; i < poses.length; i++) {
    const a = poses[Math.max(forwardCount + 1, i - n)], c = poses[Math.min(poses.length - 1, i + n)];
    const ds = Math.hypot(c.x - a.x, c.z - a.z);
    const k = ds > 1e-6 ? wrap(c.heading - a.heading) / ds : 0;
    poses[i].steer = Math.max(-TRUCK.maxSteer, Math.min(TRUCK.maxSteer, Math.atan(TRUCK.wheelbase * -k)));
  }
  cached = { poses, forwardCount };
  return cached;
}

// ------------------------------------------------------------------ geometry helpers (used by the app and the checks)
export function cabFront(p: Pose) {
  const d = TRUCK.wheelbase + TRUCK.frontAxle;
  return { x: p.x + Math.cos(p.heading) * d, z: p.z + Math.sin(p.heading) * d };
}
export function kingpin(p: Pose) {
  return { x: p.x + Math.cos(p.heading) * TRUCK.kingpinAhead, z: p.z + Math.sin(p.heading) * TRUCK.kingpinAhead };
}
/** Oriented rectangles (top view) of the tractor and the trailer for clearance checks. */
export function footprints(p: Pose) {
  const fr = TRUCK.wheelbase + TRUCK.frontAxle, rr = TRUCK.tractorRearOverhang;
  const tractor = { cx: p.x + Math.cos(p.heading) * (fr - rr) / 2, cz: p.z + Math.sin(p.heading) * (fr - rr) / 2, h: p.heading, hl: (fr + rr) / 2, hw: TRUCK.width / 2 };
  const ahead = TRUCK.trailerLen + TRUCK.containerFrontAhead, behind = TRUCK.trailerRearOverhang;
  const trailer = { cx: p.tx + Math.cos(p.tHeading) * (ahead - behind) / 2, cz: p.tz + Math.sin(p.tHeading) * (ahead - behind) / 2, h: p.tHeading, hl: (ahead + behind) / 2, hw: TRUCK.width / 2 };
  return [tractor, trailer];
}
