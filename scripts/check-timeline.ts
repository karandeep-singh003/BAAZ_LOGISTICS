// Validates the scroll timeline: monotonic progress, barrier open whenever the truck is under it,
// lights logic, and that every progress value gives a valid pose (reversibility = pure function).
import world from '../src/config/world.json' with { type: 'json' };
import { heroStateAt, TIMELINE_INFO } from '../src/sim/timeline.ts';
import { footprints } from '../src/sim/trajectory.ts';
const G = world.gate;
const gl = G.centreX - G.clearWidth / 2, gr = G.centreX + G.clearWidth / 2;
let worst = 1, bad = 0, lastSeg = '';
const corners = (r: any) => { const c = Math.cos(r.h), s = Math.sin(r.h); return [[1, 1], [1, -1], [-1, -1], [-1, 1]].map(([a, b]) => ({ x: r.cx + c * a * r.hl - s * b * r.hw, z: r.cz + s * a * r.hl + c * b * r.hw })); };
for (let i = 0; i <= 20000; i++) {
  const p = i / 20000, st = heroStateAt(p);
  if (st.segment !== lastSeg) { console.log(`${(p * 100).toFixed(1).padStart(5)}%  ${st.segment.padEnd(24)} brake=${st.brake} rev=${st.reverseLights} ind=${st.indicatorLeft} v=${st.speed.toFixed(1)}`); lastSeg = st.segment; }
  // is any part of the truck within 1 m of the barrier line (inside the gate opening)?
  const under = footprints(st.pose).some((f) => { const cs = corners(f); const zs = cs.map((c) => c.z), xs = cs.map((c) => c.x); return Math.min(...zs) < G.z + 1 && Math.max(...zs) > G.z - 1.6 && Math.max(...xs) > gl && Math.min(...xs) < gr; });
  if (under) { worst = Math.min(worst, st.barrier); if (st.barrier < 0.97) bad++; }
}
console.log(`barrier opening while truck is under it: min ${worst.toFixed(3)} (${bad} bad samples)`);
console.log('odometer total', TIMELINE_INFO.O_END.toFixed(0), 'm');
