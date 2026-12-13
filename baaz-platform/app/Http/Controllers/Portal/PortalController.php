<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PickupRequest;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Services\Integrations\Connectors;
use App\Services\Notifier;
use App\Services\PaymentGateway;
use App\Services\PincodeService;
use App\Services\RateCalculator;
use App\Support\Reference;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Customer self-service: everything is scoped to the signed-in user's customer account.
 * A record that belongs to another customer is a 404, never a 403 (no account enumeration).
 */
class PortalController extends Controller
{
    private function customerId(): int
    {
        return (int) request()->user()->customer_id;
    }

    private function mine(): Builder
    {
        return Shipment::where('customer_id', $this->customerId());
    }

    private function own(Shipment|Invoice|Payment $model): void
    {
        abort_unless($model->customer_id === $this->customerId(), 404);
    }

    public function dashboard(): View
    {
        $cid = $this->customerId();
        $since = now()->subDays(30);
        $base = $this->mine();

        $kpi = [
            'active' => (clone $base)->whereNotIn('status', ['delivered', 'rto'])->count(),
            'out' => (clone $base)->where('status', 'out_for_delivery')->count(),
            'delivered30' => (clone $base)->where('status', 'delivered')->where('delivered_at', '>=', $since)->count(),
            'ontime' => $this->onTimeRate($cid, $since),
            'spend30' => (int) (clone $base)->where('booked_at', '>=', $since)->sum('freight_amount'),
            'due' => (int) Invoice::where('customer_id', $cid)->where('status', '!=', 'paid')->sum('total'),
            'exceptions' => (clone $base)->where('status', 'exception')->count(),
        ];

        $daily = (clone $base)->where('booked_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(booked_at) d, count(*) c')->groupBy('d')->pluck('c', 'd');
        $chart = collect(range(13, 0))->map(fn ($i) => ['d' => now()->subDays($i), 'c' => (int) ($daily[now()->subDays($i)->toDateString()] ?? 0)]);

        return view('portal.dashboard', [
            'kpi' => $kpi,
            'chart' => $chart,
            'recent' => (clone $base)->latest('booked_at')->take(8)->get(),
            'attention' => (clone $base)->whereIn('status', ['exception', 'out_for_delivery'])->latest('booked_at')->take(5)->get(),
            'byService' => (clone $base)->where('booked_at', '>=', $since)->selectRaw('service_code, count(*) c')->groupBy('service_code')->pluck('c', 'service_code'),
            'invoices' => Invoice::where('customer_id', $cid)->where('status', '!=', 'paid')->orderBy('due_date')->take(3)->get(),
        ]);
    }

    private function onTimeRate(int $cid, Carbon $since): ?float
    {
        $row = Shipment::where('customer_id', $cid)->where('status', 'delivered')->where('delivered_at', '>=', $since)
            ->selectRaw('count(*) total, sum(delivered_at <= expected_delivery_at) ontime')->first();

        return $row && $row->total ? round($row->ontime / $row->total * 100, 1) : null;
    }

