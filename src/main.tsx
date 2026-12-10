import { createRoot } from 'react-dom/client';
import { App } from './App.tsx';
import './styles/site.css';

// Brand fonts must be ready before the container lettering is painted onto its texture.
const fonts = ['400 100px "Archivo Black"', '700 100px Archivo', '600 100px Archivo'];
Promise.race([
  Promise.all(fonts.map((f) => document.fonts.load(f))),
  new Promise((r) => setTimeout(r, 4000)),
]).finally(() => {
  createRoot(document.getElementById('root')!).render(<App />);
});
