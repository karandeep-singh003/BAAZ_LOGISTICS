<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Models\VehicleType;
use App\Services\ConsentRecorder;
use App\Services\Notifier;
use App\Services\PincodeService;
use App\Services\RateCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

/** Tracking, instant quote and the JSON helpers behind them. */
class ToolsController extends Controller
{
    public const MAX_TRACK = 25;

    public function track(Request $request): View
    {
        $numbers = collect(preg_split('/[\s,;]+/', (string) $request->query('numbers'), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($n) => Str::upper(Str::limit(trim($n), 20, '')))->unique()->take(self::MAX_TRACK)->values();

        $found = $numbers->isEmpty() ? collect() : Shipment::with('events')
            ->whereIn('awb', $numbers)->orWhereIn('lr_number', $numbers)->get();

        $results = $numbers->map(fn ($n) => [
            'number' => $n,
            'shipment' => $found->first(fn ($s) => $s->awb === $n || $s->lr_number === $n),
        ]);

        return view('tools.track', [
            'numbers' => $numbers,
            'results' => $results,
            'sample' => Shipment::whereIn('status', ['in_transit', 'out_for_delivery', 'delivered'])->latest('booked_at')->take(3)->pluck('awb'),
        ]);
    }

    /** The page a client's customer opens from an SMS / WhatsApp link: one shipment, nothing else. */
    public function shortTrack(Request $request, string $awb): View
    {
        $lang = $request->query('lang');
        if (in_array($lang, array_keys(config('baaz.locales')), true)) {
            app()->setLocale($lang);
        }
        $number = Str::upper($awb);
        $shipment = Shipment::with('events')->where('awb', $number)->orWhere('lr_number', $number)->first();

        return view('tools.tracking-page', ['number' => $number, 's' => $shipment]);
    }

    /** Opt in to WhatsApp / SMS updates for one shipment (placeholder channel until the API is live). */
    public function subscribe(Request $request, Notifier $notifier, ConsentRecorder $consents): RedirectResponse
    {
        $data = $request->validate([
            'awb' => ['required', 'string', 'exists:shipments,awb'],
            'phone' => ['required', 'string', 'regex:/^(\+91[\s-]?)?[6-9]\d{4}[\s-]?\d{5}$/'],
            'consent' => ['accepted'],
        ], ['phone.regex' => __('Please enter a valid Indian mobile number.')]);

        $shipment = Shipment::where('awb', $data['awb'])->firstOrFail();
        $consents->record($request, 'whatsapp_updates', null, $data['phone']);
        $notifier->whatsapp($data['phone'], 'shipment_booked', [
            'awb' => $shipment->awb, 'origin' => $shipment->origin_city, 'destination' => $shipment->destination_city,
            'link' => route('track.short', $shipment->awb),
        ], $shipment);

        return back()->with('flash', __('Done! You will get updates for :awb on WhatsApp.', ['awb' => $shipment->awb]));
    }

    public function quote(): View
    {
        return view('tools.quote', [
            'vehicles' => VehicleType::where('is_active', true)->where('is_ev', false)->orderBy('sort')->get(),
            'zones' => config('baaz.rates.zones'),
        ]);
    }

    public function pincode(string $pin, PincodeService $pincodes): JsonResponse
    {
        $r = $pincodes->lookup($pin);

        return $r ? response()->json($r) : response()->json(['message' => __('Not a valid Indian pincode')], 404);
    }

    public function calculate(Request $request, RateCalculator $rates): JsonResponse
    {
        $data = $request->validate([
            'origin' => ['required', 'digits:6'],
            'destination' => ['required', 'digits:6'],
            'service' => ['required', 'in:ptl,express,ftl,cold-chain'],
            'weight' => ['required_unless:service,ftl', 'nullable', 'numeric', 'min:0.1', 'max:40000'],
            'pieces' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'length' => ['nullable', 'numeric', 'min:1', 'max:1500'],
            'width' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'height' => ['nullable', 'numeric', 'min:1', 'max:500'],
            'declared_value' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'vehicle_type' => ['nullable', 'string', 'exists:vehicle_types,code'],
        ]);

        try {
            return response()->json($rates->quote($data));
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
