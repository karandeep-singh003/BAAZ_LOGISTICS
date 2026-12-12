@php
    $c = $inv->customer;
    $intra = substr((string) $c->gstin, 0, 2) === substr(config('baaz.company.gstin'), 0, 2);
    $rs = fn ($n) => 'Rs. '.number_format($n);
@endphp
<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>{{ $inv->number }}</title>
<style>
    * { font-family: DejaVu Sans, sans-serif; }
    body { font-size: 10.5px; color: #1c2638; margin: 0; }
    .head { background: #0b2a6b; color: #fff; padding: 18px 24px; }
    .head h1 { margin: 0; font-size: 22px; letter-spacing: 2px; }
    .wrap { padding: 18px 24px; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 6px; vertical-align: top; text-align: left; }
    .lines th { background: #f4f2ee; border-bottom: 2px solid #0b2a6b; font-size: 9.5px; text-transform: uppercase; }
    .lines td { border-bottom: 1px solid #dcd7cc; }
    .r { text-align: right; }
    .muted { color: #5b6b82; }
    .tot td { padding: 4px 6px; }
    .grand { font-size: 14px; font-weight: bold; color: #0b2a6b; border-top: 2px solid #0b2a6b; }
    .paid { border: 3px solid #1f9d6b; color: #1f9d6b; font-weight: bold; font-size: 15px; padding: 6px 14px; display: inline-block; transform: rotate(-4deg); }
    .foot { position: fixed; bottom: 16px; left: 24px; right: 24px; font-size: 8.5px; color: #5b6b82; border-top: 1px solid #dcd7cc; padding-top: 6px; }
</style></head>
<body>
<div class="head"><table><tr>
    <td><h1>BAAZ</h1><div style="font-size:9px;letter-spacing:3px;opacity:.7">LOGISTICS</div></td>
    <td class="r"><div style="font-size:16px;font-weight:bold">TAX INVOICE</div><div>{{ $inv->number }}</div></td>
</tr></table></div>
<div class="wrap">
    <table><tr>
        <td style="width:50%">
            <strong>{{ config('baaz.company.legal_name') }}</strong><br>
            <span class="muted">{{ config('baaz.company.address') }}<br>GSTIN {{ config('baaz.company.gstin') }} · CIN {{ config('baaz.company.cin') }}</span>
        </td>
        <td class="r">
            <table>
                <tr><td class="muted r">Invoice date</td><td class="r">{{ $inv->issue_date->format('d M Y') }}</td></tr>
                <tr><td class="muted r">Billing period</td><td class="r">{{ $inv->period_from->format('d M') }} – {{ $inv->period_to->format('d M Y') }}</td></tr>
                <tr><td class="muted r">Due date</td><td class="r">{{ $inv->due_date->format('d M Y') }}</td></tr>
                <tr><td class="muted r">Place of supply</td><td class="r">{{ $c->state }}</td></tr>
            </table>
        </td>
    </tr></table>

    <div style="margin:14px 0;padding:10px;background:#f4f2ee">
        <div class="muted" style="font-size:9px;text-transform:uppercase;letter-spacing:1px">Bill to</div>
        <strong>{{ $c->company_name }}</strong> ({{ $c->code }})<br>{{ $c->billing_address }}, {{ $c->city }}, {{ $c->state }} {{ $c->pincode }}<br>GSTIN {{ $c->gstin }}
    </div>

    <table class="lines">
        <tr><th>#</th><th>Description</th><th>SAC</th><th class="r">Qty</th><th class="r">Taxable value</th></tr>
        @foreach ($inv->lines as $i => $l)
            <tr><td>{{ $i + 1 }}</td><td>{{ $l['description'] }}</td><td>{{ $l['sac'] }}</td><td class="r">{{ $l['qty'] }}</td><td class="r">{{ $rs($l['amount']) }}</td></tr>
        @endforeach
    </table>

    <table style="margin-top:10px"><tr>
        <td style="width:55%">
            @if ($inv->isPaid())<span class="paid">PAID {{ $inv->paid_at?->format('d M Y') }}</span>@endif
            <p class="muted" style="margin-top:14px">Bank: HDFC Bank, Gurugram · A/c 50200000000000 · IFSC HDFC0000000 (demo)<br>UPI / cards / net banking: pay online in the BAAZ customer portal.</p>
        </td>
        <td>
            <table class="tot">
                <tr><td class="r muted">Taxable value</td><td class="r">{{ $rs($inv->subtotal) }}</td></tr>
                @if ($intra)
                    <tr><td class="r muted">CGST 9%</td><td class="r">{{ $rs($inv->gst_amount / 2) }}</td></tr>
                    <tr><td class="r muted">SGST 9%</td><td class="r">{{ $rs($inv->gst_amount / 2) }}</td></tr>
                @else
                    <tr><td class="r muted">IGST 18%</td><td class="r">{{ $rs($inv->gst_amount) }}</td></tr>
                @endif
                <tr class="grand"><td class="r">Total</td><td class="r">{{ $rs($inv->total) }}</td></tr>
            </table>
        </td>
    </tr></table>
</div>
<div class="foot">Goods Transport Agency services (SAC 9965). GST payable under forward charge. Subject to Gurugram jurisdiction. System-generated invoice (demo data).</div>
</body></html>
