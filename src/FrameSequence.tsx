// The cinematic: Blender-rendered frames played by scroll (Apple-style image sequence on a canvas).
// public/frames/manifest.json says how many frames there are and which sizes exist (tools/make_web_frames.py).
// Loading is progressive: every 16th frame first (the story is scrollable almost at once), then the gaps are
// filled in (8, 4, 2, 1). Until a frame has arrived, the nearest loaded frame is shown.
import { useEffect, useRef } from 'react';
import { story } from './state.ts';
import { asset } from './config/world.ts';

type Manifest = { count: number; sizes: Record<string, [number, number]>; ext: string; label?: string; focusX?: number[] };

export function FrameSequence({ onProgress, onReady, onError }: {
  onProgress: (p: number) => void; onReady: () => void; onError: () => void;
}) {
  const canvas = useRef<HTMLCanvasElement>(null);

  useEffect(() => {
    let alive = true;
    const imgs: (HTMLImageElement | null)[] = [];
    let N = 0, shown = -1, raf = 0;
    let focus: number[] = [];
    const cv = canvas.current!;
    const ctx = cv.getContext('2d', { alpha: false })!;

    const fit = () => {
      const dpr = Math.min(2, window.devicePixelRatio || 1);
      cv.width = Math.round(innerWidth * dpr); cv.height = Math.round(innerHeight * dpr);
      shown = -1; schedule();
    };
    // nearest frame that has arrived
    const nearest = (i: number) => {
      for (let d = 0; d < N; d++) {
        if (imgs[i - d]) return i - d;
        if (imgs[i + d]) return i + d;
      }
      return -1;
    };
    const draw = () => {
      raf = 0;
      if (!N) return;
      const want = Math.round(story.progress * (N - 1));
      const k = nearest(Math.min(N - 1, Math.max(0, want)));
      if (k < 0 || k === shown) return;
      const im = imgs[k]!;
      // object-fit: cover. Wide screens crop top/bottom; tall screens (phones) crop the sides, centred on the
      // truck (manifest focusX, measured per frame) so it never leaves the picture
      const s = Math.max(cv.width / im.naturalWidth, cv.height / im.naturalHeight);
      const w = im.naturalWidth * s, h = im.naturalHeight * s;
      const u = focus[k] ?? 0.5;
      const x = Math.min(0, Math.max(cv.width - w, cv.width / 2 - u * w));
      ctx.drawImage(im, x, (cv.height - h) / 2, w, h);
      shown = k;
    };
    const schedule = () => { if (!raf) raf = requestAnimationFrame(draw); };
    story.listeners.add(schedule);
    addEventListener('resize', fit);

    (async () => {
      try {
        const m: Manifest = await (await fetch(asset('frames/manifest.json'))).json();
        N = m.count; imgs.length = N; imgs.fill(null); focus = m.focusX ?? [];
        // big frames only where they are worth the download
        const wantBig = Math.max(innerWidth, innerHeight) * Math.min(2, devicePixelRatio || 1) > 1300;
        const size = (wantBig && m.sizes.lg) ? 'lg' : (m.sizes.sm ? 'sm' : Object.keys(m.sizes)[0]);
        const url = (i: number) => asset(`frames/${size}/${String(i + 1).padStart(4, '0')}.${m.ext}`);
        const load = (i: number) => new Promise<void>((res) => {
          if (imgs[i]) return res();
          const im = new Image(); im.decoding = 'async'; im.src = url(i);
          im.decode().then(() => { if (alive) { imgs[i] = im; schedule(); } }, () => {}).finally(res);
        });
        fit();
        // pass 1: every 16th frame (+ the last one) -> the loader waits for this
        const coarse = [...new Set([...Array(Math.ceil(N / 16)).keys()].map((k) => k * 16).concat(N - 1))];
        let done = 0;
        await Promise.all(coarse.map((i) => load(i).then(() => { done++; if (alive) onProgress(done / coarse.length); })));
        if (!alive) return;
        onReady();
        // later passes fill the gaps, a few requests at a time
        for (const step of [8, 4, 2, 1]) {
          const todo = [...Array(N).keys()].filter((i) => i % step === 0 && !imgs[i]);
          for (let j = 0; j < todo.length && alive; j += 6) await Promise.all(todo.slice(j, j + 6).map(load));
        }
      } catch (e) {
        console.error('[BAAZ] frames failed', e);
        if (alive) onError();
      }
    })();

    return () => { alive = false; story.listeners.delete(schedule); removeEventListener('resize', fit); cancelAnimationFrame(raf); };
  }, [onProgress, onReady, onError]);

  return <canvas ref={canvas} className="seq" aria-label="A BAAZ LOGISTICS truck drives in from the highway, turns through the gate and reverses into its bay" role="img" />;
}
