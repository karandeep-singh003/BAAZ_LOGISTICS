// Phase 0 blueprint generator.
// Reads world-config.json (the single source of truth) and draws:
//   1. site-plan.svg   - top-down map of the whole world
//   2. camera-view.svg - what the FIXED camera actually sees (real perspective maths)
// It also prints checks: is everything inside the frame, and how big things look on screen.
// Run:  node generate.mjs

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const W = JSON.parse(fs.readFileSync(path.join(here, 'world-config.json'), 'utf8'));
const T = W.truck;
const rad = (d) => (d * Math.PI) / 180;

// ---------------------------------------------------------------- world layout (derived)
const bayX = (n) => W.docks.firstBayX + (n - 1) * W.docks.spacing; // bay n -> x
const wallZ = W.warehouse.frontZ;
const heroBayX = bayX(W.docks.reservedBay);

// Hero truck route, as poses of the FRONT of the cab: {x, z, hx, hz, mode}
function heroRoute() {
  const r = W.heroRoute, g = W.gate, R1 = r.turnIntoGateRadius, R2 = r.reverseRadius;
  const pts = [];
  const x0 = g.centreX - R1;                     // where the left turn into the gate starts
  // 1. straight along the far (left-hand) lane towards the camera
  for (let x = r.startX; x <= x0; x += 2) pts.push({ x, z: r.laneZ, hx: 1, hz: 0, mode: 'drive' });
  // 2. left turn into the gate
  const c1 = { x: x0, z: r.laneZ - R1 };
  for (let a = 0; a <= 90; a += 3) {
    const t = rad(a);
    pts.push({ x: c1.x + R1 * Math.sin(t), z: c1.z + R1 * Math.cos(t), hx: Math.cos(t), hz: -Math.sin(t), mode: 'drive' });
  }
  // 3. straight through the gate
  const zTurn2 = r.insideLaneZ + R1;
  for (let z = r.laneZ - R1; z >= zTurn2; z -= 1) pts.push({ x: g.centreX, z, hx: 0, hz: -1, mode: 'drive' });
  // 4. left turn to run along the front of the docks
  const c2 = { x: g.centreX - R1, z: zTurn2 };
  for (let a = 0; a <= 90; a += 3) {
    const t = rad(a);
    pts.push({ x: c2.x + R1 * Math.cos(t), z: c2.z - R1 * Math.sin(t), hx: -Math.sin(t), hz: -Math.cos(t), mode: 'drive' });
  }
  // 5. pull forward past the reserved bay
  const rearStartX = heroBayX - R2;
  const frontStopX = rearStartX - T.totalLength;
  for (let x = c2.x; x >= frontStopX; x -= 2) pts.push({ x, z: r.insideLaneZ, hx: -1, hz: 0, mode: 'drive' });
  // 6. reverse: the trailer rear swings round into the dock
  const c3 = { x: heroBayX - R2, z: wallZ };
  for (let a = 0; a <= 90; a += 3) {
    const t = rad(a);
    const rear = { x: c3.x + R2 * Math.sin(t), z: c3.z + R2 * Math.cos(t) };
    const hx = -Math.cos(t), hz = Math.sin(t);
    pts.push({ x: rear.x + hx * T.totalLength, z: rear.z + hz * T.totalLength, hx, hz, mode: 'reverse', rear });
  }
  return pts;
}
// Trailer articulation: the trailer is pulled by the kingpin (fifth wheel) and swings
// behind the tractor (standard kinematic trailer model), so it cuts the corner like a real truck.
const KINGPIN_BEHIND_FRONT = 4.6;   // fifth wheel position behind the cab front
const TRAILER_AXLE_BEHIND_KP = 9.6; // kingpin to trailer rear axle group
function articulate(pts) {
  let th = Math.atan2(pts[0].hz, pts[0].hx), prevK = null;
  for (const p of pts) {
    const k = { x: p.x - p.hx * KINGPIN_BEHIND_FRONT, z: p.z - p.hz * KINGPIN_BEHIND_FRONT };
    if (p.mode === 'reverse') { th = Math.atan2(p.hz, p.hx); } // reverse leg is prescribed as a straight-in back-up
    else if (prevK) {
      const dx = k.x - prevK.x, dz = k.z - prevK.z, ds = Math.hypot(dx, dz);
      if (ds > 1e-6) th += (ds / TRAILER_AXLE_BEHIND_KP) * Math.sin(Math.atan2(dz, dx) - th);
    }
    p.tx = Math.cos(th); p.tz = Math.sin(th); p.k = k; prevK = k;
  }
  return pts;
}
const route = articulate(heroRoute());

