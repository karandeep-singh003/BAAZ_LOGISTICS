import { Component, lazy, memo, Suspense, useCallback, useEffect, useRef, useState, type ReactNode } from 'react';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { useProgress } from '@react-three/drei';
import { CONTENT, BRAND } from './config/content.ts';
import { settings, setQuality, story, debug } from './state.ts';
import { asset } from './config/world.ts';

gsap.registerPlugin(ScrollTrigger);
const LazyExperience = lazy(() => import('./scene/Experience.tsx').then((m) => ({ default: m.Experience })));
// memo: scroll updates must never re-render the 3D tree (the scene reads story.progress every frame itself)
const Experience = memo(LazyExperience);

function webglOK() {
  try { return !!document.createElement('canvas').getContext('webgl2'); } catch { return false; }
}

class SceneBoundary extends Component<{ children: ReactNode; onError: () => void }, { failed: boolean }> {
  state = { failed: false };
  static getDerivedStateFromError() { return { failed: true }; }
  componentDidCatch(e: unknown) { console.error('[BAAZ] 3D scene failed:', e); this.props.onError(); }
  render() { return this.state.failed ? null : this.props.children; }
}

/** Subscribes to scroll progress without re-rendering the rest of the app. */
function useStoryProgress() {
  const [p, setP] = useState(story.progress);
  useEffect(() => {
    const f = (v: number) => setP(Math.round(v * 1000) / 1000);
    story.listeners.add(f);
    return () => { story.listeners.delete(f); };
  }, []);
  return p;
}

export function App() {
  const [ready, setReady] = useState(false);
  const [failed, setFailed] = useState(!webglOK());
  const [motion, setMotion] = useState(!settings.reducedMotion);
  const track = useRef<HTMLElement>(null);
  const onReady = useCallback(() => { story.ready = true; setReady(true); }, []);
  const onError = useCallback(() => setFailed(true), []);

  // scroll -> story progress (GSAP ScrollTrigger, scrubbed so it eases smoothly in both directions)
  useEffect(() => {
    if (!motion) { story.set(1); return; }
    const proxy = { p: 0 };
    story.set(0);
    const tween = gsap.to(proxy, {
      p: 1,
      ease: 'none',
      scrollTrigger: { trigger: track.current, start: 'top top', end: 'bottom bottom', scrub: 0.9 },
      onUpdate: () => story.set(proxy.p),
    });
    return () => { tween.scrollTrigger?.kill(); tween.kill(); };
  }, [motion]);

  // block scrolling until the world is ready (nobody scrolls past the story on a blank screen)
  useEffect(() => {
    document.documentElement.classList.toggle('is-loading', !ready && !failed);
    if (ready) ScrollTrigger.refresh();
  }, [ready, failed]);

  return (
    <div className={debug.includes('clean') ? 'clean' : undefined}>
      {!failed && (
        <SceneBoundary onError={onError}>
          <Suspense fallback={null}>
            <Experience onReady={onReady} />
          </Suspense>
        </SceneBoundary>
      )}
      {failed && <div className="poster" style={{ backgroundImage: `url(${asset('poster.jpg')})` }} role="img" aria-label="BAAZ LOGISTICS warehouse with its truck fleet at sunset" />}
      {!ready && !failed && <Loader />}

      <header className="nav">
        <a className="logo" href="#top" aria-label={`${BRAND.name} ${BRAND.sub} home`}>
          <span className="logo-main">{BRAND.name}</span><span className="logo-sub">{BRAND.sub}</span>
        </a>
        <nav aria-label="Main">
          {CONTENT.nav.map((n) => <a key={n.href} href={n.href}>{n.label}</a>)}
        </nav>
      </header>

      <main>
        <section id="top" ref={track} className={motion ? 'story-track' : 'story-track static'} aria-label="BAAZ LOGISTICS story">
          <div className="sticky-ui">
            <StoryOverlay showHint={motion && ready} />
          </div>
        </section>

        <section id="about" className="panel">
          <div className="panel-inner">
            <h2>{CONTENT.about.heading}</h2>
            {CONTENT.about.paragraphs.map((p, i) => <p key={i}>{p}</p>)}
          </div>
        </section>
        <section id="contact" className="panel contact">
          <div className="panel-inner">
            <h2>{CONTENT.contact.heading}</h2>
            <dl>
              {CONTENT.contact.lines.map((l) => (<div key={l.label}><dt>{l.label}</dt><dd>{l.value}</dd></div>))}
            </dl>
          </div>
        </section>
        <footer className="footer">
          <span>{CONTENT.footer}</span>
          <span className="footer-tools">
            {!failed && (
              <button type="button" onClick={() => setQuality(settings.quality === 'ultra' ? 'high' : settings.quality === 'high' ? 'low' : 'ultra')}>
                Graphics: {settings.quality === 'ultra' ? 'Ultra' : settings.quality === 'high' ? 'High' : 'Light'}
              </button>
            )}
            <button type="button" onClick={() => setMotion((m) => !m)}>{motion ? 'Reduce motion' : 'Play animation'}</button>
          </span>
        </footer>
      </main>
      {motion && <ProgressBar />}
    </div>
  );
}

function StoryOverlay({ showHint }: { showHint: boolean }) {
  const progress = useStoryProgress();
  const caption = CONTENT.story.find((c) => progress >= c.from && progress < c.to);
  return (
    <>
      <div className={`caption ${caption ? 'show' : ''}`} aria-live="polite">
        {caption && (
          <>
            <p className="kicker">{caption.kicker}</p>
            <h1>{caption.title}</h1>
            {caption.body && <p className="body">{caption.body}</p>}
          </>
        )}
      </div>
      {showHint && progress < 0.02 && <div className="scroll-hint" aria-hidden>Scroll</div>}
    </>
  );
}

function ProgressBar() {
  const progress = useStoryProgress();
  return (
    <div className="progress" aria-hidden>
      <div className="progress-bar" style={{ transform: `scaleX(${progress})` }} />
    </div>
  );
}

function Loader() {
  const { progress } = useProgress();
  return (
    <div className="loader" role="status" aria-live="polite">
      <div className="loader-logo"><span>{BRAND.name}</span><small>{BRAND.sub}</small></div>
      <div className="loader-bar"><div style={{ transform: `scaleX(${progress / 100})` }} /></div>
      <p>Loading the world… {Math.round(progress)}%</p>
    </div>
  );
}
