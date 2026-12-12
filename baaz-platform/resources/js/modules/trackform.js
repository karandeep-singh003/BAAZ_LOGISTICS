// Tracking box: accepts several AWB / LR numbers separated by commas, spaces or new lines.
import { track } from './analytics';

export default function trackform(form) {
    const field = form.querySelector('textarea, input[name=numbers]');
    const count = form.querySelector('[data-track-count]');
    const update = () => {
        const n = field.value.split(/[\s,;]+/).filter(Boolean).length;
        if (count) count.textContent = n > 1 ? `${n} numbers` : '';
    };
    field.addEventListener('input', update);
    update();
    form.addEventListener('submit', () => track('track_search', { count: field.value.split(/[\s,;]+/).filter(Boolean).length }));
}
