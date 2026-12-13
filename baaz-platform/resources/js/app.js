// BAAZ Logistics: site + portal JavaScript.
// Each feature is a small module that only runs when its markup is on the page.
import '@fontsource/archivo/400.css';
import '@fontsource/archivo/600.css';
import '@fontsource/archivo/700.css';
import '@fontsource/archivo/800.css';
import '@fontsource/archivo-black/400.css';
import '@fontsource/noto-sans-devanagari/400.css';
import '@fontsource/noto-sans-devanagari/700.css';
import '@fontsource/noto-sans-gurmukhi/400.css';
import '@fontsource/noto-sans-gurmukhi/700.css';
import '@fontsource/noto-sans-gujarati/400.css';
import '@fontsource/noto-sans-gujarati/700.css';
import 'bootstrap-icons/font/bootstrap-icons.css';
import * as bootstrap from 'bootstrap';

import { initConsent } from './modules/consent';
import { track } from './modules/analytics';
import { initNav, initReveal, initCounters, initToasts, initWhatsapp } from './modules/ui';

window.bootstrap = bootstrap;
window.baazTrack = track;

const lazy = {
    '[data-hero]': () => import('./modules/hero'),
    '[data-quote]': () => import('./modules/quote'),
    '[data-pincode]': () => import('./modules/pincode'),
    '[data-network-map]': () => import('./modules/network'),
    '[data-stepper]': () => import('./modules/stepper'),
    '[data-checkout]': () => import('./modules/checkout'),
    '[data-track-form]': () => import('./modules/trackform'),
    '[data-detail-body]': () => import('./modules/detail'),
};

document.addEventListener('DOMContentLoaded', () => {
    initNav();
    initReveal();
    initCounters();
    initToasts();
    initWhatsapp();
    initConsent();

    for (const [selector, load] of Object.entries(lazy)) {
        const nodes = document.querySelectorAll(selector);
        if (nodes.length) load().then((m) => nodes.forEach((el) => m.default(el)));
    }

    // conversion events declared in markup: <a data-event="call_click">
    document.addEventListener('click', (e) => {
        const el = e.target.closest('[data-event]');
        if (el) track(el.dataset.event, { label: el.dataset.label || el.textContent.trim().slice(0, 60) });
    });
    const conversion = document.querySelector('[data-conversion]');
    if (conversion) track(conversion.dataset.conversion, JSON.parse(conversion.dataset.params || '{}'));

    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bootstrap.Tooltip(el));
});