    public function shipments(Request $request): View
    {
        $q = $this->mine()->latest('booked_at');
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('awb', 'like', "%$s%")->orWhere('lr_number', 'like', "%$s%")
                ->orWhere('consignee_name', 'like', "%$s%")->orWhere('destination_city', 'like', "%$s%")->orWhere('invoice_number', 'like', "%$s%"));
        }
        if ($status = $request->query('status')) {
            $status === 'active' ? $q->whereNotIn('status', ['delivered', 'rto']) : $q->where('status', $status);
        }
        if ($svc = $request->query('service')) {
            $q->where('service_code', $svc);
        }

        return view('portal.shipments.index', ['shipments' => $q->paginate(15)->withQueryString()]);
    }

    /** A pop-up card when asked by the portal's JavaScript, the same card on a full page otherwise. */
    private function card(string $partial, array $data, string $title, string $back): View
    {
        return request()->ajax()
            ? view($partial, $data)
            : view('portal.modal-page', $data + ['partial' => $partial, 'title' => $title, 'back' => $back, 'full' => true]);
    }

    public function shipment(Shipment $shipment): View
    {
        $this->own($shipment);
        $shipment->load(['events', 'vehicleType']);

        return $this->card('portal.modals.shipment', ['s' => $shipment], $shipment->awb, route('portal.shipments'));
    }

    public function editShipment(Shipment $shipment): View
    {
        $this->own($shipment);
        abort_unless($shipment->status === 'booked', 403, __('This shipment has been picked up and can no longer be edited.'));

        return $this->card('portal.modals.shipment-edit', ['s' => $shipment], $shipment->awb, route('portal.shipments.show', $shipment));
    }

    public function updateShipment(Request $request, Shipment $shipment): View|RedirectResponse
    {
        $this->own($shipment);
        abort_unless($shipment->status === 'booked', 403, __('This shipment has been picked up and can no longer be edited.'));
        $data = $request->validate([
            'consignee_name' => ['required', 'string', 'max:120'],
            'consignee_phone' => ['nullable', 'string', 'max:20'],
            'consignee_address' => ['nullable', 'string', 'max:255'],
            'pieces' => ['required', 'integer', 'min:1', 'max:9999'],
            'invoice_number' => ['nullable', 'string', 'max:40'],
            'eway_bill_no' => ['nullable', 'digits:12'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $shipment->update($data);
        ShipmentEvent::create(['shipment_id' => $shipment->id, 'status' => 'booked', 'location' => $shipment->origin_city,
            'description' => 'Booking details updated by customer', 'occurred_at' => now()]);
        $flash = __('Booking updated.');
        if (! $request->ajax()) {
            return redirect()->route('portal.shipments.show', $shipment)->with('flash', $flash);
        }

        return view('portal.modals.shipment', ['s' => $shipment->fresh(['events', 'vehicleType']), 'flash' => $flash]);
    }

    public function pod(Shipment $shipment): Response
    {
        $this->own($shipment);
        abort_unless($shipment->isDelivered(), 404);
        $shipment->load(['customer', 'events']);

        return Pdf::loadView('pdf.pod', ['s' => $shipment])->setPaper('a4')->download("POD-{$shipment->awb}.pdf");
    }

    public function book(): View
    {
        return view('portal.book', ['customer' => request()->user()->customer]);
    }

    public function storeBooking(Request $request, RateCalculator $rates, PincodeService $pincodes, Notifier $notifier, Connectors $connectors): RedirectResponse
    {
        $data = $request->validate([
            'service_code' => ['required', Rule::in(['ptl', 'express', 'cold-chain', 'ftl'])],
            'origin_pincode' => ['required', 'digits:6'],
            'destination_pincode' => ['required', 'digits:6'],
            'consignee_name' => ['required', 'string', 'max:120'],
            'consignee_phone' => ['required', 'string', 'max:20'],
            'consignee_address' => ['required', 'string', 'max:300'],
            'pieces' => ['required', 'integer', 'min:1', 'max:5000'],
            'actual_weight' => ['required', 'numeric', 'min:0.1', 'max:40000'],
            'declared_value' => ['required', 'integer', 'min:1', 'max:100000000'],
            'invoice_number' => ['required', 'string', 'max:40'],
            'eway_bill_no' => ['nullable', 'digits:12', Rule::requiredIf(fn () => (int) $request->input('declared_value') >= 50000)],
            'pickup_date' => ['required', 'date', 'after_or_equal:today'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ], ['eway_bill_no.required' => __('An e-way bill is required for consignments worth ₹50,000 or more.')]);

        $from = $pincodes->lookup($data['origin_pincode']);
        $to = $pincodes->lookup($data['destination_pincode']);
        $quote = $rates->quote(['origin' => $data['origin_pincode'], 'destination' => $data['destination_pincode'], 'service' => $data['service_code'],
            'weight' => $data['actual_weight'], 'pieces' => $data['pieces'], 'declared_value' => $data['declared_value']]);

        $shipment = DB::transaction(function () use ($data, $from, $to, $quote, $request) {
            $booked = now();
            $s = Shipment::create($data + [
                'awb' => Reference::awb(),
                'customer_id' => $this->customerId(),
                'status' => 'booked',
                'origin_city' => $from['city'], 'destination_city' => $to['city'],
                'consignor_name' => $request->user()->customer->company_name,
                'chargeable_weight' => $quote['chargeable_weight'] ?? $data['actual_weight'],
                'is_temperature_controlled' => $data['service_code'] === 'cold-chain',
                'temperature_range' => $data['service_code'] === 'cold-chain' ? '2–8 °C' : null,
                'eway_bill_valid_until' => ! empty($data['eway_bill_no']) ? $booked->copy()->addDays(max(1, (int) ceil($quote['distance_km'] / 200)))->endOfDay() : null,
                'booked_at' => $booked,
                'expected_delivery_at' => Carbon::parse($data['pickup_date'])->addDays((int) max(1, (int) preg_replace('/.*?(\d+)$/', '$1', (string) $quote['transit_days'])))->setTime(18, 0),
                'freight_amount' => $quote['total'],
                'booking_source' => 'portal',
            ]);
            ShipmentEvent::create(['shipment_id' => $s->id, 'status' => 'booked', 'location' => $from['city'], 'description' => 'Shipment booked via Portal; pickup scheduled for '.Carbon::parse($data['pickup_date'])->format('d M'), 'occurred_at' => $booked]);

            return $s;
        });

        $notifier->whatsapp($shipment->consignee_phone, 'shipment_booked', ['awb' => $shipment->awb, 'origin' => $shipment->origin_city, 'destination' => $shipment->destination_city, 'link' => route('track.short', $shipment->awb)], $shipment);
        $connectors->pushBooking($shipment);

        return redirect()->route('portal.shipments.show', $shipment)->with('flash', __('Booked! AWB :awb · estimated freight :amt', ['awb' => $shipment->awb, 'amt' => inr($shipment->freight_amount)]));
    }

    public function pickups(): View
    {
        return view('portal.pickups', ['pickups' => PickupRequest::where('customer_id', $this->customerId())->latest()->paginate(15)]);
    }

    public function invoices(PaymentGateway $gateway): View
    {
        $invoices = Invoice::where('customer_id', $this->customerId())->latest('issue_date')->paginate(15);

        return view('portal.invoices', [
            'invoices' => $invoices,
            'demo' => $gateway->isDemo(),
            'outstanding' => (int) Invoice::where('customer_id', $this->customerId())->where('status', '!=', 'paid')->sum('total'),
            'paidYtd' => (int) Payment::where('customer_id', $this->customerId())->where('status', 'paid')->where('paid_at', '>=', now()->startOfYear())->sum('amount'),
        ]);
    }

    public function invoice(Invoice $invoice): View
    {
        $this->own($invoice);
        $invoice->load('payments');

        return $this->card('portal.modals.invoice', ['inv' => $invoice], $invoice->number, route('portal.invoices'));
    }

    private function ownPickup(PickupRequest $pickup): void
    {
        abort_unless($pickup->customer_id === $this->customerId(), 404);
    }

    public function pickup(PickupRequest $pickup): View
    {
        $this->ownPickup($pickup);

        return $this->card('portal.modals.pickup', ['p' => $pickup], $pickup->reference, route('portal.pickups'));
    }

    private function pickupEditable(PickupRequest $p): bool
    {
        return in_array($p->status, ['requested', 'scheduled', 'confirmed'], true) && $p->pickup_date->gte(today());
    }

    public function editPickup(PickupRequest $pickup): View
    {
        $this->ownPickup($pickup);
        abort_unless($this->pickupEditable($pickup), 403, __('This pickup can no longer be changed.'));

        return $this->card('portal.modals.pickup-edit', ['p' => $pickup], $pickup->reference, route('portal.pickups.show', $pickup));
    }

    public function updatePickup(Request $request, PickupRequest $pickup): View|RedirectResponse
    {
        $this->ownPickup($pickup);
        abort_unless($this->pickupEditable($pickup), 403, __('This pickup can no longer be changed.'));
        $data = $request->validate([
            'pickup_date' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.today()->addDays(30)->toDateString()],
            'slot' => ['required', Rule::in(['09-12', '12-15', '15-18'])],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'pieces' => ['required', 'integer', 'min:1', 'max:9999'],
            'weight' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);
        $pickup->update($data);
        $flash = __('Pickup updated. Our team has been told.');
        if (! $request->ajax()) {
            return redirect()->route('portal.pickups')->with('flash', $flash);
        }

        return view('portal.modals.pickup', ['p' => $pickup->fresh(), 'flash' => $flash]);
    }

    public function lane(Request $request): View
    {
        [$from, $to] = $this->period($request);
        $o = (string) $request->query('o');
        $d = (string) $request->query('d');
        $rows = $this->mine()->whereBetween('booked_at', [$from, $to])->where('origin_city', $o)->where('destination_city', $d)->latest('booked_at')->limit(100)->get();

        return $this->card('portal.modals.lane', compact('rows', 'from', 'to', 'o', 'd'), "$o → $d", route('portal.reports'));
    }

    public function invoicePdf(Invoice $invoice): Response
    {
        $this->own($invoice);
        $invoice->load('customer');

        return Pdf::loadView('pdf.invoice', ['inv' => $invoice])->setPaper('a4')->download(str_replace('/', '-', $invoice->number).'.pdf');
    }

    public function pay(Invoice $invoice, PaymentGateway $gateway): JsonResponse
    {
        $this->own($invoice);
        try {
            $payment = $gateway->start($invoice);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        $user = request()->user();

        return response()->json([
            'gateway' => $payment->gateway,
            'key' => config('baaz.integrations.razorpay.key_id'),
            'order_id' => $payment->order_id,
            'amount' => $payment->amount,
            'invoice' => $invoice->number,
            'confirm_url' => route('portal.payments.confirm', $payment),
            'prefill' => ['name' => $user->name, 'email' => $user->email, 'contact' => $user->phone],
        ]);
    }

    public function confirmPayment(Request $request, Payment $payment, PaymentGateway $gateway): JsonResponse
    {
        $this->own($payment);
        try {
            $payment = $gateway->confirm($payment, $request->only(['method', 'razorpay_payment_id', 'razorpay_order_id', 'razorpay_signature']));
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['status' => $payment->status, 'payment_id' => $payment->payment_id, 'amount' => $payment->amount]);
    }

    public function ewayBills(Request $request): View
    {
        $q = $this->mine()->whereNotNull('eway_bill_no')->latest('booked_at');
        if ($request->query('filter') === 'expiring') {
            $q->whereNotIn('status', ['delivered'])->where('eway_bill_valid_until', '<=', now()->addDay());
        }

        return view('portal.eway', [
            'shipments' => $q->paginate(15)->withQueryString(),
            'expiring' => $this->mine()->whereNotNull('eway_bill_no')->where('status', '!=', 'delivered')->where('eway_bill_valid_until', '<=', now()->addDay())->count(),
        ]);
    }

    public function reports(Request $request): View
    {
        [$from, $to] = $this->period($request);
        $base = $this->mine()->whereBetween('booked_at', [$from, $to]);

        $lanes = (clone $base)->selectRaw("origin_city, destination_city, count(*) c, sum(freight_amount) amt,
                sum(status = 'delivered') delivered, sum(status = 'delivered' and delivered_at <= expected_delivery_at) ontime")
            ->groupBy('origin_city', 'destination_city')->orderByDesc('c')->take(10)->get();
        $services = (clone $base)->selectRaw('service_code, count(*) c, sum(freight_amount) amt, sum(chargeable_weight) kg')->groupBy('service_code')->get();

        return view('portal.reports', [
            'from' => $from, 'to' => $to, 'lanes' => $lanes, 'services' => $services,
            'totals' => [
                'shipments' => (clone $base)->count(),
                'freight' => (int) (clone $base)->sum('freight_amount'),
                'weight' => (float) (clone $base)->sum('chargeable_weight'),
                'ontime' => $this->onTimeRate($this->customerId(), $from),
            ],
        ]);
    }

    /** MIS export: XLSX (default) or CSV of every shipment in the period. */
    public function export(Request $request): Response
    {
        [$from, $to] = $this->period($request);
        $rows = $this->mine()->whereBetween('booked_at', [$from, $to])->orderBy('booked_at')->get();
        $head = ['AWB', 'LR', 'Service', 'Status', 'Booked', 'Origin', 'Origin PIN', 'Destination', 'Dest PIN', 'Consignee', 'Pieces',
            'Actual kg', 'Chargeable kg', 'Declared ₹', 'Invoice', 'E-way bill', 'Expected', 'Delivered', 'On time', 'Freight ₹'];
        $line = fn (Shipment $s) => [$s->awb, $s->lr_number, $s->serviceLabel(), $s->statusLabel(), $s->booked_at->format('Y-m-d H:i'),
            $s->origin_city, $s->origin_pincode, $s->destination_city, $s->destination_pincode, $s->consignee_name, $s->pieces,
            $s->actual_weight, $s->chargeable_weight, $s->declared_value, $s->invoice_number, $s->eway_bill_no,
            optional($s->expected_delivery_at)->format('Y-m-d'), optional($s->delivered_at)->format('Y-m-d H:i'),
            $s->delivered_at ? ($s->delivered_at <= $s->expected_delivery_at ? 'Yes' : 'No') : '', $s->freight_amount];
        $name = 'BAAZ-MIS-'.$from->format('Ymd').'-'.$to->format('Ymd');

        if ($request->query('format') === 'csv') {
            return response()->streamDownload(function () use ($rows, $head, $line) {
                $out = fopen('php://output', 'w');
                fputcsv($out, $head);
                foreach ($rows as $s) {
                    fputcsv($out, $line($s));
                }
                fclose($out);
            }, "$name.csv", ['Content-Type' => 'text/csv']);
        }

        $path = storage_path('app/private/'.uniqid('mis_').'.xlsx');
        @mkdir(dirname($path), 0775, true);
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($head));
        foreach ($rows as $s) {
            $writer->addRow(Row::fromValues($line($s)));
        }
        $writer->close();

        return response()->download($path, "$name.xlsx")->deleteFileAfterSend();
    }

    private function period(Request $request): array
    {
        $from = rescue(fn () => Carbon::parse($request->query('from')), now()->subDays(29), false)->startOfDay();
        $to = rescue(fn () => Carbon::parse($request->query('to')), now(), false)->endOfDay();
        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    public function apiKeys(Request $request): View
    {
        return view('portal.api', ['tokens' => $request->user()->tokens()->latest()->get()]);
    }

    public function createKey(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:60']]);
        abort_if($request->user()->tokens()->count() >= 10, 422, 'Maximum 10 keys.');
        $token = $request->user()->createToken($data['name'], ['shipments:read', 'shipments:write']);

        return back()->with('new_token', $token->plainTextToken)->with('flash', __('API key created. Copy it now: it will not be shown again.'));
    }

    public function revokeKey(Request $request, int $token): RedirectResponse
    {
        $request->user()->tokens()->whereKey($token)->delete();

        return back()->with('flash', __('API key revoked.'));
    }

    public function locale(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', Rule::in(array_keys(config('baaz.locales')))]]);
        $request->user()->update(['locale' => $data['locale']]);

        return back();
    }
}
