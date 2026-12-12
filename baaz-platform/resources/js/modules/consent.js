import { loadAnalytics } from './analytics';

// DPDP-friendly cookie choice: necessary always, analytics + marketing opt-in. Stored for 180 days.
const KEY = 'baaz_consent';

function read() {
    const m = document.cookie.match(new RegExp(`(?:^|; )${KEY}=([^;]*)`));
    try { return m ? JSON.parse(decodeURIComponent(m[1])) : null; } catch { return null; }
}

function save(choice) {
    const value = encodeURIComponent(JSON.stringify({ ...choice, v: 1, at: new Date().toISOString().slice(0, 10) }));
    document.cookie = `${KEY}=${value}; Max-Age=${180 * 86400}; Path=/; SameSite=Lax${location.protocol === 'https:' ? '; Secure' : ''}`;
}

export function initConsent() {
    const bar = document.querySelector('[data-cookie-bar]');
    const existing = read();
    if (existing) loadAnalytics(existing);
    if (!bar) return;

    const open = () => {
        const c = read() || { analytics: false, marketing: false };
        bar.querySelector('[name=analytics]').checked = !!c.analytics;
        bar.querySelector('[name=marketing]').checked = !!c.marketing;
        bar.classList.add('is-open');
    };
    const close = (choice) => { save(choice); loadAnalytics(choice); bar.classList.remove('is-open'); };

    if (!existing) setTimeout(open, 900);
    bar.querySelector('[data-accept-all]').addEventListener('click', () => close({ analytics: true, marketing: true }));
    bar.querySelector('[data-reject]').addEventListener('click', () => close({ analytics: false, marketing: false }));
    bar.querySelector('[data-save]').addEventListener('click', () => close({
        analytics: bar.querySelector('[name=analytics]').checked,
        marketing: bar.querySelector('[name=marketing]').checked,
    }));
    document.querySelectorAll('[data-cookie-settings]').forEach((b) => b.addEventListener('click', (e) => { e.preventDefault(); open(); }));
}
