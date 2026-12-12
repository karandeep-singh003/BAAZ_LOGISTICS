// Scroll-driven cinematic: plays the 360 Blender frames (WebP) on a canvas as the visitor scrolls.
// Loads progressively (every 16th frame first, then 8, 4, 2, 1) so it is usable within a second,
// and on phones crops around the truck using the per-frame focus from the manifest.
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

gsap.registerPlugin(ScrollTrigger);

export default async function hero(root) {
    const canvas = root.querySelector('canvas');
    const poster = root.querySelector('.hero-poster');
    const loader = root.querySelector('.hero-loader');
    const bar = root.querySelector('.hero-progress span');
    const captions = [...root.querySelectorAll('.hero-caption')];
    const ctx = canvas.getContext('2d', { alpha: false });
    const base = root.dataset.frames;

    let manifest;
    try { manifest = await (await fetch(`${base}/manifest.json`)).json(); } catch { return; }
    const count = manifest.count;
    const focus = manifest.focusX || [];
    const size = Math.max(innerWidth, innerHeight) * Math.min(devicePixelRatio || 1, 2) > 1300 ? 'lg' : 'sm';
    const frames = new Array(count);
    let current = 0;
    let loadedCount = 0;

    const src = (i) => `${base}/${size}/${String(i + 1).padStart(4, '0')}.${manifest.ext}`;

    function resize() {
        const dpr = Math.min(devicePixelRatio || 1, 2);
        canvas.width = Math.round(canvas.clientWidth * dpr);
        canvas.height = Math.round(canvas.clientHeight * dpr);
        draw(current);
    }

    function nearest(i) {
        if (frames[i]?.complete) return frames[i];
        for (let d = 1; d < count; d++) {
            if (frames[i - d]?.complete) return frames[i - d];
            if (frames[i + d]?.complete) return frames[i + d];
        }
        return null;
    }

    function draw(i) {
        const im = nearest(i);
        if (!im || !im.naturalWidth) return;
        const s = Math.max(canvas.width / im.naturalWidth, canvas.height / im.naturalHeight);
        const w = im.naturalWidth * s;
        const h = im.naturalHeight * s;
        const u = focus[i] ?? 0.5;
        const x = Math.min(0, Math.max(canvas.width - w, canvas.width / 2 - u * w));
        ctx.drawImage(im, x, (canvas.height - h) / 2, w, h);
        if (poster && poster.style.opacity !== '0') poster.style.opacity = '0';
    }

    function load(i) {
        return new Promise((res) => {
            if (frames[i]) return res();
            const im = new Image();
            im.decoding = 'async';
            im.onload = im.onerror = () => {
                loadedCount++;
                if (loader) loader.textContent = `Loading film ${Math.round((loadedCount / count) * 100)}%`;
                if (Math.abs(i - current) < 16) draw(current);
                res();
            };
            im.src = src(i);
            frames[i] = im;
        });
    }

    async function progressive() {
        for (const stride of [16, 8, 4, 2, 1]) {
            const batch = [];
            for (let i = 0; i < count; i += stride) if (!frames[i]) batch.push(i);
            for (let k = 0; k < batch.length; k += 6) await Promise.all(batch.slice(k, k + 6).map(load));
        }
        loader?.classList.add('is-done');
    }

    resize();
    addEventListener('resize', resize);
    await load(0);
    draw(0);
    progressive();

    const show = (p) => captions.forEach((c) => c.classList.toggle('is-on', p >= +c.dataset.from && p < +c.dataset.to));
    show(0);

    ScrollTrigger.create({
        trigger: root,
        start: 'top top',
        end: 'bottom bottom',
        scrub: 0.35,
        onUpdate: (self) => {
            const p = self.progress;
            const f = Math.min(count - 1, Math.round(p * (count - 1)));
            if (f !== current) { current = f; requestAnimationFrame(() => draw(current)); }
            if (bar) bar.style.width = `${(p * 100).toFixed(1)}%`;
            show(p);
        },
    });
}
