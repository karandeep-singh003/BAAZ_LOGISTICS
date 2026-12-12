# Going live: hosting, performance and security checklist

## Recommended production setup (handles 99.9% uptime and traffic spikes)
- **Edge:** Cloudflare (Pro or Business): CDN, WAF (OWASP managed rules), DDoS protection, bot fight mode, TLS 1.2+.
  Cache `/frames/*`, `/images/*`, `/build/*` for 1 year (file names are versioned).
- **App:** 2 × Ubuntu 24.04 servers (4 vCPU / 8 GB) behind a load balancer, Nginx + PHP 8.4-FPM with OPcache,
  `php artisan optimize`, `php artisan filament:optimize`. Sessions + cache in Redis, queue worker under Supervisor.
- **Database:** managed MySQL 8.4 (AWS RDS / DigitalOcean) with daily snapshots, point-in-time recovery, a read replica
  for MIS exports, and at-rest encryption.
- **Files:** S3-compatible storage (private bucket) for vendor documents, resumes and POD scans (`FILESYSTEM_DISK=s3`).
- **Monitoring:** uptime checks on `/up` every minute, error tracking (Sentry / Flare), slow-query log.
- **Backups:** DB + private files nightly, 30-day retention, restore drill every quarter.

## Production `.env` essentials
`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://www.<domain>`, `SESSION_SECURE_COOKIE=true`,
`SESSION_ENCRYPT=true`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, strong unique DB password, new `APP_KEY`.
Change the seeded admin password immediately (admin → Users).

## Performance (target: LCP < 2.5 s on 4G)
Already in the code: WebP images at 640/1024/1600 px with `srcset`, lazy loading below the fold, the hero shows a
preloaded poster first and streams the film frames progressively (every 16th frame first), phones get 960 px frames,
per-feature JS chunks, CSS 39 KB gzipped, fonts self-hosted with `font-display: swap`.
After deploy: run Lighthouse / PageSpeed on the home, service and quote pages from a mobile profile; enable Brotli and
HTTP/3 at Cloudflare.

## Security
In the code: CSP with nonces, HSTS, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy; CSRF on every form;
rate limits (forms 6/min, login 5/min, API 60/240 per min); honeypot + timing traps; private storage for uploads;
customer data scoped per account (other accounts' records return 404); API tokens hashed (Sanctum); IPs stored only
as keyed hashes; admin limited to staff roles.
Outside the code: Cloudflare WAF + DDoS, annual VAPT by a CERT-In empanelled auditor (fix findings before go-live),
OS patching, least-privilege DB users, 2FA on Cloudflare / hosting / Razorpay / Meta accounts.

## DPDP Act 2023
In place: purpose-specific consent with notice version, cookie consent, privacy notice, grievance officer details,
rights-request workflow with a 30-day due date, data minimisation on public tracking.
To do with the client's lawyer: final privacy notice text, retention schedule sign-off, processor agreements with
WhatsApp/SMS/payment/hosting vendors, breach-notification procedure (Data Protection Board + affected users).

## Go-live steps
1. Point DNS to Cloudflare; set the production `.env`; `composer install --no-dev -o`; `npm ci && npm run build`.
2. `php artisan migrate --force` then load the client's real content (or seed and edit in admin).
3. `bash tools/sync_frames.sh` (film frames) and `python3 tools/web_images.py` (photos) before upload.
4. Submit `https://<domain>/sitemap.xml` in Google Search Console; claim Google Business Profiles for each branch.
