// Physical validation of the hero route: clearances, steering limits, hitch angle.
//   node scripts/check-route.ts
import world from '../src/config/world.json' with { type: 'json' };
import { simulateHero, footprints, bayX, TRUCK, cabFront, type Pose } from '../src/sim/trajectory.ts';

type Rect = { cx: number; cz: number; h: number; hl: number; hw: number };
const corners = (r: Rect) => { const c = Math.cos(r.h), s = Math.sin(r.h); return [[1, 1], [1, -1], [-1, -1], [-1, 1]].map(([a, b]) => ({ x: r.cx + c * a * r.hl - s * b * r.hw, z: r.cz + s * a * r.hl + c * b * r.hw })); };
// signed separation along SAT axes (>0 = gap in metres, <0 = overlap)
function gap(a: Rect, b: Rect) {
  let best = -Infinity;
  for (const r of [a, b]) for (const ang of [r.h, r.h + Math.PI / 2]) {
    const ax = Math.cos(ang), az = Math.sin(ang);
    const pa = corners(a).map((p) => p.x * ax + p.z * az), pb = corners(b).map((p) => p.x * ax + p.z * az);
    best = Math.max(best, Math.min(...pb) - Math.max(...pa), Math.min(...pa) - Math.max(...pb));
  }
  return best;
}
const pointRect = (x: number, z: number, hw = 0.2): Rect => ({ cx: x, cz: z, h: 0, hl: hw, hw });
const { poses, forwardCount } = simulateHero();
const W = world, G = W.gate, CP = W.compound;
const parked: Rect[] = W.fleet.bays.map((n: number) => ({ cx: bayX(n), cz: W.warehouse.frontZ + 0.3 + 16.04 / 2, h: Math.PI / 2, hl: 16.5 / 2, hw: TRUCK.width / 2 }));
const gl = G.centreX - G.clearWidth / 2, gr = G.centreX + G.clearWidth / 2;
const posts = [pointRect(gl - 0.2, G.z), pointRect(gr + 0.2, G.z)];
const sc = G.securityCabin;
const cabin: Rect = { cx: sc.centreX, cz: sc.z, h: 0, hl: sc.size[0] / 2, hw: sc.size[2] / 2 };
let minParked = Infinity, minPost = Infinity, minCabin = Infinity, maxSteer = 0, maxHitch = 0, fenceHits = 0, wallGap = Infinity;
const wrap = (a: number) => Math.atan2(Math.sin(a), Math.cos(a));
for (const p of poses) {
  const fp = footprints(p);
  for (const f of fp) {
    for (const r of parked) minParked = Math.min(minParked, gap(f, r));
    for (const r of posts) minPost = Math.min(minPost, gap(f, r));
    minCabin = Math.min(minCabin, gap(f, cabin));
    // fence line (front) outside the gate opening
    for (const c of corners(f)) if (Math.abs(c.z - G.z) < 0.15 && (c.x < gl || c.x > gr) && c.x > CP.fenceLeftX && c.x < CP.fenceRightX) fenceHits++;
    for (const c of corners(f)) wallGap = Math.min(wallGap, c.z - W.warehouse.frontZ);
  }
  maxSteer = Math.max(maxSteer, Math.abs(p.steer));
  maxHitch = Math.max(maxHitch, Math.abs(wrap(p.heading - p.tHeading)));
}
const last = poses[poses.length - 1];
const deg = (r: number) => (r * 180 / Math.PI).toFixed(1);
console.log(`poses: ${poses.length} (forward ${forwardCount}, reverse ${poses.length - forwardCount})`);
console.log(`min gap to parked trucks: ${minParked.toFixed(2)} m`);
console.log(`min gap to gate posts:    ${minPost.toFixed(2)} m`);
console.log(`min gap to security cabin:${minCabin.toFixed(2)} m`);
console.log(`fence corner crossings outside opening: ${fenceHits}`);
console.log(`closest approach to dock wall: ${wallGap.toFixed(2)} m (should be ~0.3)`);
console.log(`max steering ${deg(maxSteer)} deg (limit ${deg(TRUCK.maxSteer)}), max hitch angle ${deg(maxHitch)} deg`);
console.log(`final: trailer axle (${last.tx.toFixed(2)}, ${last.tz.toFixed(2)}) heading ${deg(last.tHeading)}; bay x ${bayX(W.docks.reservedBay)}; tractor-trailer straight: ${deg(wrap(last.heading - last.tHeading))}`);
const fw = poses[forwardCount - 1]; const cf = cabFront(fw);
console.log(`forward stop: cab front (${cf.x.toFixed(1)}, ${cf.z.toFixed(1)})`);
const seam = poses[forwardCount];
console.log(`forward->reverse seam jump: ${Math.hypot(seam.x - fw.x, seam.z - fw.z).toFixed(3)} m, heading ${deg(wrap(seam.heading - fw.heading))}`);
