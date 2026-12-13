<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Services\Integrations\Connectors;
use App\Services\PincodeService;
use App\Services\RateCalculator;
use App\Support\Reference;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * REST API v1. Public endpoints return only non-personal tracking data; authenticated endpoints
 * (Sanctum bearer token from Portal → API keys) are scoped to the token owner's customer account.
 */
class ShipmentApiController extends Controller
{
    private function publicView(Shipment $s): array
    {
        return [
            'awb' => $s->awb,
            'lr_number' => $s->lr_number,
            'service' => $s->service_code,
            'status' => $s->status,
            'status_label' => $s->statusLabel(),
            'origin' => ['city' => $s->origin_city, 'pincode' => $s->origin_pincode],
            'destination' => ['city' => $s->destination_city, 'pincode' => $s->destination_pincode],
            'pieces' => $s->pieces,
            'booked_at' => $s->booked_at?->toIso8601String(),
            'expected_delivery_at' => $s->expected_delivery_at?->toIso8601String(),
            'delivered_at' => $s->delivered_at?->toIso8601String(),
            'events' => $s->events->map(fn ($e) => [
                'status' => $e->status, 'location' => $e->location, 'description' => $e->description, 'at' => $e->occurred_at->toIso8601String(),
            ])->values(),
        ];
    }

    private function privateView(Shipment $s): array
    {
        return $this->publicView($s) + [
            'consignee' => ['name' => $s->consignee_name, 'phone' => $s->consignee_phone, 'address' => $s->consignee_address],
            'weight' => ['actual_kg' => $s->actual_weight, 'chargeable_kg' => $s->chargeable_weight],
            'declared_value' => $s->declared_value,
            'invoice_number' => $s->invoice_number,
            'eway_bill' => ['number' => $s->eway_bill_no, 'valid_until' => $s->eway_bill_valid_until?->toIso8601String()],
            'freight_amount' => $s->freight_amount,
            'pod_url' => $s->isDelivered() ? route('portal.shipments.pod', $s) : null,
        ];
    }

    public function track(string $awb): JsonResponse
    {
        $s = Shipment::with('events')->where('awb', strtoupper($awb))->orWhere('lr_number', strtoupper($awb))->first();

        return $s ? response()->json(['data' => $this->publicView($s)]) : response()->json(['message' => 'Shipment not found'], 404);
    }

    public function trackMany(Request $request): JsonResponse
    {
        $data = $request->validate(['numbers' => ['required', 'array', 'min:1', 'max:25'], 'numbers.*' => ['string', 'max:20']]);
        $numbers = array_map('strtoupper', $data['numbers']);
        $found = Shipment::with('events')->whereIn('awb', $numbers)->orWhereIn('lr_number', $numbers)->get();

        return response()->json(['data' => collect($numbers)->map(function ($n) use ($found) {
            $s = $found->first(fn ($x) => $x->awb === $n || $x->lr_number === $n);

            return $s ? $this->publicView($s) : ['awb' => $n, 'status' => 'not_found'];
        })->values()]);
    }

    public function pincode(string $pin, PincodeService $pincodes): JsonResponse
    {
        $r = $pincodes->lookup($pin);

        return $r ? response()->json(['data' => $r]) : response()->json(['message' => 'Invalid pincode'], 404);
    }

