import { Toast } from 'bootstrap';

export function initNav() {
    const nav = document.querySelector('.site-header');
    if (!nav) return;
    const onScroll = () => nav.classList.toggle('is-scrolled', window.scrollY > (nav.classList.contains('is-overlay') ? window.innerHeight * 0.6 : 40));
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });

    // branch locator search
    document.querySelectorAll('[data-branch-search]').forEach((input) => input.addEventListener('input', () => {
        const q = input.value.trim().toLowerCase();
        document.querySelectorAll('[data-branch]').forEach((e) => e.classList.toggle('d-none', !e.dataset.branch.includes(q)));
        document.querySelectorAll('[data-state]').forEach((s) => { if (!s.matches('[data-branch]')) s.classList.toggle('d-none', !s.querySelector('[data-branch]:not(.d-none)')); else if (q && !s.classList.contains('d-none')) s.querySelector('details')?.setAttribute('open', ''); });
    }));

    // auto-submit selects (portal filters)
    document.querySelectorAll('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form?.submit()));

    // copy-to-clipboard buttons
    document.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', () => {
        navigator.clipboard?.writeText(b.dataset.copy).then(() => toast('Copied'));
    }));

    // portal sidebar on small screens
    document.querySelectorAll('[data-filter-group]').forEach((group) => group.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-filter]');
        if (!btn) return;
        group.querySelectorAll('[data-filter]').forEach((b) => b.classList.toggle('active', b === btn));
        const f = btn.dataset.filter;
        document.querySelectorAll(`[data-filter-target="${group.dataset.filterGroup}"] [data-cat]`).forEach((el) => el.classList.toggle('d-none', f !== 'all' && el.dataset.cat !== f));
    }));
    document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));
    document.querySelectorAll('[data-side-toggle]').forEach((b) => b.addEventListener('click', () => document.querySelector('.portal-side')?.classList.toggle('is-open')));
}

export function initReveal() {
    const items = document.querySelectorAll('[data-reveal]');
    if (!items.length) return;
    if (!('IntersectionObserver' in window)) { items.forEach((i) => i.classList.add('is-in')); return; }
    const io = new IntersectionObserver((entries) => entries.forEach((e) => {
        if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
    }), { rootMargin: '0px 0px -8% 0px' });
    items.forEach((i, n) => { i.style.transitionDelay = `${(Number(i.dataset.reveal) || 0) * 80}ms`; io.observe(i); });
}

/** <span data-count="96.4" data-suffix="%">: counts up when it scrolls into view. */
export function initCounters() {
    const els = document.querySelectorAll('[data-count]');
    if (!els.length) return;
    const fmt = (n, dec) => n.toLocaleString('en-IN', { minimumFractionDigits: dec, maximumFractionDigits: dec });
    const io = new IntersectionObserver((entries) => entries.forEach((e) => {
        if (!e.isIntersecting) return;
        io.unobserve(e.target);
        const el = e.target;
        const target = parseFloat(el.dataset.count);
        const dec = (el.dataset.count.split('.')[1] || '').length;
        const t0 = performance.now();
        const step = (t) => {
            const k = Math.min(1, (t - t0) / 1400);
            const eased = 1 - Math.pow(1 - k, 3);
            el.textContent = (el.dataset.prefix || '') + fmt(target * eased, dec) + (el.dataset.suffix || '');
            if (k < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    }), { threshold: 0.4 });
    els.forEach((el) => io.observe(el));
}

export function toast(message, tone = 'dark') {
    let wrap = document.querySelector('.toast-container');
    if (!wrap) {
        wrap = document.createElement('div');
        wrap.className = 'toast-container position-fixed bottom-0 start-50 translate-middle-x p-3';
        document.body.appendChild(wrap);
    }
    const el = document.createElement('div');
    el.className = `toast align-items-center text-bg-${tone} border-0`;
    el.setAttribute('role', 'status');
    el.innerHTML = `<div class="d-flex"><div class="toast-body"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>`;
    el.querySelector('.toast-body').textContent = message;
    wrap.appendChild(el);
    new Toast(el, { delay: 4200 }).show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
}
window.baazToast = toast;

export function initToasts() {
    document.querySelectorAll('[data-flash]').forEach((el) => toast(el.dataset.flash, el.dataset.tone || 'dark'));
}

/** WhatsApp is a placeholder until the Business API number is connected: show, don't redirect. */
export function initWhatsapp() {
    document.querySelectorAll('[data-whatsapp]').forEach((el) => el.addEventListener('click', (e) => {
        e.preventDefault();
        toast(el.dataset.whatsapp || 'WhatsApp chat will be live soon. Please call us meanwhile.', 'success');
    }));
}
