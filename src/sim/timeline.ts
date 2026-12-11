// Scroll timeline: maps scroll progress (0..1) to the hero truck's state.
// Everything is a pure function of progress, so scrolling backwards replays the same states exactly.
//
// The truck's motion is split into story segments. Each segment gets a share of the scroll and, inside
// a segment, scroll maps to *driving time* computed from a planned speed profile v(o) - so the truck
// accelerates and brakes naturally while the user scrolls at a constant rate.

import world from '../config/world.json' with { type: 'json' };
import { simulateHero, cabFront, TRUCK, type Pose } from './trajectory.ts';

const G = world.gate;
const { poses, forwardCount } = simulateHero();

// odometer: distance actually driven (forward + reverse both count positive)
const odo = new Float64Array(poses.length);
for (let i = 1; i < poses.length; i++) odo[i] = odo[i - 1] + Math.hypot(poses[i].x - poses[i - 1].x, poses[i].z - poses[i - 1].z);
const O_END = odo[poses.length - 1];
const O_FWD_END = odo[forwardCount - 1];
const firstIdx = (fn: (p: Pose, i: number) => boolean) => { for (let i = 0; i < poses.length; i++) if (fn(poses[i], i)) return i; return poses.length - 1; };

// key positions along the route
const iTurn1 = firstIdx((p) => Math.abs(p.steer) > 1e-4);
const O_TURN1 = odo[iTurn1];
const iFrontAtGate = firstIdx((p) => cabFront(p).z < G.z);
const O_FRONT_AT_GATE = odo[iFrontAtGate];
const trailerRearZ = (p: Pose) => p.tz - Math.sin(p.tHeading) * TRUCK.trailerRearOverhang;
const iRearPastGate = firstIdx((p, i) => i > iFrontAtGate && trailerRearZ(p) < G.z - 1.5);
const O_REAR_PAST_GATE = odo[iRearPastGate];
const O_BRAKE1 = O_TURN1 - 95;                       // start braking for the turn

// planned speed (m/s) as a function of odometer
const CRUISE = 19, TURN = 4.8, GATE = 3.0, YARD = 3.6, REV = 1.25, VMIN = 0.25;
export function speedAt(o: number): number {
  if (o < O_BRAKE1) return CRUISE;
  if (o < O_TURN1) return lerp(CRUISE, TURN, ease((o - O_BRAKE1) / (O_TURN1 - O_BRAKE1)));
  if (o < O_FRONT_AT_GATE - 6) return lerp(TURN, GATE, (o - O_TURN1) / Math.max(1, O_FRONT_AT_GATE - 6 - O_TURN1));
  if (o < O_REAR_PAST_GATE) return GATE;
  if (o < O_FWD_END - 16) return lerp(GATE, YARD, Math.min(1, (o - O_REAR_PAST_GATE) / 10));
  if (o < O_FWD_END) return Math.max(VMIN, YARD * Math.sqrt((O_FWD_END - o) / 16));   // constant deceleration to a stop
  const r = o - O_FWD_END, left = O_END - o;
  return Math.max(VMIN, Math.min(REV, REV * Math.sqrt(r / 3), REV * Math.sqrt(left / 4)));
}
function lerp(a: number, b: number, t: number) { return a + (b - a) * Math.min(1, Math.max(0, t)); }
function ease(t: number) { t = Math.min(1, Math.max(0, t)); return t * t * (3 - 2 * t); }

// story segments: [odometer from, odometer to, share of scroll]. Holds have from === to.
type Seg = { o0: number; o1: number; w: number; label: string };
const SEGS: Seg[] = [
  { o0: 0, o1: 0, w: 0.05, label: 'empty road' },
  { o0: 0, o1: O_BRAKE1, w: 0.25, label: 'approach' },
  { o0: O_BRAKE1, o1: O_TURN1, w: 0.09, label: 'braking' },
  { o0: O_TURN1, o1: O_FRONT_AT_GATE, w: 0.12, label: 'turn in - brand reveal' },
  { o0: O_FRONT_AT_GATE, o1: O_REAR_PAST_GATE + 4, w: 0.10, label: 'through the barrier' },
  { o0: O_REAR_PAST_GATE + 4, o1: O_FWD_END, w: 0.12, label: 'yard' },
  { o0: O_FWD_END, o1: O_FWD_END, w: 0.03, label: 'stop - select reverse' },
  { o0: O_FWD_END, o1: O_END, w: 0.18, label: 'reversing into the hero bay' },
  { o0: O_END, o1: O_END, w: 0.06, label: 'parked' },
];
// per segment: cumulative driving-time table so scroll -> time -> odometer
const segTables = SEGS.map((s) => {
  if (s.o1 <= s.o0) return null;
  const n = 400, os = new Float64Array(n + 1), ts = new Float64Array(n + 1);
  for (let i = 0; i <= n; i++) {
    os[i] = s.o0 + (s.o1 - s.o0) * (i / n);
    if (i > 0) ts[i] = ts[i - 1] + (os[i] - os[i - 1]) / speedAt((os[i] + os[i - 1]) / 2);
  }
  return { os, ts };
});
const segStart: number[] = []; { let a = 0; for (const s of SEGS) { segStart.push(a); a += s.w; } }

