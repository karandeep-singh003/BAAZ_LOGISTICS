// Pop-up detail cards for the portals: any link or row with [data-detail] opens its page inside a large modal.
// The server returns just the card for ajax requests (and the full page otherwise, so links still work in a new tab).
// Forms inside the card ([data-detail-form]) submit in place; validation errors show next to the fields.
import { Modal, Tooltip } from 'bootstrap';

const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;

export default function detail(body) {
    const el = body.closest('.modal');
    const modal = Modal.getOrCreateInstance(el);

    const show = (html) => {
        body.innerHTML = html;
        body.scrollTop = 0;
        body.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((t) => new Tooltip(t));
        body.querySelectorAll('[data-reveal]').forEach((t) => t.classList.add('is-in'));
        const pay = body.querySelectorAll('[data-checkout]');
        if (pay.length) import('./checkout').then((m) => pay.forEach((b) => m.default(b)));
    };

    const load = async (url) => {
        body.innerHTML = '<div class="detail-loading"><div class="spinner-border text-primary"></div></div>';
        modal.show();
        try {
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' }, credentials: 'same-origin' });
            if (res.status === 401 || res.redirected) { location.href = url; return; }
            if (!res.ok) throw new Error(res.status === 403 ? 'This cannot be changed any more.' : 'Could not open this record.');
            show(await res.text());
        } catch (e) {
            body.innerHTML = `<div class="alert alert-warning m-3">${e.message}</div>`;
        }
    };

    document.addEventListener('click', (e) => {
        const a = e.target.closest('[data-detail]');
        if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) return;
        // inside a clickable row, real links and buttons (e.g. POD download) keep working normally
        const inner = e.target.closest('a, button');
        if (inner && inner !== a && !inner.hasAttribute('data-detail')) return;
        e.preventDefault();
        load(a.dataset.detail || a.getAttribute('href'));
    });

    body.addEventListener('submit', async (e) => {
        const form = e.target.closest('[data-detail-form]');
        if (!form) return;
        e.preventDefault();
        form.querySelectorAll('.is-invalid').forEach((i) => i.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback.js').forEach((i) => i.remove());
        const btn = form.querySelector('[type=submit]');
        btn && (btn.disabled = true);
        try {
            const res = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() }, credentials: 'same-origin' });
            if (res.status === 422) {
                const { errors = {} } = await res.json();
                for (const [name, msgs] of Object.entries(errors)) {
                    const input = form.querySelector(`[name="${name}"]`);
                    if (!input) continue;
                    input.classList.add('is-invalid');
                    input.insertAdjacentHTML('afterend', `<div class="invalid-feedback js">${msgs[0]}</div>`);
                }
                return;
            }
            if (!res.ok) throw new Error('Could not save. Please try again.');
            show(await res.text());
            window.baazToast?.('Saved', 'success');
        } catch (err) {
            window.baazToast?.(err.message, 'danger');
        } finally {
            btn && (btn.disabled = false);
        }
    });

    el.addEventListener('hidden.bs.modal', () => { body.innerHTML = ''; });
}
