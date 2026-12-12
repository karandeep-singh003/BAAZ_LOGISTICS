// Invoice payment. DEMO driver: a test checkout modal (no money moves).
// RAZORPAY driver: opens Razorpay Checkout with the server-created order, then verifies the signature server-side.
import { Modal } from 'bootstrap';
import { track } from './analytics';

const csrf = () => document.querySelector('meta[name=csrf-token]').content;

export default function checkout(btn) {
    btn.addEventListener('click', async () => {
        btn.disabled = true;
        try {
            const res = await fetch(btn.dataset.start, { method: 'POST', headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf() } });
            const p = await res.json();
            if (!res.ok) throw new Error(p.message || 'Could not start payment');
            track('begin_checkout', { value: p.amount, currency: 'INR' });
            p.gateway === 'razorpay' ? razorpay(p) : demo(p);
        } catch (e) {
            window.baazToast?.(e.message, 'danger');
        } finally {
            btn.disabled = false;
        }
    });
}

async function confirm(url, body) {
    const res = await fetch(url, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() }, body: JSON.stringify(body) });
    const data = await res.json();
    if (!res.ok) throw new Error(data.message || 'Payment failed');
    track('purchase', { transaction_id: data.payment_id, value: data.amount, currency: 'INR' });
    window.baazToast?.('Payment received. Thank you!', 'success');
    setTimeout(() => location.reload(), 1200);
}

function demo(p) {
    const el = document.getElementById('demoCheckout');
    el.querySelector('[data-amount]').textContent = '₹' + Number(p.amount).toLocaleString('en-IN');
    el.querySelector('[data-invoice]').textContent = p.invoice;
    const modal = Modal.getOrCreateInstance(el);
    const pay = el.querySelector('[data-pay]');
    pay.onclick = async () => {
        pay.disabled = true;
        pay.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing…';
        await new Promise((r) => setTimeout(r, 1100));
        try {
            await confirm(p.confirm_url, { method: el.querySelector('[name=method]:checked').value });
            modal.hide();
        } catch (e) {
            window.baazToast?.(e.message, 'danger');
        } finally {
            pay.disabled = false;
            pay.innerHTML = 'Pay now';
        }
    };
    modal.show();
}

function razorpay(p) {
    const go = () => new window.Razorpay({
        key: p.key, amount: p.amount * 100, currency: 'INR', order_id: p.order_id, name: 'BAAZ Logistics',
        description: `Invoice ${p.invoice}`, prefill: p.prefill, theme: { color: '#0b2a6b' },
        handler: (r) => confirm(p.confirm_url, r).catch((e) => window.baazToast?.(e.message, 'danger')),
    }).open();
    if (window.Razorpay) return go();
    const s = document.createElement('script');
    s.src = 'https://checkout.razorpay.com/v1/checkout.js';
    s.nonce = document.querySelector('meta[name="csp-nonce"]')?.content;
    s.onload = go;
    document.head.appendChild(s);
}
