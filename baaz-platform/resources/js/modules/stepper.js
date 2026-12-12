// Multi-step forms (smart RFQ, vendor onboarding): validates each step before moving on.
export default function stepper(form) {
    const steps = [...form.querySelectorAll('[data-step]')];
    const bars = [...form.querySelectorAll('.stepper .s')];
    let i = 0;

    const show = (n) => {
        i = Math.max(0, Math.min(steps.length - 1, n));
        steps.forEach((s, k) => s.classList.toggle('d-none', k !== i));
        bars.forEach((b, k) => b.classList.toggle('on', k <= i));
        form.querySelector('[data-step-label]')?.replaceChildren(`${i + 1} / ${steps.length}`);
        if (n !== 0) form.scrollIntoView({ behavior: 'smooth', block: 'start' });
    };

    const valid = () => {
        const fields = [...steps[i].querySelectorAll('input, select, textarea')];
        for (const f of fields) {
            if (!f.checkValidity()) { f.reportValidity(); return false; }
        }
        return true;
    };

    form.querySelectorAll('[data-next]').forEach((b) => b.addEventListener('click', () => { if (valid()) show(i + 1); }));
    form.querySelectorAll('[data-prev]').forEach((b) => b.addEventListener('click', () => show(i - 1)));

    // jump to the step that holds a server-side validation error
    const errStep = steps.findIndex((s) => s.querySelector('.is-invalid'));
    show(errStep >= 0 ? errStep : 0);

    // repeatable lanes
    form.querySelectorAll('[data-add-lane]').forEach((btn) => btn.addEventListener('click', () => {
        const list = form.querySelector('[data-lanes]');
        if (list.children.length >= 6) return;
        const row = list.firstElementChild.cloneNode(true);
        const n = list.children.length;
        row.querySelectorAll('input').forEach((inp) => {
            inp.value = '';
            inp.required = false;
            inp.name = `lanes[${n}][${inp.dataset.lane}]`;
        });
        list.appendChild(row);
    }));
}
