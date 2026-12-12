<?php

namespace App\Services;

use App\Models\VehicleType;
use App\Support\IndiaPostal;
use InvalidArgumentException;

/**
 * Instant quote engine.
 *  - PTL / Express / Cold chain: zone rate × chargeable weight + docket, fuel, FOV, ODA, GST.
 *  - FTL: road distance × vehicle rate per km + tolls, GST.
 * Every figure is returned as a line item so the customer sees exactly how the price is built.
 */
class RateCalculator
{
    public function __construct(private PincodeService $pincodes) {}

    /**
     * @param  array{origin:string, destination:string, service:string, weight?:float, pieces?:int,
     *               length?:float, width?:float, height?:float, declared_value?:float, vehicle_type?:string}  $in
     */
    public function quote(array $in): array
    {
        $from = $this->pincodes->lookup($in['origin'] ?? '');
        $to = $this->pincodes->lookup($in['destination'] ?? '');
        if (! $from || ! $to) {
            throw new InvalidArgumentException(__('Please enter valid 6-digit Indian pincodes.'));
        }

        $service = $in['service'] ?? 'ptl';
        $distance = $this->roadKm($from, $to);
        $zone = $this->zone($from, $to);

        $result = $service === 'ftl'
            ? $this->ftl($in, $distance)
            : $this->parcel($in, $service, $zone, $from, $to);

        return $result + [
            'service' => $service,
            'origin' => $from,
            'destination' => $to,
            'distance_km' => (int) round($distance),
            'zone' => $zone,
            'zone_label' => __(config("baaz.rates.zones.$zone.0")),
            'valid_until' => now()->addDays(7)->toDateString(),
        ];
    }

    public function zone(array $from, array $to): string
    {
        return match (true) {
            $from['special'] || $to['special'] => 'E',
            $from['city'] === $to['city'] && $from['known'] && $to['known'] => 'A',
            IndiaPostal::isMetro($from['city']) && IndiaPostal::isMetro($to['city']) => 'C',
            $from['region'] === $to['region'] => 'B',
            default => 'D',
        };
    }

    public function roadKm(array $from, array $to): float
    {
        $km = IndiaPostal::distanceKm($from['lat'], $from['lng'], $to['lat'], $to['lng']);

        return max(12, $km * config('baaz.rates.ftl.road_factor'));
    }

    private function parcel(array $in, string $service, string $zone, array $from, array $to): array
    {
        $r = config('baaz.rates');
        $pieces = max(1, (int) ($in['pieces'] ?? 1));
        $actual = max(0.1, (float) ($in['weight'] ?? 0));

        $volumetric = 0.0;
        if (! empty($in['length']) && ! empty($in['width']) && ! empty($in['height'])) {
            $divisor = $r['volumetric_divisor'][$service] ?? 4500;
            $volumetric = round(($in['length'] * $in['width'] * $in['height'] * $pieces) / $divisor, 2);
        }

        $minimum = $r['minimum_weight'][$service] ?? 1;
        $chargeable = max($actual, $volumetric, $minimum);
        $chargeable = $service === 'express' ? ceil($chargeable * 2) / 2 : ceil($chargeable);

        [$label, $ptlRate, $expRate, $ptlTat, $expTat] = $r['zones'][$zone];
        $perKg = $service === 'express' ? $expRate : $ptlRate;
        if ($service === 'cold-chain') {
            $perKg = round($ptlRate * $r['cold_chain_multiplier'], 2);
        }

        $lines = [];
        $base = round($chargeable * $perKg);
        $lines[] = ['label' => __('Freight').' ('.$chargeable.' kg × ₹'.number_format($perKg, 2).')', 'amount' => $base];
        $lines[] = ['label' => __('Docket charge'), 'amount' => $r['docket_charge']];
        $fuel = round($base * $r['fuel_surcharge_percent'] / 100);
        $lines[] = ['label' => __('Fuel surcharge').' ('.$r['fuel_surcharge_percent'].'%)', 'amount' => $fuel];

        $declared = (float) ($in['declared_value'] ?? 0);
        if ($declared > 0) {
            $lines[] = ['label' => __('FOV / carrier risk').' ('.$r['fov_percent'].'%)', 'amount' => max($r['fov_minimum'], round($declared * $r['fov_percent'] / 100))];
        }
        if ($to['oda'] || $from['oda']) {
            $lines[] = ['label' => __('ODA charge (remote location)'), 'amount' => $r['oda_charge']];
        }

        $tat = $service === 'express' ? $expTat : $ptlTat;
        if ($service === 'cold-chain') {
            $tat = $ptlTat;
        }

        return $this->withTax($lines) + [
            'actual_weight' => $actual,
            'volumetric_weight' => $volumetric,
            'chargeable_weight' => $chargeable,
            'transit_days' => $tat,
        ];
    }

    private function ftl(array $in, float $distance): array
    {
        $vehicle = VehicleType::where('code', $in['vehicle_type'] ?? '')->where('is_active', true)->first()
            ?? VehicleType::where('code', '32ft-mxl')->first()
            ?? VehicleType::query()->orderBy('sort')->first();
        if (! $vehicle) {
            throw new InvalidArgumentException('No vehicle types configured.');
        }

        $f = config('baaz.rates.ftl');
        $km = (int) round($distance);
        $freight = max($vehicle->min_charge, round($km * $vehicle->rate_per_km));
        $lines = [
            ['label' => __('Freight').' ('.$vehicle->getTranslation('name', app()->getLocale()).', '.number_format($km).' km × ₹'.number_format($vehicle->rate_per_km, 0).')', 'amount' => $freight],
            ['label' => __('Estimated tolls'), 'amount' => round($km * $f['toll_per_km'])],
        ];
        $days = max(1, (int) ceil(($km / $f['km_per_day']) + ($f['loading_hours'] / 24)));

        return $this->withTax($lines) + [
            'vehicle' => [
                'code' => $vehicle->code,
                'name' => $vehicle->getTranslation('name', app()->getLocale()),
                'capacity_tonnes' => $vehicle->capacity_tonnes,
            ],
            'transit_days' => $days === 1 ? '1' : ($days.'–'.($days + 1)),
            'chargeable_weight' => null,
        ];
    }

    private function withTax(array $lines): array
    {
        $subtotal = array_sum(array_column($lines, 'amount'));
        $gst = round($subtotal * config('baaz.rates.gst_percent') / 100);

        return [
            'lines' => $lines,
            'subtotal' => $subtotal,
            'gst' => $gst,
            'total' => $subtotal + $gst,
        ];
    }
}