export function odometerAt(progress: number): { o: number; seg: number } {
  const p = Math.min(1, Math.max(0, progress));
  let k = SEGS.length - 1;
  for (let i = 0; i < SEGS.length; i++) if (p < segStart[i] + SEGS[i].w) { k = i; break; }
  const s = SEGS[k], tab = segTables[k];
  const local = Math.min(1, Math.max(0, (p - segStart[k]) / s.w));
  if (!tab) return { o: s.o0, seg: k };
  const T = tab.ts[tab.ts.length - 1] * local;
  // binary search time -> odometer
  let lo = 0, hi = tab.ts.length - 1;
  while (hi - lo > 1) { const m = (lo + hi) >> 1; if (tab.ts[m] <= T) lo = m; else hi = m; }
  const f = (T - tab.ts[lo]) / Math.max(1e-9, tab.ts[hi] - tab.ts[lo]);
  return { o: tab.os[lo] + (tab.os[hi] - tab.os[lo]) * f, seg: k };
}

export function poseAt(o: number): Pose {
  let lo = 0, hi = poses.length - 1;
  while (hi - lo > 1) { const m = (lo + hi) >> 1; if (odo[m] <= o) lo = m; else hi = m; }
  const a = poses[lo], b = poses[hi];
  const f = Math.min(1, Math.max(0, (o - odo[lo]) / Math.max(1e-9, odo[hi] - odo[lo])));
  const la = (x: number, y: number) => x + (y - x) * f;
  const lang = (x: number, y: number) => x + Math.atan2(Math.sin(y - x), Math.cos(y - x)) * f;
  return {
    x: la(a.x, b.x), z: la(a.z, b.z), heading: lang(a.heading, b.heading),
    tx: la(a.tx, b.tx), tz: la(a.tz, b.tz), tHeading: lang(a.tHeading, b.tHeading),
    steer: la(a.steer, b.steer), dist: la(a.dist, b.dist), reverse: b.reverse && a.reverse,
  };
}

export type HeroState = {
  pose: Pose;
  speed: number;            // planned speed at this point (m/s)
  brake: boolean;
  reverseLights: boolean;
  indicatorLeft: boolean;
  barrier: number;          // 0 closed .. 1 fully open
  segment: string;
  progress: number;
};

export function heroStateAt(progress: number): HeroState {
  const { o, seg } = odometerAt(progress);
  const label = SEGS[seg].label;
  const pose = poseAt(o);
  const v = speedAt(o);
  const dvdo = speedAt(o + 0.5) - speedAt(o - 0.5);
  const braking = (dvdo < -0.004 && v > VMIN + 0.05 && o > 0)
    || label === 'stop - select reverse'
    || (pose.reverse && O_END - o < 3.5 && label !== 'parked')
    || (label === 'parked' && (progress - segStart[seg]) / SEGS[seg].w < 0.35);
  const indicatorLeft = o > O_BRAKE1 - 140 && o < O_TURN1 + 20 && o > 0;
  // barrier opens as the cab approaches, closes once the trailer has cleared it
  const open = ease((o - (O_FRONT_AT_GATE - 26)) / 16);
  const close = ease((o - (O_REAR_PAST_GATE + 3)) / 10);
  return {
    pose, speed: v, brake: braking,
    reverseLights: label === 'stop - select reverse' ? (progress - segStart[seg]) / SEGS[seg].w > 0.4 : label === 'reversing into the hero bay',
    indicatorLeft,
    barrier: Math.max(0, open - close),
    segment: label,
    progress,
  };
}

export const TIMELINE_INFO = { O_END, O_FWD_END, O_TURN1, O_FRONT_AT_GATE, O_REAR_PAST_GATE, segments: SEGS.map((s, i) => ({ ...s, start: segStart[i] })) };
