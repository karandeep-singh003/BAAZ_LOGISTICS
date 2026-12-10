import { Component, lazy, Suspense, useEffect, useRef, useState, type ReactNode } from 'react';
import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { useProgress } from '@react-three/drei';
import { CONTENT, BRAND } from './config/content.ts';
import { settings, setQuality, story } from './state.ts';
import { asset } from './config/world.ts';

gsap.registerPlugin(ScrollTrigger);
const Experience = lazy(() => import('./scene/Experience.tsx').then((m) => ({ default: m.Experience })));

function webglOK() {
  try {
    const c = document.createElement('canvas');
    return !!c.getContext('webgl2');
  } catch { return false; }
}

class SceneBoundary extends Component<{ children: ReactNode; onError: () => void }, { failed: boolean }> {
  state = { failed: false };
  static getDerivedStateFromError() { return { failed: true }; }
  componentDidCatch(e: unknown) { console.error('[BAAZ] 3D scene failed:', e); this.props.onError(); }
  render() { return this.state.failed ? null : this.props.children; }
}

export function App() {
  const [ready, setReady] = useState(false);
  const [failed, setFailed] = useState(!webglOK());
  const [progress, setProgress] = useState(0);
  const [motion, setMotion] = useState(!settings.reducedMotion);
  const track = useRef<HTMLElement>(null);

  // scroll -> story progress (GSAP ScrollTrigger, scrubbed so it eases smoothly both directions)
  useEffect(() => {
    if (!motion) { story.progress = 1; setProgress(1); return; }
    story.progress = 0;
    const tween = gsap.to(story, {
      progress: 1,
      ease: 'none',
      scrollTrigger: {
        trigger: track.current,
        start: 'top top',
        end: 'bottom bottom',
        scrub: 0.9,
        onUpdate: () => setProgress(Math.round(story.progress * 1000) / 1000),
      },
      onUpdate: () => setProgress(Math.round(story.progress * 1000) / 1000),
    });
    return () => { tween.scrollTrigger?.kill(); tween.kill(); };
  }, [motion]);

  // no scrolling until the world is ready (so nobody scrolls past the story on a blank screen)
  useEffect(() => {
    document.documentElement.classList.toggle('is-loading', !ready && !failed);
    if (ready) ScrollTrigger.refresh();
  }, [ready, failed]);

  const caption = CONTENT.story.find((c) => progress >= c.from && progress < c.to);

  return (
    <>
      {!failed && (
        <SceneBoundary onError={() => setFailed(true)}>
          <Suspense fallback={null}>
            <Experience onReady={() => setReady(true)} />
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
            <div className={`caption ${caption ? 'show' : ''}`} aria-live="polite">
              {caption && (
                <>
                  <p className="kicker">{caption.kicker}</p>
                  <h1>{caption.title}</h1>
                  {caption.body && <p className="body">{caption.body}</p>}
                </>
              )}
            </div>
            {motion && progress < 0.02 && ready && <div className="scroll-hint" aria-hidden>Scroll</div>}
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
              <button type="button" onClick={() => setQuality(settings.quality === 'high' ? 'low' : 'high')}>
                Graphics: {settings.quality === 'high' ? 'High' : 'Light'}
              </button>
            )}
            <button type="button" onClick={() => setMotion((m) => !m)}>{motion ? 'Reduce motion' : 'Play animation'}</button>
          </span>
        </footer>
      </main>

      {motion && (
        <div className="progress" aria-hidden>
          <div className="progress-bar" style={{ transform: `scaleX(${progress})` }} />
        </div>
      )}
    </>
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
