// Small shared state outside React (read every frame by the 3D scene without re-rendering React).

export type Quality = 'ultra' | 'high' | 'low';

export const story = {
  /** scroll progress of the story section, 0..1 (already smoothed by GSAP scrub) */
  progress: 0,
  /** true once every 3D asset is loaded and the first frame is drawn */
  ready: false,
  listeners: new Set<(p: number) => void>(),
  set(p: number) { this.progress = p; this.listeners.forEach((f) => f(p)); },
};

function gpuName() {
  try {
    const gl = document.createElement('canvas').getContext('webgl2');
    const ext = gl?.getExtension('WEBGL_debug_renderer_info');
    return String(ext ? gl!.getParameter(ext.UNMASKED_RENDERER_WEBGL) : gl?.getParameter(gl.RENDERER) ?? '');
  } catch { return ''; }
}
export const GPU = gpuName();

function detectQuality(): Quality {
  const q = new URLSearchParams(location.search).get('quality');
  if (q === 'ultra' || q === 'high' || q === 'low') return q;
  const saved = localStorage.getItem('baaz-quality');
  if (saved === 'ultra' || saved === 'high' || saved === 'low') return saved;
  const coarse = matchMedia('(pointer: coarse)').matches;
  const smallScreen = Math.min(innerWidth, innerHeight) < 600;
  if (coarse || smallScreen || /mali|adreno|powervr|apple gpu|swiftshader|llvmpipe/i.test(GPU)) return 'low';
  // dedicated GPUs get everything; integrated laptop GPUs get the balanced profile
  if (/nvidia|geforce|rtx|gtx|radeon rx|radeon pro|arc ad|apple md (pro|max|ultra)/i.test(GPU)) return 'ultra';
  return 'high';
}

export const settings = {
  quality: detectQuality(),
  /** true for 'high' and 'ultra' */
  get rich() { return this.quality !== 'low'; },
  get ultra() { return this.quality === 'ultra'; },
  reducedMotion: matchMedia('(prefers-reduced-motion: reduce)').matches,
};

export function setQuality(q: Quality) {
  localStorage.setItem('baaz-quality', q);
  location.reload();
}

/** ?debug=xyz switches for testing (e.g. debug=road). */
export const debug = new URLSearchParams(location.search).get('debug') ?? '';
export const off = (feature: string) => debug.split(',').includes('no' + feature);
(window as unknown as { __baaz: unknown }).__baaz = { story };

/** Objects left out of the wet-road reflection pass (performance). */
export const noReflect = new Set<import('three').Object3D>();
