@extends('layouts.site', ['title' => __('API & integrations for developers'), 'description' => __('BAAZ Logistics REST API: tracking, rates, pincode serviceability and shipment booking for ERP, WMS and e-commerce platforms.')])

@section('content')
    @include('partials.page-hero', [
        'kicker' => __('Developers'), 'image' => 'yard-empty', 'compact' => true,
        'title' => __('Book, track and price shipments from your own systems.'),
        'lead' => __('A REST API with JSON, bearer tokens and predictable errors. Connect SAP, Oracle, Tally, your WMS or your storefront.'),
        'crumbs' => [[__('Developers'), null]],
    ])

    <section class="section">
        <div class="container">
            <div class="row g-5">
                <aside class="col-lg-3">
                    <nav class="sticky-aside small">
                        <div class="fw-bold text-uppercase text-steel mb-2" style="letter-spacing:.12em">{{ __('Reference') }}</div>
                        <ul class="list-unstyled d-grid gap-2">
                            <li><a href="#auth">{{ __('Authentication') }}</a></li>
                            <li><a href="#track">{{ __('Track shipments') }}</a></li>
                            <li><a href="#rates">{{ __('Rates') }}</a></li>
                            <li><a href="#pincodes">{{ __('Pincode serviceability') }}</a></li>
                            <li><a href="#book">{{ __('Create a shipment') }}</a></li>
                            <li><a href="#list">{{ __('List shipments') }}</a></li>
                            <li><a href="#content">{{ __('Content (headless CMS)') }}</a></li>
                            <li><a href="#errors">{{ __('Errors & limits') }}</a></li>
                            <li><a href="#connectors">{{ __('ERP / CRM connectors') }}</a></li>
                        </ul>
                    </nav>
                </aside>
                <div class="col-lg-9 d-grid gap-5">
                    <div id="auth">
                        <h2 class="h3">{{ __('Authentication') }}</h2>
                        <p>{{ __('Public endpoints (tracking, rates, pincodes, content) need no key and are limited to 60 requests a minute per IP. Shipment endpoints need a bearer token: create one in the customer portal under API keys.') }}</p>
<pre class="code"><span class="c"># Base URL</span>
{{ url('/api/v1') }}

<span class="c"># Authenticated requests</span>
curl {{ url('/api/v1/shipments') }} \
  -H <span class="s">"Authorization: Bearer 12|baaz_live_xxxxxxxxxxxxxxxx"</span> \
  -H <span class="s">"Accept: application/json"</span></pre>
                    </div>

                    <div id="track">
                        <h2 class="h3">{{ __('Track shipments') }}</h2>
                        <div class="endpoint mb-2"><span class="m get">GET</span>/api/v1/track/{awb}</div>
                        <div class="endpoint mb-3"><span class="m post">POST</span>/api/v1/track <span class="text-steel">· {{ __('up to 25 numbers') }}</span></div>
<pre class="code">curl -X POST {{ url('/api/v1/track') }} -H <span class="s">"Content-Type: application/json"</span> \
  -d <span class="s">'{"numbers": ["BZ1234567890", "LR2612000451"]}'</span>

{
  <span class="k">"data"</span>: [{
    <span class="k">"awb"</span>: <span class="s">"BZ1234567890"</span>, <span class="k">"status"</span>: <span class="s">"in_transit"</span>,
    <span class="k">"origin"</span>: {<span class="k">"city"</span>: <span class="s">"Chandigarh"</span>, <span class="k">"pincode"</span>: <span class="s">"160002"</span>},
    <span class="k">"destination"</span>: {<span class="k">"city"</span>: <span class="s">"Hyderabad"</span>, <span class="k">"pincode"</span>: <span class="s">"500055"</span>},
    <span class="k">"expected_delivery_at"</span>: <span class="s">"2026-12-14T18:00:00+05:30"</span>,
    <span class="k">"events"</span>: [{<span class="k">"status"</span>: <span class="s">"in_transit"</span>, <span class="k">"location"</span>: <span class="s">"Nagpur"</span>, <span class="k">"at"</span>: <span class="s">"…"</span>}]
  }]
}</pre>
                    </div>

                    <div id="rates">
                        <h2 class="h3">{{ __('Rates') }}</h2>
                        <div class="endpoint mb-3"><span class="m post">POST</span>/api/v1/rates</div>
<pre class="code">curl -X POST {{ url('/api/v1/rates') }} -H <span class="s">"Content-Type: application/json"</span> \
  -d <span class="s">'{"origin":"122001","destination":"400059","service":"ptl","weight":180,"declared_value":95000}'</span>

