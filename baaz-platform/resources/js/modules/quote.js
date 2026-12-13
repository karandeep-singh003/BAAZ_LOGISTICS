// Instant rate calculator: posts the form to /tools/quote and renders the itemised price.
import { track } from './analytics';

const inr = (n) => '₹' + Math.round(n).toLocaleString('en-IN');

export default function quote(root) {
    const form = root.querySelector('form[data-quote-form]');
    const out = root.querySelector('[data-quote-result]');
    const empty = root.querySelector('[data-quote-empty]');
    const ftlOnly = root.querySelectorAll('[data-ftl-only]');
    const parcelOnly = root.querySelectorAll('[data-parcel-only]');
    const requestForm = root.querySelector('[data-quote-request]');

    const sync = () => {
        const ftl = form.service.value === 'ftl';
        ftlOnly.forEach((el) => el.classList.toggle('d-none', !ftl));
        parcelOnly.forEach((el) => el.classList.toggle('d-none', ftl));
    };
    form.querySelectorAll('[name=service]').forEach((r) => r.addEventListener('change', sync));
    sync();

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = form.querySelector('[type=submit]');
        btn.disabled = true;
        btn.dataset.label ??= btn.innerHTML;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Calculating…';
        try {
            const res = await fetch('/tools/quote', {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                body: new FormData(form),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || Object.values(data.errors || {})[0]?.[0] || 'Could not calculate');
            render(data);
            track('quote_calculated', { service: data.service, zone: data.zone, value: data.total, currency: 'INR' });
        } catch (err) {
            out.classList.remove('d-none');
            empty?.classList.add('d-none');
            out.innerHTML = `<div class="alert alert-warning mb-0">${err.message}</div>`;
        } finally {
            btn.disabled = false;
            btn.innerHTML = btn.dataset.label;
        }
    });

    function render(q) {
        empty?.classList.add('d-none');
        out.classList.remove('d-none');
        const route = `${q.origin.locality ? q.origin.city : q.origin.state} → ${q.destination.locality ? q.destination.city : q.destination.state}`;
        const weight = q.chargeable_weight ? `<span class="badge-soft">Chargeable ${q.chargeable_weight} kg</span>` : `<span class="badge-soft">${q.vehicle.name} · ${q.vehicle.capacity_tonnes} t</span>`;
        out.innerHTML = `
          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div><div class="kicker mb-2">Estimated price</div><div class="quote-total">${inr(q.total)}</div>
            <div class="text-steel small mt-2">incl. GST · valid till ${new Date(q.valid_until).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' })}</div></div>
            <div class="text-end"><div class="fw-bold">${route}</div><div class="text-steel small">${q.distance_km.toLocaleString('en-IN')} km · Zone ${q.zone} (${q.zone_label})</div>
            <div class="mt-2">${weight}</div></div>
          </div>
          <div class="row g-3 my-3">
            <div class="col-6"><div class="metric-pill w-100"><strong>${q.transit_days}</strong><span>days transit</span></div></div>
            <div class="col-6"><div class="metric-pill w-100"><strong>${q.destination.oda || q.origin.oda ? 'ODA' : 'Direct'}</strong><span>${q.destination.oda || q.origin.oda ? 'partner delivery area' : 'BAAZ network'}</span></div></div>
          </div>
          ${q.weight_note ? `<div class="weight-note ${q.weight_basis === 'volumetric' ? 'is-vol' : ''}"><i class="bi bi-${q.weight_basis === 'volumetric' ? 'box' : 'info-circle'}"></i><div><strong>${q.weight_basis === 'volumetric' ? 'Why ' + q.chargeable_weight.toLocaleString('en-IN') + ' kg?' : 'Weight'}</strong>${q.weight_note}</div></div>` : ''}
          <ul class="breakdown">${q.lines.map((l) => `<li><span>${l.label}</span><span>${inr(l.amount)}</span></li>`).join('')}
            <li><span>GST (18%)</span><span>${inr(q.gst)}</span></li>
            <li class="fw-bold"><span>Total</span><span>${inr(q.total)}</span></li></ul>`;
        if (requestForm) {
            requestForm.classList.remove('d-none');
            requestForm.querySelector('[name=quote_payload]').value = JSON.stringify({ input: Object.fromEntries(new FormData(form)), result: { total: q.total, lines: q.lines, zone: q.zone, transit_days: q.transit_days, distance_km: q.distance_km } });
        }
    }
}
