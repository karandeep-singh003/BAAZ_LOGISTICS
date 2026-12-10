// Small shared state outside React (read every frame by the 3D scene without re-rendering React).

export type Quality = 'high' | 'low';

export const story = {
  /** scroll progress of the story section, 0..1 (already smoothed by GSAP scrub) */
  progress: 0,
};

function detectQuality(): Quality {
  const saved = localStorage.getItem('baaz-quality');
  if (saved === 'high' || saved === 'low') return saved;
  const coarse = matchMedia('(pointer: coarse)').matches;
  const small = Math.min(screen.width, screen.height) < 720;
  const cores = navigator.hardwareConcurrency ?? 4;
  return coarse || small || cores <= 4 ? 'low' : 'high';
}

export const settings = {
  quality: detectQuality(),
  reducedMotion: matchMedia('(prefers-reduced-motion: reduce)').matches,
};

export function setQuality(q: Quality) {
  localStorage.setItem('baaz-quality', q);
  location.reload();
}