<span class="c"># → { "data": { "total": 4512, "subtotal": 3824, "gst": 688, "transit_days": "3–4", "zone": "C", "lines": [...] } }</span>
<span class="c"># service: ptl | express | cold-chain | ftl   (ftl takes "vehicle_type": "32ft-mxl" instead of weight)</span></pre>
                    </div>

                    <div id="pincodes">
                        <h2 class="h3">{{ __('Pincode serviceability') }}</h2>
                        <div class="endpoint mb-3"><span class="m get">GET</span>/api/v1/pincodes/{pin}</div>
<pre class="code">{ <span class="k">"data"</span>: { <span class="k">"pincode"</span>: <span class="s">"560058"</span>, <span class="k">"city"</span>: <span class="s">"Bengaluru"</span>, <span class="k">"serviceable"</span>: true, <span class="k">"oda"</span>: false, <span class="k">"cod"</span>: true, <span class="k">"branch"</span>: <span class="s">"BAAZ Bengaluru Hub"</span> } }</pre>
                    </div>

                    <div id="book">
                        <h2 class="h3">{{ __('Create a shipment') }}</h2>
                        <div class="endpoint mb-3"><span class="m post">POST</span>/api/v1/shipments <span class="badge-soft ms-2">{{ __('token') }}</span></div>
<pre class="code">{
  <span class="k">"service"</span>: <span class="s">"ptl"</span>, <span class="k">"origin_pincode"</span>: <span class="s">"160002"</span>, <span class="k">"destination_pincode"</span>: <span class="s">"500055"</span>,
  <span class="k">"consignee"</span>: { <span class="k">"name"</span>: <span class="s">"Medplus Depot"</span>, <span class="k">"phone"</span>: <span class="s">"+91 98xxxxxxx"</span>, <span class="k">"address"</span>: <span class="s">"Plot 6, IDA Jeedimetla"</span> },
  <span class="k">"pieces"</span>: 12, <span class="k">"weight_kg"</span>: 240, <span class="k">"declared_value"</span>: 185000,
  <span class="k">"invoice_number"</span>: <span class="s">"INV/26/10432"</span>, <span class="k">"eway_bill_no"</span>: <span class="s">"341000123456"</span>, <span class="k">"reference"</span>: <span class="s">"SO-88123"</span>
}
<span class="c"># → 201 Created with the AWB, freight, ETA and tracking events</span>
<span class="c"># eway_bill_no is required when declared_value ≥ 50,000 (GST rules)</span></pre>
                    </div>

                    <div id="list">
                        <h2 class="h3">{{ __('List shipments') }}</h2>
                        <div class="endpoint mb-2"><span class="m get">GET</span>/api/v1/shipments?status=in_transit&amp;updated_since=2026-12-01&amp;per_page=50</div>
                        <div class="endpoint"><span class="m get">GET</span>/api/v1/shipments/{awb}</div>
                        <p class="mt-3 text-steel">{{ __('Use updated_since to poll for status changes from your ERP every few minutes. Responses include POD links once delivered.') }}</p>
                    </div>

                    <div id="content">
                        <h2 class="h3">{{ __('Content (headless CMS)') }}</h2>
                        <div class="endpoint mb-3"><span class="m get">GET</span>/api/v1/content/{services|industries|case-studies|branches|certifications|leaders|jobs}?lang=hi</div>
                        <p class="text-steel">{{ __('The same content the marketing team edits in the admin panel, for mobile apps or other front-ends. Cached for 5 minutes.') }}</p>
                    </div>

                    <div id="errors">
                        <h2 class="h3">{{ __('Errors & limits') }}</h2>
                        <div class="table-responsive"><table class="table table-portal">
                            <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Meaning') }}</th></tr></thead>
                            <tbody>
                                <tr><td>401</td><td>{{ __('Missing or revoked token') }}</td></tr>
                                <tr><td>404</td><td>{{ __('Shipment not found or not in your account') }}</td></tr>
                                <tr><td>422</td><td>{{ __('Validation failed: see the errors object') }}</td></tr>
                                <tr><td>429</td><td>{{ __('Rate limit: 60/min public, 240/min per token') }}</td></tr>
                            </tbody>
                        </table></div>
                    </div>

                    <div id="connectors">
                        <h2 class="h3">{{ __('ERP, WMS & CRM connectors') }}</h2>
                        <div class="row g-3">
                            @foreach ([['SAP / Oracle', __('Shipment creation from delivery documents; status and POD back to the sales order.')], ['Tally', __('Freight invoices pushed as purchase vouchers with GST breakup.')], ['Zoho / HubSpot / Salesforce', __('Every website lead with score and campaign attribution.')], ['Shopify / Unicommerce', __('Orders to fulfilment, tracking back to the customer.')]] as [$t, $d])
                                <div class="col-md-6"><div class="tile"><h4 class="mt-0">{{ $t }}</h4><p>{{ $d }}</p></div></div>
                            @endforeach
                        </div>
                        <a href="{{ lroute('contact') }}" class="btn btn-primary mt-4">{{ __('Talk to our integration team') }}</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
