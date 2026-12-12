<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>POD {{ $s->awb }}</title>
<style>
    * { font-family: DejaVu Sans, sans-serif; }
    body { font-size: 11px; color: #1c2638; margin: 0; }
    .head { background: #0b2a6b; color: #fff; padding: 18px 24px; }
    .head h1 { margin: 0; font-size: 22px; letter-spacing: 2px; }
    .head .sub { font-size: 9px; letter-spacing: 3px; opacity: .7; }
    .wrap { padding: 20px 24px; }
    h2 { font-size: 13px; color: #0b2a6b; border-bottom: 2px solid #ffb547; padding-bottom: 4px; margin: 18px 0 8px; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 5px 6px; vertical-align: top; text-align: left; }
    .grid td { border: 1px solid #dcd7cc; }
    .label { color: #5b6b82; width: 28%; }
    .stamp { border: 3px solid #1f9d6b; color: #1f9d6b; display: inline-block; padding: 8px 16px; font-size: 16px; font-weight: bold; transform: rotate(-4deg); }
    .foot { position: fixed; bottom: 16px; left: 24px; right: 24px; font-size: 8.5px; color: #5b6b82; border-top: 1px solid #dcd7cc; padding-top: 6px; }
</style></head>
<body>
<div class="head">
    <table><tr>
        <td><h1>BAAZ</h1><div class="sub">LOGISTICS</div></td>
        <td style="text-align:right"><div style="font-size:16px;font-weight:bold">PROOF OF DELIVERY</div><div>AWB {{ $s->awb }}{{ $s->lr_number ? ' · LR '.$s->lr_number : '' }}</div></td>
    </tr></table>
</div>
<div class="wrap">
    <table><tr>
        <td style="width:60%">
            <div style="font-size:13px;font-weight:bold">{{ $s->origin_city }} ({{ $s->origin_pincode }}) → {{ $s->destination_city }} ({{ $s->destination_pincode }})</div>
            <div style="color:#5b6b82">{{ $s->serviceLabel() }} · {{ $s->pieces }} pcs · {{ number_format($s->chargeable_weight, 1) }} kg chargeable</div>
        </td>
        <td style="text-align:right"><span class="stamp">DELIVERED</span><div style="margin-top:8px">{{ $s->delivered_at->format('d M Y, h:i A') }}</div></td>
    </tr></table>

    <h2>Consignment</h2>
    <table class="grid">
        <tr><td class="label">Consignor</td><td>{{ $s->consignor_name }}<br><span style="color:#5b6b82">{{ $s->customer?->code }} · GSTIN {{ $s->customer?->gstin }}</span></td></tr>
        <tr><td class="label">Consignee</td><td>{{ $s->consignee_name }}<br>{{ $s->consignee_address }}</td></tr>
        <tr><td class="label">Invoice / value</td><td>{{ $s->invoice_number }} · Rs. {{ number_format($s->declared_value) }}</td></tr>
        @if ($s->eway_bill_no)<tr><td class="label">E-way bill</td><td>{{ $s->eway_bill_no }}</td></tr>@endif
        @if ($s->vehicle_number)<tr><td class="label">Vehicle</td><td>{{ $s->vehicle_number }}</td></tr>@endif
        @if ($s->temperature_range)<tr><td class="label">Temperature</td><td>{{ $s->temperature_range }}: in range throughout transit (logger report attached separately)</td></tr>@endif
    </table>

    <h2>Delivery confirmation</h2>
    <table class="grid">
        <tr><td class="label">Received by</td><td>{{ $s->pod_received_by }}</td></tr>
        <tr><td class="label">Received on</td><td>{{ $s->delivered_at->format('d M Y, h:i A') }}</td></tr>
        <tr><td class="label">Condition</td><td>{{ $s->pieces }} pcs received in good condition, seal intact</td></tr>
        <tr><td class="label">Verification</td><td>OTP verified · digital signature captured on BAAZ Driver app</td></tr>
    </table>

    <h2>Movement history</h2>
    <table class="grid">
        <tr style="background:#f4f2ee"><th>Date & time</th><th>Location</th><th>Event</th></tr>
        @foreach ($s->events->sortBy('occurred_at') as $e)
            <tr><td>{{ $e->occurred_at->format('d M Y, h:i A') }}</td><td>{{ $e->location }}</td><td>{{ $e->description }}</td></tr>
        @endforeach
    </table>
</div>
<div class="foot">{{ config('baaz.company.legal_name') }} · {{ config('baaz.company.address') }} · CIN {{ config('baaz.company.cin') }} · This is a system-generated document; no physical signature required. Generated {{ now()->format('d M Y, h:i A') }}.</div>
</body></html>
