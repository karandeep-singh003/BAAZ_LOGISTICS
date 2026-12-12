# Switching on the integrations

All keys go in `baaz-platform/.env` (never in code). After editing: `php artisan config:clear`.

## Payments: Razorpay
1. Razorpay dashboard → Settings → API keys → generate (test first).
2. `.env`: `PAYMENT_DRIVER=razorpay`, `RAZORPAY_KEY_ID=…`, `RAZORPAY_KEY_SECRET=…`.
3. Portal → Invoices → Pay now now opens Razorpay Checkout; the server creates the order and verifies the
   HMAC signature before marking the invoice paid (`app/Services/PaymentGateway.php`).
4. Optional: add a webhook (payment.captured) with `RAZORPAY_WEBHOOK_SECRET` for payments completed after the tab closes.
Leave `PAYMENT_DRIVER=demo` to keep the built-in test checkout.

## WhatsApp Business (Cloud API) + SMS
1. Meta Business Manager → WhatsApp → add the business number; create templates with these names:
   `shipment_booked`, `shipment_picked_up`, `shipment_out_for_delivery`, `shipment_delivered`, `pickup_confirmed`,
   `lead_received`, `application_received` (texts in `app/Services/Notifier.php`).
2. SMS (India): register the entity, sender ID and the same templates on the DLT portal, then MSG91 (or similar).
3. `.env`: `NOTIFY_DRIVER=live`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_ACCESS_TOKEN`, `SMS_AUTH_KEY`, `SMS_DLT_ENTITY_ID`.
4. The floating WhatsApp button is a placeholder (shows a message, no redirect). To make it open chat, replace the
   `data-whatsapp` buttons in `resources/views/layouts/site.blade.php` with `https://wa.me/<number>` links.
Every message is recorded in admin → WhatsApp / SMS log either way.

## CRM (Zoho / HubSpot / Salesforce), ERP (SAP / Tally / Oracle), TMS / WMS
`app/Services/Integrations/Connectors.php` is called when a lead is created (`pushLead`) and a booking is made
(`pushBooking`). Set `CRM_DRIVER=hubspot` (etc.) and implement the matching branch. Move the call into a queued job
(`php artisan make:job`) once it talks to a remote system. ERP can also pull from the REST API (`updated_since`).

## Analytics
`.env`: `GA4_MEASUREMENT_ID=G-…` (or `GTM_CONTAINER_ID=GTM-…`). Nothing loads until the visitor accepts analytics
(Consent Mode v2). Events pushed to `dataLayer`: `quote_calculated`, `generate_lead`, `rfq_submitted`, `pickup_booked`,
`vendor_application`, `job_application`, `contact_submitted`, `track_search`, `coverage_check`, `call_click`,
`whatsapp_click`, `directions_click`, `begin_checkout`, `purchase`. Mark the form events as conversions in GA4.
Call tracking: put the provider's tracking number in `CALL_TRACKING_NUMBER` (all phone links use it).

## E-way bill (NIC)
Generation and auto-extension need a GSP (GST Suvidha Provider) account. Until then the portal tracks numbers
entered at booking and flags bills expiring within 24 hours.
