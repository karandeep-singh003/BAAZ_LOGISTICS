// Interactive network map: click a hub/branch to see its details; filter by region; check a pincode.
import { lookup } from './pincode';

export default function network(root) {
    const nodes = [...root.querySelectorAll('.map-node')];
    const panel = root.querySelector('[data-map-panel]');
    const data = JSON.parse(root.querySelector('script[type="application/json"]').textContent);
    const byId = Object.fromEntries(data.map((b) => [String(b.id), b]));

    const select = (id) => {
        nodes.forEach((n) => n.classList.toggle('is-active', n.dataset.id === String(id)));
        const b = byId[id];
        if (!b || !panel) return;
        panel.innerHTML = `
          <span class="badge-amber text-uppercase">${b.type === 'hq' ? 'Head office' : b.type}</span>
          <h3 class="h4 mt-3 mb-1">${b.name}</h3>
          <p class="mb-3 opacity-75">${b.address}</p>
          <div class="d-flex gap-4 mb-3 small"><div><div class="font-display fs-4 text-amber">${b.pincodes}</div>pincodes served</div>${b.sqft ? `<div><div class="font-display fs-4 text-amber">${Number(b.sqft).toLocaleString('en-IN')}</div>sq ft</div>` : ''}</div>
          <p class="small mb-3"><i class="bi bi-telephone me-2"></i><a href="tel:${b.phone.replace(/\s/g, '')}" data-event="call_click">${b.phone}</a><br><i class="bi bi-clock me-2"></i>${b.hours}</p>
          <a class="btn btn-amber" href="${b.url}"><i class="bi bi-shop me-1"></i>Branch page <i class="bi bi-arrow-right ms-1"></i></a>`;
    };
    nodes.forEach((n) => {
        n.addEventListener('click', () => select(n.dataset.id));
        n.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); select(n.dataset.id); } });
    });
    const hq = data.find((b) => b.type === 'hq');
    if (hq) select(hq.id);

    root.querySelectorAll('[data-region]').forEach((btn) => btn.addEventListener('click', () => {
        root.querySelectorAll('[data-region]').forEach((b) => b.classList.toggle('active', b === btn));
        const r = btn.dataset.region;
        nodes.forEach((n) => { n.style.opacity = r === 'all' || n.dataset.region === r ? 1 : 0.15; });
    }));

    const form = root.querySelector('[data-coverage]');
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const out = form.querySelector('[data-coverage-out]');
        const r = await lookup(form.pin.value.trim());
        if (!r) { out.innerHTML = '<span class="text-danger">Please enter a valid 6-digit pincode.</span>'; return; }
        out.innerHTML = r.oda
            ? `<i class="bi bi-geo-alt text-amber me-1"></i><strong>${r.state}</strong>: delivered through our partner network (ODA charges apply).`
            : `<i class="bi bi-check-circle-fill text-success me-1"></i><strong>${r.city}, ${r.state}</strong>: direct BAAZ service from ${r.branch || 'our network'}. COD ${r.cod ? 'available' : 'not available'}.`;
        if (r.branch_slug) { const b = data.find((x) => x.slug === r.branch_slug); if (b) select(b.id); }
        window.baazTrack?.('coverage_check', { pincode_region: r.region });
    });
}