    public function rates(Request $request, RateCalculator $rates): JsonResponse
    {
        $data = $request->validate([
            'origin' => ['required', 'digits:6'], 'destination' => ['required', 'digits:6'],
            'service' => ['required', 'in:ptl,express,ftl,cold-chain'],
            'weight' => ['required_unless:service,ftl', 'nullable', 'numeric', 'min:0.1', 'max:40000'],
            'pieces' => ['nullable', 'integer', 'min:1'], 'length' => ['nullable', 'numeric'], 'width' => ['nullable', 'numeric'], 'height' => ['nullable', 'numeric'],
            'declared_value' => ['nullable', 'numeric', 'min:0'], 'vehicle_type' => ['nullable', 'string'],
        ]);
        try {
            return response()->json(['data' => $rates->quote($data)]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->isCustomer(), 403, 'API keys belong to customer accounts.');
        $q = Shipment::with('events')->where('customer_id', $request->user()->customer_id)->latest('booked_at');
        if ($status = $request->query('status')) {
            $q->where('status', $status);
        }
        if ($since = $request->query('updated_since')) {
            $q->where('updated_at', '>=', Carbon::parse($since));
        }
        $page = $q->paginate(min(100, (int) $request->query('per_page', 25)));

        return response()->json([
            'data' => collect($page->items())->map(fn ($s) => $this->privateView($s)),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function show(Request $request, string $awb): JsonResponse
    {
        abort_unless($request->user()->isCustomer(), 403, 'API keys belong to customer accounts.');
        $s = Shipment::with('events')->where('customer_id', $request->user()->customer_id)->where('awb', strtoupper($awb))->first();

        return $s ? response()->json(['data' => $this->privateView($s)]) : response()->json(['message' => 'Shipment not found'], 404);
    }

    public function store(Request $request, RateCalculator $rates, PincodeService $pincodes, Connectors $connectors): JsonResponse
    {
        abort_unless($request->user()->isCustomer() && $request->user()->tokenCan('shipments:write'), 403, 'This key cannot create shipments.');

        $data = $request->validate([
            'service' => ['required', Rule::in(['ptl', 'express', 'cold-chain', 'ftl'])],
            'origin_pincode' => ['required', 'digits:6'], 'destination_pincode' => ['required', 'digits:6'],
            'consignee.name' => ['required', 'string', 'max:120'], 'consignee.phone' => ['required', 'string', 'max:20'], 'consignee.address' => ['required', 'string', 'max:300'],
            'pieces' => ['required', 'integer', 'min:1'], 'weight_kg' => ['required', 'numeric', 'min:0.1', 'max:40000'],
            'declared_value' => ['required', 'integer', 'min:1'], 'invoice_number' => ['required', 'string', 'max:40'],
            'eway_bill_no' => ['nullable', 'digits:12'], 'reference' => ['nullable', 'string', 'max:40'],
        ]);
        if ($data['declared_value'] >= 50000 && empty($data['eway_bill_no'])) {
            return response()->json(['message' => 'eway_bill_no is required for declared_value ≥ 50000', 'errors' => ['eway_bill_no' => ['required']]], 422);
        }

        $from = $pincodes->lookup($data['origin_pincode']);
        $to = $pincodes->lookup($data['destination_pincode']);
        $q = $rates->quote(['origin' => $data['origin_pincode'], 'destination' => $data['destination_pincode'], 'service' => $data['service'],
            'weight' => $data['weight_kg'], 'pieces' => $data['pieces'], 'declared_value' => $data['declared_value']]);

        $s = DB::transaction(function () use ($data, $from, $to, $q, $request) {
            $s = Shipment::create([
                'awb' => Reference::awb(), 'customer_id' => $request->user()->customer_id, 'service_code' => $data['service'], 'status' => 'booked',
                'origin_pincode' => $data['origin_pincode'], 'origin_city' => $from['city'],
                'destination_pincode' => $data['destination_pincode'], 'destination_city' => $to['city'],
                'consignor_name' => $request->user()->customer->company_name,
                'consignee_name' => $data['consignee']['name'], 'consignee_phone' => $data['consignee']['phone'], 'consignee_address' => $data['consignee']['address'],
                'pieces' => $data['pieces'], 'actual_weight' => $data['weight_kg'], 'chargeable_weight' => $q['chargeable_weight'] ?? $data['weight_kg'],
                'declared_value' => $data['declared_value'], 'invoice_number' => $data['invoice_number'], 'eway_bill_no' => $data['eway_bill_no'] ?? null,
                'booked_at' => now(), 'expected_delivery_at' => now()->addDays((int) preg_replace('/.*?(\d+)$/', '$1', (string) $q['transit_days']))->setTime(18, 0),
                'freight_amount' => $q['total'], 'booking_source' => 'api', 'remarks' => $data['reference'] ?? null,
            ]);
            ShipmentEvent::create(['shipment_id' => $s->id, 'status' => 'booked', 'location' => $from['city'], 'description' => 'Shipment booked via API', 'occurred_at' => now()]);

            return $s->load('events');
        });
        $connectors->pushBooking($s);

        return response()->json(['data' => $this->privateView($s)], 201);
    }
}