// Truck body as two boxes (cab + container). Container follows the trailer heading if given.
function truckBoxes(p, tag) {
  const { hx, hz } = p;
  const tx = p.tx ?? hx, tz = p.tz ?? hz;
  const k = p.k ?? { x: p.x - hx * KINGPIN_BEHIND_FRONT, z: p.z - hz * KINGPIN_BEHIND_FRONT };
  const cabC = { x: p.x - hx * T.cabLength / 2, z: p.z - hz * T.cabLength / 2 };
  // container front sits 0.8 m behind the cab, i.e. 0.8 m ahead of the kingpin along the trailer
  const ahead = KINGPIN_BEHIND_FRONT - T.cabLength - 0.8;
  const conC = { x: k.x + tx * (ahead - T.containerLength / 2), z: k.z + tz * (ahead - T.containerLength / 2) };
  return [
    { c: cabC, hx, hz, L: T.cabLength, Wd: T.width, y0: 0.4, y1: T.cabHeight, fill: '#d8dde3', tag },
    { c: conC, hx: tx, hz: tz, L: T.containerLength, Wd: T.width, y0: T.containerBaseHeight, y1: T.containerBaseHeight + T.containerHeight, fill: '#1f5fa8', tag },
  ];
}
const parked = W.fleet.bays.map((n) => ({ id: `T${String(n).padStart(2, '0')}`, bay: n, front: { x: bayX(n), z: wallZ + T.totalLength, hx: 0, hz: 1 } }));

// ---------------------------------------------------------------- camera maths
const cam = W.camera;
const [CX, CY, CZ] = cam.position;
const b = rad(cam.lookAngleFromRoadDeg);
const F = { x: -Math.cos(b), z: -Math.sin(b) };     // forward (looking down the road, turned towards the warehouse)
const Rt = { x: -F.z, z: F.x };                      // camera right
const IW = 1600, IH = Math.round(IW / cam.aspect);
const focal = (IH / 2) / Math.tan(rad(cam.verticalFovDeg / 2));
const toCam = (p) => { const dx = p.x - CX, dy = p.y - CY, dz = p.z - CZ; return { x: dx * Rt.x + dz * Rt.z, y: dy, z: dx * F.x + dz * F.z }; };
const NEAR = 0.3;
const proj = (c) => [IW / 2 + (c.x / c.z) * focal, IH / 2 - (c.y / c.z) * focal];
function clipNear(poly) { // Sutherland-Hodgman against the near plane, in camera space
  const out = [];
  for (let i = 0; i < poly.length; i++) {
    const a = poly[i], bb = poly[(i + 1) % poly.length];
    const ain = a.z >= NEAR, bin = bb.z >= NEAR;
    if (ain) out.push(a);
    if (ain !== bin) { const t = (NEAR - a.z) / (bb.z - a.z); out.push({ x: a.x + t * (bb.x - a.x), y: a.y + t * (bb.y - a.y), z: NEAR }); }
  }
  return out;
}
const fmt = (n) => n.toFixed(1);
function polySvg(worldPts, style) {
  const c = clipNear(worldPts.map(toCam));
  if (c.length < 3) return '';
  return `<polygon points="${c.map((q) => proj(q).map(fmt).join(',')).join(' ')}" ${style}/>`;
}
const depth = (p) => toCam(p).z;

// faces of an oriented box (skip bottom), with back-face culling
function boxFaces(bx) {
  const { c, hx, hz, L, Wd, y0, y1 } = bx;
  const px = -hz, pz = hx; // side direction
  const corner = (sl, sw, y) => ({ x: c.x + hx * sl * L / 2 + px * sw * Wd / 2, y, z: c.z + hz * sl * L / 2 + pz * sw * Wd / 2 });
  const faces = [
    { pts: [corner(1, -1, y0), corner(1, 1, y0), corner(1, 1, y1), corner(1, -1, y1)], n: { x: hx, y: 0, z: hz }, shade: 0.92 },
    { pts: [corner(-1, -1, y0), corner(-1, 1, y0), corner(-1, 1, y1), corner(-1, -1, y1)], n: { x: -hx, y: 0, z: -hz }, shade: 0.75 },
    { pts: [corner(-1, 1, y0), corner(1, 1, y0), corner(1, 1, y1), corner(-1, 1, y1)], n: { x: px, y: 0, z: pz }, shade: 1 },
    { pts: [corner(-1, -1, y0), corner(1, -1, y0), corner(1, -1, y1), corner(-1, -1, y1)], n: { x: -px, y: 0, z: -pz }, shade: 0.8 },
    { pts: [corner(-1, -1, y1), corner(1, -1, y1), corner(1, 1, y1), corner(-1, 1, y1)], n: { x: 0, y: 1, z: 0 }, shade: 1.1 },
  ];
  return faces.filter((f) => {
    const m = f.pts.reduce((a, q) => ({ x: a.x + q.x / 4, y: a.y + q.y / 4, z: a.z + q.z / 4 }), { x: 0, y: 0, z: 0 });
    return (CX - m.x) * f.n.x + (CY - m.y) * f.n.y + (CZ - m.z) * f.n.z > 0;
  });
}
function shadeHex(hex, k) {
  const n = parseInt(hex.slice(1), 16);
  const ch = (v) => Math.max(0, Math.min(255, Math.round(v * k))).toString(16).padStart(2, '0');
  return `#${ch(n >> 16)}${ch((n >> 8) & 255)}${ch(n & 255)}`;
}
function boxSvg(bx, extra = '') {
  return boxFaces(bx)
    .map((f) => ({ f, d: Math.max(...f.pts.map(depth)) }))
    .sort((a, b2) => b2.d - a.d)
    .map(({ f }) => polySvg(f.pts, `fill="${shadeHex(bx.fill, f.shade)}" stroke="#0005" stroke-width="0.6" ${extra}`))
    .join('');
}

