// Texture helpers: PBR sets from /public/assets/textures and small procedural canvas textures.
import * as THREE from 'three';
import { useTexture } from '@react-three/drei';
import { asset } from '../config/world.ts';

export type PbrSet = { map?: THREE.Texture; normalMap?: THREE.Texture; roughnessMap?: THREE.Texture };

/** Load a Poly Haven set (diff / nor / rough) and tile it `repeat` times. */
export function usePbr(id: string, maps: ('diff' | 'nor' | 'rough')[], repeat: [number, number], anisotropy = 8): PbrSet {
  const urls = maps.map((m) => asset(`assets/textures/${id}/${m}.${m === 'rough' ? 'jpg' : 'webp'}`));
  const tex = useTexture(urls) as THREE.Texture[];
  const out: PbrSet = {};
  tex.forEach((t, i) => {
    const t2 = t.clone();
    t2.wrapS = t2.wrapT = THREE.RepeatWrapping;
    t2.repeat.set(repeat[0], repeat[1]);
    t2.anisotropy = anisotropy;
    t2.colorSpace = maps[i] === 'diff' ? THREE.SRGBColorSpace : THREE.NoColorSpace;
    t2.needsUpdate = true;
    if (maps[i] === 'diff') out.map = t2;
    if (maps[i] === 'nor') out.normalMap = t2;
    if (maps[i] === 'rough') out.roughnessMap = t2;
  });
  return out;
}

/** Deterministic pseudo random (same layout on every visit). */
export function rng(seed: number) {
  return () => {
    seed |= 0; seed = (seed + 0x6d2b79f5) | 0;
    let t = Math.imul(seed ^ (seed >>> 15), 1 | seed);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}

/** Canvas helper -> texture */
export function canvasTexture(w: number, h: number, draw: (g: CanvasRenderingContext2D) => void, srgb = true) {
  const c = document.createElement('canvas');
  c.width = w; c.height = h;
  draw(c.getContext('2d')!);
  const t = new THREE.CanvasTexture(c);
  t.colorSpace = srgb ? THREE.SRGBColorSpace : THREE.NoColorSpace;
  t.anisotropy = 8;
  return t;
}

/** Wet-road mask: white = dry-ish, black = standing water (smooth mirror patches stretched along the road). */
export function wetMask() {
  const r = rng(11);
  return canvasTexture(1024, 256, (g) => {
    g.fillStyle = '#9a9a9a'; g.fillRect(0, 0, 1024, 256);
    for (let i = 0; i < 260; i++) {
      const x = r() * 1024, y = r() * 256, rx = 20 + r() * 90, ry = 4 + r() * 16, v = Math.floor(r() * 60);
      const grd = g.createRadialGradient(x, y, 0, x, y, rx);
      grd.addColorStop(0, `rgba(${v},${v},${v},0.9)`); grd.addColorStop(1, `rgba(${v},${v},${v},0)`);
      g.save(); g.translate(x, y); g.scale(1, ry / rx); g.translate(-x, -y);
      g.fillStyle = grd; g.beginPath(); g.arc(x, y, rx, 0, Math.PI * 2); g.fill(); g.restore();
    }
    // tyre tracks (slightly drier, lighter) along each lane
    for (const y of [40, 88, 168, 216]) { g.fillStyle = 'rgba(210,210,210,0.18)'; g.fillRect(0, y - 9, 1024, 18); }
  }, false);
}

/** Chain-link fence alpha pattern. */
export function chainLink() {
  const t = canvasTexture(64, 64, (g) => {
    g.clearRect(0, 0, 64, 64);
    g.strokeStyle = 'rgba(255,255,255,1)'; g.lineWidth = 3;
    g.beginPath(); g.moveTo(0, 0); g.lineTo(64, 64); g.moveTo(64, 0); g.lineTo(0, 64); g.stroke();
  }, false);
  t.wrapS = t.wrapT = THREE.RepeatWrapping;
  return t;
}
