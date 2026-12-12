# Client requirements → what is built

Legend: **Built** = working in this codebase with demo data · **Placeholder** = code path exists, needs the client's
account/keys · **Outside the code** = a hosting, vendor or legal task (see DEPLOYMENT.md).

## A. Public pages

| Requirement | Status | Where |
|---|---|---|
| Separate page per service: FTL/PTL, express, warehousing/3PL, cold chain, freight forwarding, customs | **Built** (7 services, FAQs + schema.org) | `/services/{slug}` · admin → Services |
| Industries: pharma, FMCG, e-commerce, auto ("they understand my industry") | **Built**: challenges vs solutions, standards, case studies per industry | `/industries/{slug}` |
| Interactive network map: hubs, branches, pincodes | **Built**: official India outline (DataMeet, CC BY 4.0), region filter, click-through panels, pincode checker | `/network` |
| Fleet & infrastructure with real photos, counts, sq ft | **Built**: photos are BAAZ's own Blender renders (no stock); fleet table, 8 facilities | `/fleet-and-infrastructure` |
| Case studies with numbers (before → after) | **Built**: 6 anonymised cases with result tables | `/case-studies` |
| Certifications: ISO, AEO, GPS fleet, insurance | **Built**: numbers, issuers, validity | `/certifications` |
| Leadership & company history | **Built**: timeline + leadership | `/about` |
| ESG: EV fleet, carbon reporting | **Built**: metrics, 2030 roadmap, client carbon reporting | `/sustainability` |
| Branch locator, a page per city with address, phone, Google Maps (local SEO) | **Built**: 33 branch pages, LocalBusiness schema, map embed, directions | `/branches/{city}` |

## B. Core features

| Requirement | Status | Notes |
|---|---|---|
| Real-time tracking by LR/docket/AWB, many numbers at once | **Built**: up to 25 numbers, timeline, PII masked publicly | `/track`, `GET/POST /api/v1/track` |
| Rate calculator / instant quote | **Built**: zones, volumetric, FOV, ODA, fuel, GST, FTL per-km, any Indian pincode | `/quote`, `POST /api/v1/rates` |
| Smart RFQ (route, weight, frequency, industry) | **Built**: 4-step form, up to 6 lanes, lead scoring hot/warm/cold with reasons | `/rfq` · admin → Leads |
| Customer portal: booking, POD, invoices, e-way bill, MIS, online payment | **Built** (payment = demo checkout) | `/portal` |
| API / ERP integration | **Built**: REST v1 with Sanctum tokens + headless content API | `/developers` |
| WhatsApp + SMS alerts | **Placeholder**: templates + opt-in + consent built; `NOTIFY_DRIVER=log` writes to admin → WhatsApp/SMS log | INTEGRATIONS.md |
| Pickup booking (SME) | **Built** | `/pickup` |
| Vendor / fleet-owner onboarding | **Built**: 3-step form, private document upload, PAN/GSTIN checks | `/partner-with-us` |
| Careers portal for drivers in Hindi & regional languages | **Built**: job pages in 5 languages, 1-minute driver form, JobPosting schema | `/careers`, `/pa/careers` … |

## C. Technical

| Requirement | Status | Notes |
|---|---|---|
| Page load < 2.5 s on mobile | **Built for it**: WebP images (640/1024/1600), lazy loading, poster-first hero, progressive film loading, per-page JS chunks (0.4–3 KB); measure on the production CDN | DEPLOYMENT.md §Performance |
| 99.9% uptime, CDN, traffic spikes | **Outside the code**: hosting plan in DEPLOYMENT.md (Cloudflare + 2 app servers + managed MySQL) | |
| SSL, WAF, DDoS, yearly VAPT | **Partly built**: CSP, HSTS, security headers, rate limits, honeypots, role-based access, encrypted sessions. WAF/DDoS/VAPT are vendor tasks | DEPLOYMENT.md §Security |
| DPDP Act 2023 | **Built**: per-purpose consent records with notice version, cookie consent, privacy notice, rights-request form with 30-day deadline, PII masking, IP hashing. Have the notice reviewed by a lawyer | `/legal/privacy`, `/privacy-request`, admin → Privacy |
| TMS/WMS, ERP (SAP/Tally/Oracle), CRM (Zoho/HubSpot/Salesforce), payment gateway | **Placeholder**: `Connectors` seams called at the right moments; Razorpay code complete (orders + signature verification) | INTEGRATIONS.md |
| Headless CMS (marketing edits without a developer) | **Built**: Filament admin with per-language tabs + `GET /api/v1/content/{type}` | CONTENT-GUIDE.md |
| Hindi + regional languages | **Built**: Hindi complete (828 strings + content); Punjabi, Marathi, Gujarati: navigation, tools, forms and careers (322 strings each). Long marketing copy falls back to English until translated in admin | `lang/`, admin tabs |
| Analytics: GA4, conversions, call tracking, "which page brings leads" | **Built**: GA4/GTM with Consent Mode v2, dataLayer events (quote_calculated, rfq_submitted, track_search, call_click …), first-touch UTM + landing page on every lead, admin charts by source & page. Add GA4 ID; call tracking needs a number-pool provider | INTEGRATIONS.md |