// ---------------------------------------------------------------- forest (deterministic)
function rng(seed) { return () => { seed |= 0; seed = (seed + 0x6d2b79f5) | 0; let t = Math.imul(seed ^ (seed >>> 15), 1 | seed); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; }; }
const rand = rng(7);
const cp = W.compound, gate = W.gate;
const trees = [];
for (let gx = -900; gx <= 200; gx += 7) {
  for (let gz = -420; gz <= 160; gz += 7) {
    const x = gx + rand() * 6, z = gz + rand() * 6, h = 13 + rand() * 13, keep = rand();
    if (keep < 0.12) continue;
    if (z > -7.5 && z < 9) continue;                                    // road corridor + verges
    const clr = cp.treeClearanceOutsideFence;
    if (x > cp.fenceLeftX - clr && x < cp.fenceRightX + clr && z < cp.fenceFrontZ + clr && z > cp.fenceBackZ - clr) continue; // compound
    const dGate = Math.hypot(x - gate.centreX, z - gate.z);
    if (dGate < 32 && keep < 0.8) continue;                              // sparse near the gate
    if (Math.abs(x - gate.centreX) < 12 && z > cp.fenceFrontZ - 2) continue; // driveway
    trees.push({ x, z, h, w: h * (0.32 + rand() * 0.12), tone: rand() });
  }
}
function treeSvg(t) {
  const base = toCam({ x: t.x, y: 0, z: t.z }), top = toCam({ x: t.x, y: t.h, z: t.z });
  if (base.z < 1) return '';
  const [bx, by] = proj(base), [, ty] = proj(top);
  const half = (t.w / 2) * focal / base.z;
  if (bx + half < 0 || bx - half > IW) return '';
  const fog = Math.min(0.7, base.z / 900);
  const g = shadeHex(t.tone < 0.5 ? '#2f4a26' : '#3a5a2c', 1 - fog * 0.2);
  const midY = by + (ty - by) * 0.18;
  return `<rect x="${fmt(bx - half * 0.08)}" y="${fmt(midY)}" width="${fmt(half * 0.16)}" height="${fmt(by - midY)}" fill="#3b2f22"/>` +
    `<polygon points="${fmt(bx)},${fmt(ty)} ${fmt(bx - half)},${fmt(midY)} ${fmt(bx + half)},${fmt(midY)}" fill="${g}" opacity="${(1 - fog * 0.55).toFixed(2)}"/>`;
}

