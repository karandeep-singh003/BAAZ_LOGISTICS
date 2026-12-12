// Live pincode check under any <input data-pincode>: shows city / serviceability as you type.
const cache = new Map();

export async function lookup(pin) {
    if (!/^[1-9]\d{5}$/.test(pin)) return null;
    if (!cache.has(pin)) cache.set(pin, fetch(`/tools/pincode/${pin}`, { headers: { Accept: 'application/json' } }).then((r) => (r.ok ? r.json() : null)).catch(() => null));
    return cache.get(pin);
}

export default function pincode(input) {
    const hint = input.parentElement.querySelector('.pin-hint') || Object.assign(document.createElement('div'), { className: 'pin-hint' });
    if (!hint.isConnected) input.insertAdjacentElement('afterend', hint);
    let t;
    input.addEventListener('input', () => {
        input.value = input.value.replace(/\D/g, '').slice(0, 6);
        clearTimeout(t);
        hint.className = 'pin-hint';
        hint.textContent = '';
        if (input.value.length < 6) return;
        t = setTimeout(async () => {
            const r = await lookup(input.value);
            if (!r) { hint.className = 'pin-hint bad'; hint.textContent = input.dataset.invalid || 'Not a valid Indian pincode'; return; }
            const place = r.locality ? `${r.city}, ${r.state}` : r.state;
            hint.className = `pin-hint ${r.oda ? 'warn' : 'ok'}`;
            hint.innerHTML = r.oda
                ? `<i class="bi bi-geo"></i> ${place}: served via partner network (ODA)`
                : `<i class="bi bi-check-circle-fill"></i> ${place}: direct BAAZ service${r.branch ? ` · ${r.branch}` : ''}`;
            input.dispatchEvent(new CustomEvent('pincode:resolved', { detail: r, bubbles: true }));
        }, 220);
    });
}
