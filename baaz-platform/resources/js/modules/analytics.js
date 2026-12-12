// GA4 / GTM wiring with Consent Mode v2. Nothing loads until the visitor accepts analytics.
// Events (quote_calculated, rfq_submitted, track_search, pickup_booked, call_click, whatsapp_click …)
// are pushed to dataLayer either way, so GTM can pick them up once consent is given.
window.dataLayer = window.dataLayer || [];
function gtag() { window.dataLayer.push(arguments); }
window.gtag = window.gtag || gtag;

gtag('consent', 'default', { ad_storage: 'denied', analytics_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied', wait_for_update: 500 });

let loaded = false;

export function loadAnalytics(choice) {
    gtag('consent', 'update', {
        analytics_storage: choice.analytics ? 'granted' : 'denied',
        ad_storage: choice.marketing ? 'granted' : 'denied',
        ad_user_data: choice.marketing ? 'granted' : 'denied',
        ad_personalization: choice.marketing ? 'granted' : 'denied',
    });
    const cfg = document.querySelector('meta[name="baaz-analytics"]');
    if (!choice.analytics || loaded || !cfg) return;
    const { ga4, gtm } = cfg.dataset;
    const nonce = document.querySelector('meta[name="csp-nonce"]')?.content;
    if (gtm) {
        const s = document.createElement('script');
        s.async = true; s.src = `https://www.googletagmanager.com/gtm.js?id=${gtm}`; if (nonce) s.nonce = nonce;
        window.dataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' });
        document.head.appendChild(s);
    } else if (ga4) {
        const s = document.createElement('script');
        s.async = true; s.src = `https://www.googletagmanager.com/gtag/js?id=${ga4}`; if (nonce) s.nonce = nonce;
        document.head.appendChild(s);
        gtag('js', new Date());
        gtag('config', ga4, { anonymize_ip: true });
    }
    loaded = true;
}

export function track(event, params = {}) {
    window.dataLayer.push({ event, ...params, page_path: location.pathname });
    if (import.meta.env.DEV) console.debug('[baaz:event]', event, params);
}