// ---------------------------------------------------------------- CAMERA VIEW
function cameraView() {
  const s = [];
  s.push(`<svg xmlns="http://www.w3.org/2000/svg" width="${IW}" height="${IH}" viewBox="0 0 ${IW} ${IH}" font-family="Segoe UI, Arial">`);
  s.push(`<defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#6f8fb3"/><stop offset="0.75" stop-color="#f2c48d"/><stop offset="1" stop-color="#f7d9a8"/></linearGradient></defs>`);
  s.push(`<rect width="${IW}" height="${IH}" fill="url(#sky)"/>`);
  // sun disc
  const sa = rad(W.sun.azimuthFromRoadDeg), se = rad(W.sun.elevationDeg);
  const sunC = toCam({ x: CX - Math.cos(sa) * 3000 * Math.cos(se), y: CY + 3000 * Math.sin(se), z: CZ - Math.sin(sa) * 3000 * Math.cos(se) });
  if (sunC.z > 0) { const [sx, sy] = proj(sunC); s.push(`<circle cx="${fmt(sx)}" cy="${fmt(sy)}" r="26" fill="#fff4d6" opacity="0.95"/><circle cx="${fmt(sx)}" cy="${fmt(sy)}" r="70" fill="#ffe0a0" opacity="0.35"/>`); }
  // ground layers
  s.push(polySvg([{ x: -4000, y: 0, z: 3000 }, { x: 3000, y: 0, z: 3000 }, { x: 3000, y: 0, z: -4000 }, { x: -4000, y: 0, z: -4000 }].map((p) => p), 'fill="#56663a"'));
  s.push(polySvg([{ x: cp.fenceLeftX, y: 0, z: cp.fenceFrontZ }, { x: cp.fenceRightX, y: 0, z: cp.fenceFrontZ }, { x: cp.fenceRightX, y: 0, z: cp.fenceBackZ }, { x: cp.fenceLeftX, y: 0, z: cp.fenceBackZ }], 'fill="#8d8f8c"'));
  s.push(polySvg([{ x: gate.centreX - 6, y: 0, z: -5 }, { x: gate.centreX + 6, y: 0, z: -5 }, { x: gate.centreX + 4, y: 0, z: cp.fenceFrontZ }, { x: gate.centreX - 4, y: 0, z: cp.fenceFrontZ }], 'fill="#5d5f61"'));
  const rd = W.road, half = rd.carriagewayWidth / 2, sh = half + rd.pavedShoulder;
  s.push(polySvg([{ x: rd.fromX, y: 0, z: sh }, { x: rd.toX, y: 0, z: sh }, { x: rd.toX, y: 0, z: -sh }, { x: rd.fromX, y: 0, z: -sh }], 'fill="#4a4d52"'));
  s.push(polySvg([{ x: rd.fromX, y: 0, z: half }, { x: rd.toX, y: 0, z: half }, { x: rd.toX, y: 0, z: -half }, { x: rd.fromX, y: 0, z: -half }], 'fill="#2e3035"'));
  for (const ez of [half - 0.15, -half + 0.15]) s.push(polySvg([{ x: rd.fromX, y: 0.01, z: ez + 0.08 }, { x: rd.toX, y: 0.01, z: ez + 0.08 }, { x: rd.toX, y: 0.01, z: ez - 0.08 }, { x: rd.fromX, y: 0.01, z: ez - 0.08 }], 'fill="#e8e8e8"'));
  for (let x = rd.fromX; x < rd.toX; x += 12) { if (x < -700) continue; s.push(polySvg([{ x, y: 0.01, z: 0.07 }, { x: x + 4.5, y: 0.01, z: 0.07 }, { x: x + 4.5, y: 0.01, z: -0.07 }, { x, y: 0.01, z: -0.07 }], 'fill="#f1f1f1"')); }
  // parking bay lines
  for (let n = 1; n <= W.docks.count + 1; n++) {
    const lx = bayX(n) - W.docks.spacing / 2;
    s.push(polySvg([{ x: lx - 0.07, y: 0.01, z: wallZ }, { x: lx + 0.07, y: 0.01, z: wallZ }, { x: lx + 0.07, y: 0.01, z: wallZ + 18 }, { x: lx - 0.07, y: 0.01, z: wallZ + 18 }], 'fill="#e9d44a"'));
  }
  // trees behind the facade line, then the warehouse, then everything in front
  const behind = trees.filter((t) => t.z < wallZ).sort((a, c) => depth({ x: c.x, y: 0, z: c.z }) - depth({ x: a.x, y: 0, z: a.z }));
  behind.forEach((t) => s.push(treeSvg(t)));
  const wh = W.warehouse;
  const whBox = { c: { x: (wh.leftX + wh.rightX) / 2, z: wh.frontZ - wh.depth / 2 }, hx: 1, hz: 0, L: wh.rightX - wh.leftX, Wd: wh.depth, y0: 0, y1: wh.eaveHeight, fill: '#b9c0c7' };
  s.push(boxSvg(whBox));
  // shallow pitched roof (ridge along X)
  const rz = wh.frontZ - wh.depth / 2;
  s.push(polySvg([{ x: wh.leftX, y: wh.eaveHeight, z: wh.frontZ }, { x: wh.rightX, y: wh.eaveHeight, z: wh.frontZ }, { x: wh.rightX, y: wh.ridgeHeight, z: rz }, { x: wh.leftX, y: wh.ridgeHeight, z: rz }], 'fill="#8e969e" stroke="#0004"'));
  s.push(polySvg([{ x: wh.rightX, y: wh.eaveHeight, z: wh.frontZ }, { x: wh.rightX, y: wh.eaveHeight, z: wh.frontZ - wh.depth }, { x: wh.rightX, y: wh.ridgeHeight, z: rz }], 'fill="#a7aeb5"'));
  // dock doors + numbers
  for (let n = 1; n <= W.docks.count; n++) {
    const x = bayX(n), dw = W.docks.doorWidth / 2;
    const reserved = n === W.docks.reservedBay;
    s.push(polySvg([{ x: x - dw, y: 1.2, z: wallZ + 0.05 }, { x: x + dw, y: 1.2, z: wallZ + 0.05 }, { x: x + dw, y: 1.2 + W.docks.doorHeight, z: wallZ + 0.05 }, { x: x - dw, y: 1.2 + W.docks.doorHeight, z: wallZ + 0.05 }], `fill="${reserved ? '#e2a23b' : '#5e6670'}" stroke="#222" stroke-width="0.6"`));
    const lc = toCam({ x, y: 5.6, z: wallZ + 0.05 });
    if (lc.z > 0) { const [lx, ly] = proj(lc); s.push(`<text x="${fmt(lx)}" y="${fmt(ly)}" font-size="11" fill="#111" text-anchor="middle" font-weight="700">${n}</text>`); }
  }
  // foreground objects sorted far -> near
  const objs = [];
  trees.filter((t) => t.z >= wallZ).forEach((t) => objs.push({ d: depth({ x: t.x, y: 0, z: t.z }), svg: treeSvg(t) }));
  parked.forEach((p) => truckBoxes(p.front, p.id).forEach((bx) => objs.push({ d: depth({ x: bx.c.x, y: 0, z: bx.c.z }), svg: boxSvg(bx) })));
  // fence in 6 m pieces (with a gap for the gate)
  const fencePieces = [];
  const addRun = (a, c) => { const L = Math.hypot(c.x - a.x, c.z - a.z), n = Math.ceil(L / 6); for (let i = 0; i < n; i++) fencePieces.push([{ x: a.x + (c.x - a.x) * i / n, z: a.z + (c.z - a.z) * i / n }, { x: a.x + (c.x - a.x) * (i + 1) / n, z: a.z + (c.z - a.z) * (i + 1) / n }]); };
  const gL = gate.centreX - gate.clearWidth / 2, gR = gate.centreX + gate.clearWidth / 2;
  addRun({ x: cp.fenceLeftX, z: cp.fenceFrontZ }, { x: gL, z: cp.fenceFrontZ });
  addRun({ x: gR, z: cp.fenceFrontZ }, { x: cp.fenceRightX, z: cp.fenceFrontZ });
  addRun({ x: cp.fenceLeftX, z: cp.fenceFrontZ }, { x: cp.fenceLeftX, z: cp.fenceBackZ });
  addRun({ x: cp.fenceRightX, z: cp.fenceFrontZ }, { x: cp.fenceRightX, z: cp.fenceBackZ });
  fencePieces.forEach(([a, c]) => objs.push({ d: depth({ x: (a.x + c.x) / 2, y: 0, z: (a.z + c.z) / 2 }), svg: polySvg([{ x: a.x, y: 0, z: a.z }, { x: c.x, y: 0, z: c.z }, { x: c.x, y: cp.fenceHeight, z: c.z }, { x: a.x, y: cp.fenceHeight, z: a.z }], 'fill="#9aa4ad" fill-opacity="0.35" stroke="#59626b" stroke-width="0.8"') }));
  // gate posts, single boom barrier (closed), security cabin
  const post = (x) => ({ c: { x, z: gate.z }, hx: 1, hz: 0, L: 0.4, Wd: 0.4, y0: 0, y1: 1.3, fill: '#444a50' });
  objs.push({ d: depth({ x: gR, y: 0, z: gate.z }), svg: boxSvg(post(gR)) });
  objs.push({ d: depth({ x: gL, y: 0, z: gate.z }) - 0.1, svg: boxSvg({ c: { x: gate.centreX + 0.25, z: gate.z }, hx: 1, hz: 0, L: gate.barrierArmLength, Wd: 0.12, y0: gate.barrierArmHeight - 0.06, y1: gate.barrierArmHeight + 0.06, fill: '#d63a2f' }) });
  const sc = gate.securityCabin;
  objs.push({ d: depth({ x: sc.centreX, y: 0, z: sc.z }), svg: boxSvg({ c: { x: sc.centreX, z: sc.z }, hx: 1, hz: 0, L: sc.size[0], Wd: sc.size[2], y0: 0, y1: sc.size[1], fill: '#e6e1d6' }) });
  objs.sort((a, c) => c.d - a.d).forEach((o) => s.push(o.svg));

  // hero truck "ghosts" at key moments of the scroll timeline (outlined in orange)
  const keyIdx = [
    route.findIndex((p) => p.x >= -700),
    route.findIndex((p) => p.x >= -150),
    route.findIndex((p) => p.x >= W.gate.centreX - W.heroRoute.turnIntoGateRadius * 0.3 && p.mode === 'drive'),
    route.findIndex((p) => p.mode === 'drive' && p.hz < -0.99 && p.z < W.gate.z - 4),
    route.findIndex((p) => p.mode === 'reverse'),
    route.length - 1,
  ];
  const labels = ['A  far away (700 m)', 'B  approaching (150 m)', 'C  turning in - BRAND REVEAL', 'D  through the barrier', 'E  pulled past bay 7', 'F  reversed into bay 7 (final)'];
  keyIdx.forEach((i, k) => {
    const p = route[i];
    const last = k === keyIdx.length - 1;
    truckBoxes(p, 'hero').forEach((bx) => s.push(boxSvg({ ...bx, fill: bx.fill === '#1f5fa8' ? '#e07a1f' : '#f3e2c8' }, `fill-opacity="${last ? 0.95 : 0.55}"`)));
    const cc = truckBoxes(p, '')[1].c;
    const lc = toCam({ x: cc.x, y: 5.2, z: cc.z });
    if (lc.z > 0) { const [lx, ly] = proj(lc); s.push(`<text x="${fmt(lx)}" y="${fmt(ly)}" font-size="13" fill="#fff" stroke="#000" stroke-width="3" paint-order="stroke" font-weight="700">${labels[k]}</text>`); }
  });
  // route line on the ground
  const routeCam = route.filter((p) => p.x > -800).map((p) => toCam({ x: p.x, y: 0.05, z: p.z })).filter((q) => q.z > 1);
  s.push(`<polyline points="${routeCam.map((q) => proj(q).map(fmt).join(',')).join(' ')}" fill="none" stroke="#ff9d2e" stroke-width="2" stroke-dasharray="7 5" opacity="0.9"/>`);
  s.push(`<rect x="0" y="0" width="${IW}" height="34" fill="#000a"/><text x="14" y="23" font-size="16" fill="#fff">PHASE 0 MOCKUP - exact view from the FIXED camera (eye height ${CY} m, ${cam.verticalFovDeg}&#176; vertical FOV, 16:9). Grey boxes only - not the final look.</text>`);
  s.push(`<text x="14" y="${IH - 14}" font-size="14" fill="#fff" stroke="#000" stroke-width="3" paint-order="stroke">Orange = hero truck at 6 moments (A-F) of the scroll. Blue = 12 parked fleet trucks (fixed). Amber door = RESERVED bay 7.</text>`);
  s.push('</svg>');
  return s.join('\n');
}

// ---------------------------------------------------------------- SITE PLAN (top-down)
function sitePlan() {
  const X0 = -250, X1 = 60, Z0 = -190, Z1 = 30, S = 5, M = 60;
  const PW = (X1 - X0) * S + 2 * M, PH = (Z1 - Z0) * S + 2 * M + 120;
  const mx = (x) => M + (x - X0) * S, mz = (z) => M + (z - Z0) * S;
  const rect = (x0, z0, x1, z1, st) => `<rect x="${fmt(mx(Math.min(x0, x1)))}" y="${fmt(mz(Math.min(z0, z1)))}" width="${fmt(Math.abs(x1 - x0) * S)}" height="${fmt(Math.abs(z1 - z0) * S)}" ${st}/>`;
  const txt = (x, z, t, st = '') => `<text x="${fmt(mx(x))}" y="${fmt(mz(z))}" ${st}>${t}</text>`;
  const s = [];
  s.push(`<svg xmlns="http://www.w3.org/2000/svg" width="${PW}" height="${PH}" viewBox="0 0 ${PW} ${PH}" font-family="Segoe UI, Arial" font-size="13">`);
  s.push(`<rect width="${PW}" height="${PH}" fill="#f4f1ea"/>`);
  s.push(`<clipPath id="map"><rect x="${M}" y="${M}" width="${(X1 - X0) * S}" height="${(Z1 - Z0) * S}"/></clipPath><g clip-path="url(#map)">`);
  s.push(rect(X0, Z0, X1, Z1, 'fill="#cfdcc0"'));
  trees.filter((t) => t.x > X0 - 10 && t.x < X1 + 10 && t.z > Z0 - 10 && t.z < Z1 + 10).forEach((t) => s.push(`<circle cx="${fmt(mx(t.x))}" cy="${fmt(mz(t.z))}" r="${fmt(t.w * S * 0.35)}" fill="#4f7a3a" fill-opacity="0.55"/>`));
  s.push(rect(cp.fenceLeftX, cp.fenceFrontZ, cp.fenceRightX, cp.fenceBackZ, 'fill="#d9d9d6" stroke="#333" stroke-width="2" stroke-dasharray="6 3"'));
  const rd = W.road, half = rd.carriagewayWidth / 2, sh = half + rd.pavedShoulder;
  s.push(rect(X0, -sh, X1, sh, 'fill="#8a8d92"'));
  s.push(rect(X0, -half, X1, half, 'fill="#3d4046"'));
  s.push(`<line x1="${mx(X0)}" y1="${mz(0)}" x2="${mx(X1)}" y2="${mz(0)}" stroke="#fff" stroke-width="1.5" stroke-dasharray="20 25"/>`);
  s.push(rect(gate.centreX - 6, -sh, gate.centreX + 6, cp.fenceFrontZ, 'fill="#6b6e73"'));
  const wh = W.warehouse;
  s.push(rect(wh.leftX, wh.frontZ, wh.rightX, wh.frontZ - wh.depth, 'fill="#9fa8b1" stroke="#222" stroke-width="2"'));
  s.push(txt((wh.leftX + wh.rightX) / 2, wh.frontZ - wh.depth / 2 - 4, 'BAAZ LOGISTICS WAREHOUSE', 'font-size="22" font-weight="700" text-anchor="middle" fill="#1d2329"'));
  s.push(txt((wh.leftX + wh.rightX) / 2, wh.frontZ - wh.depth / 2 + 6, `${wh.rightX - wh.leftX} m long x ${wh.depth} m deep x ${wh.eaveHeight}-${wh.ridgeHeight} m high (long and low)`, 'font-size="15" text-anchor="middle" fill="#1d2329"'));
  // bays + docks
  for (let n = 1; n <= W.docks.count; n++) {
    const x = bayX(n), reserved = n === W.docks.reservedBay;
    s.push(rect(x - W.docks.doorWidth / 2, wallZ, x + W.docks.doorWidth / 2, wallZ - 1.2, `fill="${reserved ? '#e2a23b' : '#555'}"`));
    s.push(`<line x1="${mx(x - 2.25)}" y1="${mz(wallZ)}" x2="${mx(x - 2.25)}" y2="${mz(wallZ + 18)}" stroke="#c9b52a" stroke-width="1"/>`);
    s.push(txt(x, wallZ - 3, String(n), 'font-size="12" text-anchor="middle" font-weight="700"'));
    if (reserved) {
      s.push(rect(x - 1.25, wallZ, x + 1.25, wallZ + T.totalLength, 'fill="none" stroke="#e07a1f" stroke-width="2" stroke-dasharray="4 3"'));
      s.push(txt(x, wallZ + T.totalLength + 3.5, 'RESERVED', 'font-size="11" text-anchor="middle" fill="#b85d0d" font-weight="700"'));
    }
  }
  s.push(`<line x1="${mx(bayX(W.docks.count) - 2.25)}" y1="${mz(wallZ)}" x2="${mx(bayX(W.docks.count) - 2.25)}" y2="${mz(wallZ + 18)}" stroke="#c9b52a"/>`);
  // parked trucks
  const truckRect = (p, cabFill, conFill, op = 1) => {
    const quad = (bx) => { const { hx, hz } = bx, px = -hz, pz = hx; const pts = [[1, 1], [1, -1], [-1, -1], [-1, 1]].map(([a, c]) => [mx(bx.c.x + hx * a * bx.L / 2 + px * c * bx.Wd / 2), mz(bx.c.z + hz * a * bx.L / 2 + pz * c * bx.Wd / 2)]); return pts.map((q) => q.map(fmt).join(',')).join(' '); };
    const bxs = truckBoxes(p, '');
    return `<polygon points="${quad(bxs[1])}" fill="${conFill}" fill-opacity="${op}" stroke="#000" stroke-width="0.8"/><polygon points="${quad(bxs[0])}" fill="${cabFill}" fill-opacity="${op}" stroke="#000" stroke-width="0.8"/>`;
  };
  parked.forEach((p) => { s.push(truckRect(p.front, '#eef0f2', '#1f5fa8')); s.push(txt(p.front.x, p.front.z + 3, p.id, 'font-size="10" text-anchor="middle" fill="#1f3f66"')); });
  // hero route
  const fwd = route.filter((p) => p.mode === 'drive' && p.x > X0);
  const rev = route.filter((p) => p.mode === 'reverse');
  s.push(`<polyline points="${fwd.map((p) => `${fmt(mx(p.x))},${fmt(mz(p.z))}`).join(' ')}" fill="none" stroke="#e07a1f" stroke-width="3"/>`);
  s.push(`<polyline points="${rev.map((p) => `${fmt(mx(p.rear.x))},${fmt(mz(p.rear.z))}`).join(' ')}" fill="none" stroke="#c0392b" stroke-width="3" stroke-dasharray="8 5"/>`);
  s.push(truckRect(route[route.findIndex((p) => p.mode === 'reverse')], '#fff', '#e07a1f', 0.35));
  // two in-turn poses so the trailer swing is visible on the plan
  s.push(truckRect(route[route.findIndex((p) => p.x >= W.gate.centreX - 4 && p.mode === 'drive')], '#fff', '#e07a1f', 0.35));
  s.push(truckRect(route[route.findIndex((p) => p.mode === 'drive' && p.hz < -0.99 && p.z < W.gate.z - 4)], '#fff', '#e07a1f', 0.35));
  s.push(truckRect(route[route.length - 1], '#fff', '#e07a1f', 0.9));
  // gate, barrier, cabin
  const gL = gate.centreX - gate.clearWidth / 2, gR = gate.centreX + gate.clearWidth / 2;
  s.push(`<line x1="${mx(gR)}" y1="${mz(gate.z)}" x2="${mx(gR - gate.barrierArmLength)}" y2="${mz(gate.z)}" stroke="#d63a2f" stroke-width="5"/>`);
  s.push(`<circle cx="${mx(gR)}" cy="${mz(gate.z)}" r="5" fill="#333"/>`);
  const sc = gate.securityCabin;
  s.push(rect(sc.centreX - sc.size[0] / 2, sc.z - sc.size[2] / 2, sc.centreX + sc.size[0] / 2, sc.z + sc.size[2] / 2, 'fill="#e6e1d6" stroke="#333"'));
  s.push(txt(gate.centreX, gate.z + 9.5, 'GATE: 1 lane, 6 m clear, ONE boom barrier', 'font-size="12" text-anchor="middle" font-weight="700" fill="#7a1a12"'));
  s.push(txt(sc.centreX + 3, sc.z - 2, 'security cabin', 'font-size="11"'));
  // camera + field of view
  const half2 = rad(Math.atan(Math.tan(rad(cam.verticalFovDeg / 2)) * cam.aspect) * 180 / Math.PI);
  const ray = (a, L) => { const dirx = F.x * Math.cos(a) - F.z * Math.sin(a), dirz = F.x * Math.sin(a) + F.z * Math.cos(a); return `${fmt(mx(CX + dirx * L))},${fmt(mz(CZ + dirz * L))}`; };
  s.push(`<polygon points="${fmt(mx(CX))},${fmt(mz(CZ))} ${ray(-half2, 400)} ${ray(half2, 400)}" fill="#ffd34d" fill-opacity="0.18" stroke="#b38f00" stroke-width="1.5"/>`);
  s.push(`<circle cx="${mx(CX)}" cy="${mz(CZ)}" r="9" fill="#111"/><text x="${mx(CX) - 12}" y="${mz(CZ) + 24}" font-weight="700" text-anchor="end">FIXED CAMERA (never moves) - eye height ${CY} m</text>`);
  // lane arrows + labels
  s.push(txt(-235, -1.75 + 1, '&#10148; hero truck arrives from 900 m away (left-hand lane)', 'font-size="12" fill="#fff" font-weight="700"'));
  s.push(txt(-235, 1.75 + 1.2, 'single undivided 2-lane highway (7 m) + 1.5 m shoulders', 'font-size="12" fill="#fff"'));
  s.push(txt(-130, 22, 'DENSE FOREST (camera side)', 'font-size="15" font-weight="700" fill="#24481a"'));
  s.push(txt(-245, -120, 'DENSE FOREST', 'font-size="15" font-weight="700" fill="#24481a"'));
  s.push(txt(-100, -30, 'cleared concrete yard - no trees inside fence', 'font-size="13" fill="#333"'));
  s.push(txt(-140, -45, 'hero: forward (solid)  /  reverse into bay 7 (dashed)', 'font-size="13" fill="#b85d0d" font-weight="700"'));
  s.push('</g>');
  // scale bar + legend under the map
  const ly = M + (Z1 - Z0) * S + 30;
  s.push(`<rect x="${M}" y="${ly}" width="${50 * S}" height="8" fill="#222"/><text x="${M}" y="${ly + 26}">0</text><text x="${M + 50 * S - 30}" y="${ly + 26}">50 m</text>`);
  s.push(`<text x="${M + 300}" y="${ly + 8}" font-size="14">Blue = 12 parked fleet trucks T01-T13 (fixed coordinates)  |  Orange = hero truck  |  Amber door = reserved dock 7  |  Yellow wedge = what the camera sees</text>`);
  s.push(`<text x="${M + 300}" y="${ly + 30}" font-size="14">Coordinates in metres. X along the road, Z across it. Hero starts at X = ${W.heroRoute.startX} (off this map, to the left).</text>`);
  s.push(`<text x="${M}" y="${M - 22}" font-size="22" font-weight="700">BAAZ LOGISTICS - Phase 0 site plan (top view)</text>`);
  s.push('</svg>');
  return s.join('\n');
}

fs.writeFileSync(path.join(here, 'camera-view.svg'), cameraView());
fs.writeFileSync(path.join(here, 'site-plan.svg'), sitePlan());

// ---------------------------------------------------------------- checks printed to the console
const onScreen = (p) => { const c = toCam(p); if (c.z <= 0) return null; const [x, y] = proj(c); return { x, y, z: c.z, inFrame: x >= 0 && x <= IW && y >= 0 && y <= IH }; };
const pxHeight = (p, h, y0 = 0) => { const a = onScreen({ ...p, y: y0 }), c = onScreen({ ...p, y: y0 + h }); return a && c ? (a.y - c.y) * (1080 / IH) : 0; };
console.log('Frame check (1080p equivalent):');
const chk = (name, p) => { const o = onScreen(p); console.log(`  ${name.padEnd(34)} ${o ? (o.inFrame ? 'IN FRAME ' : 'OUTSIDE  ') + `x=${(o.x / IW * 100).toFixed(0)}% dist=${o.z.toFixed(0)} m` : 'behind camera'}`); };
chk('gate centre', { x: gate.centreX, y: 1, z: gate.z });
chk('bay 1 door', { x: bayX(1), y: 2, z: wallZ });
chk(`bay ${W.docks.count} door`, { x: bayX(W.docks.count), y: 2, z: wallZ });
chk('reserved bay 7 door', { x: heroBayX, y: 2, z: wallZ });
chk('road vanishing direction (x=-2000)', { x: -2000, y: 0, z: -1.75 });
chk('warehouse left end', { x: W.warehouse.leftX, y: 5, z: wallZ });
chk('warehouse right end', { x: W.warehouse.rightX, y: 5, z: wallZ });
chk('hero start (x=-900)', { x: -900, y: 2, z: -1.75 });
const outside = route.filter((p) => { const o = onScreen({ x: p.x, y: 2, z: p.z }); return !o || !o.inFrame; });
console.log(`  hero route points outside frame: ${outside.length} of ${route.length}`);
console.log('Truck height on a 1080p screen (4 m tall truck):');
for (const d of [900, 700, 300, 150, 60]) console.log(`  at x=-${d}: ${pxHeight({ x: -d, z: -1.75 }, 4).toFixed(1)} px`);
const reveal = route[route.findIndex((p) => p.x >= W.gate.centreX - W.heroRoute.turnIntoGateRadius * 0.3 && p.mode === 'drive')];
const conC = truckBoxes(reveal, '')[1].c;
console.log(`Brand reveal (pose C): container ${onScreen({ ...conC, y: 2 }).z.toFixed(0)} m from camera, 1.3 m tall "BAAZ" letters = ${pxHeight(conC, 1.3, 2.3).toFixed(0)} px on 1080p`);
console.log(`Parked trucks: ${pxHeight({ x: bayX(1), z: wallZ + 8 }, 4).toFixed(0)} px (bay 1) to ${pxHeight({ x: bayX(13), z: wallZ + 8 }, 4).toFixed(0)} px (bay 13) tall on 1080p`);
console.log(`Trees drawn: ${trees.length}`);
