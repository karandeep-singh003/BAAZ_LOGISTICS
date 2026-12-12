<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Industry;
use App\Models\Invoice;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\PickupRequest;
use App\Models\Pincode;
use App\Models\Shipment;
use App\Models\ShipmentEvent;
use App\Models\User;
use App\Models\VehicleType;
use App\Services\RateCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Demo customers, portal users, ~260 shipments with full tracking history, invoices and payments. */
class OperationsSeeder extends Seeder
{
    private array $pins = [];

    public function run(RateCalculator $rates): void
    {
        mt_srand(20261212);
        $now = Carbon::now();
        $ind = Industry::pluck('id', 'slug');

        $customers = [
            // code, company, gstin, industry, contact, email, phone, address, city, state, pin, origin city, lanes, services, shipments
            ['BZC00001', 'Arogya Lifesciences Pvt Ltd', '04ABCDE1001F1Z2', 'pharma-healthcare', 'Neeraj Malhotra', 'logistics@arogyalife.co.in', '+91 98140 11001', 'Plot 14, Industrial Area Phase I, Chandigarh', 'Chandigarh', 'Chandigarh', '160002', 'Chandigarh',
                ['Hyderabad', 'Chennai', 'Mumbai', 'Kolkata', 'Lucknow', 'Bengaluru', 'Guwahati', 'Delhi'], ['cold-chain', 'cold-chain', 'ptl', 'express'], 70],
            ['BZC00002', 'Kisan Fresh Foods Ltd', '03ABCDE1002F1Z1', 'fmcg', 'Gagandeep Arora', 'dispatch@kisanfresh.co.in', '+91 98150 22002', 'Focal Point Phase VI, Ludhiana', 'Ludhiana', 'Punjab', '141010', 'Ludhiana',
                ['Delhi', 'Jaipur', 'Lucknow', 'Ahmedabad', 'Mumbai', 'Kolkata', 'Dehradun'], ['ftl', 'ptl', 'ptl'], 45],
            ['BZC00003', 'Cartwheel Commerce Pvt Ltd', '27ABCDE1003F1Z0', 'e-commerce', 'Sneha Iyer', 'ops@cartwheelcommerce.in', '+91 98200 33003', 'BAAZ Logistics Park, Vahuli, Bhiwandi', 'Bhiwandi', 'Maharashtra', '421302', 'Bhiwandi',
                ['Bengaluru', 'Delhi', 'Hyderabad', 'Chennai', 'Pune', 'Kolkata', 'Ahmedabad'], ['ptl', 'express', 'express'], 55],
            ['BZC00004', 'Torqline Auto Components Ltd', '06ABCDE1004F1Z9', 'automotive', 'Rakesh Yadav', 'scm@torqline.co.in', '+91 98110 44004', 'Plot 31, Sector 5, IMT Manesar', 'Manesar', 'Haryana', '122050', 'Manesar',
                ['Pune', 'Chennai', 'Hosur', 'Ahmedabad', 'Indore'], ['ftl'], 35],
            ['BZC00005', 'Nirmal Homecare Products', '24ABCDE1005F1Z8', 'fmcg', 'Bhavesh Thakkar', 'logistics@nirmalhomecare.in', '+91 98250 55005', 'Survey 220, Changodar, Ahmedabad', 'Ahmedabad', 'Gujarat', '382213', 'Ahmedabad',
                ['Mumbai', 'Jaipur', 'Indore', 'Surat', 'Delhi', 'Pune'], ['ftl', 'ptl'], 30],
            ['BZC00006', 'Medivia Hospitals Ltd', '06ABCDE1006F1Z7', 'pharma-healthcare', 'Dr. Kavita Rao', 'supplychain@medivia.in', '+91 98990 66006', 'Medivia Central Pharmacy, Sector 44, Gurugram', 'Gurugram', 'Haryana', '122001', 'Gurugram',
                ['Delhi', 'Noida', 'Faridabad', 'Jaipur', 'Chandigarh', 'Lucknow'], ['express', 'express', 'cold-chain'], 25],
        ];

        $vehicles = VehicleType::pluck('id', 'code');
        $hubs = Branch::whereIn('type', ['hub', 'hq'])->get(['city', 'lat', 'lng'])->all();

        foreach ($customers as [$code, $company, $gstin, $industry, $contact, $email, $phone, $addr, $city, $state, $pin, $origin, $lanes, $services, $n]) {
            $customer = Customer::updateOrCreate(['code' => $code], [
                'company_name' => $company, 'gstin' => $gstin, 'industry_id' => $ind[$industry] ?? null,
                'contact_name' => $contact, 'email' => $email, 'phone' => $phone, 'billing_address' => $addr,
                'city' => $city, 'state' => $state, 'pincode' => $pin, 'credit_days' => 30, 'credit_limit' => 2500000,
                'account_manager' => ['Aditi Kulkarni', 'Karthik Rao', 'Neha Bhatia'][mt_rand(0, 2)], 'status' => 'active',
            ]);

            User::updateOrCreate(['email' => $email], [
                'name' => $contact, 'password' => 'Demo@2026', 'role' => 'customer', 'customer_id' => $customer->id,
                'phone' => $phone, 'locale' => 'en', 'is_active' => true, 'email_verified_at' => $now,
            ]);

            for ($i = 0; $i < $n; $i++) {
                $service = $services[mt_rand(0, count($services) - 1)];
                $dest = $lanes[mt_rand(0, count($lanes) - 1)];
                $daysAgo = (int) floor(pow(mt_rand(0, 1000) / 1000, 1.6) * 75); // more recent shipments than old
                $booked = $now->copy()->subDays($daysAgo)->setTime(mt_rand(9, 18), [0, 15, 30, 45][mt_rand(0, 3)]);
                $this->makeShipment($rates, $customer, $service, $origin, $dest, $booked, $vehicles, $hubs, $company);
            }
        }

        // the portal demo login (shown on the login page)
        User::updateOrCreate(['email' => 'demo@baazlogistics.in'], [
            'name' => 'Demo Client (Arogya Lifesciences)', 'password' => 'Demo@2026', 'role' => 'customer',
            'customer_id' => Customer::where('code', 'BZC00001')->value('id'), 'phone' => '+91 98140 11001',
            'locale' => 'en', 'is_active' => true, 'email_verified_at' => $now,
        ]);

        $this->invoices($now);
        $this->pickups($now);
    }

    private function pin(string $city): ?Pincode
    {
        $this->pins[$city] ??= Pincode::where('city', $city)->where('is_oda', false)->get()->all();
        $list = $this->pins[$city];

        return $list ? $list[mt_rand(0, count($list) - 1)] : null;
    }

    private function makeShipment(RateCalculator $rates, Customer $customer, string $service, string $originCity, string $destCity, Carbon $booked, $vehicles, array $hubs, string $company): void
    {
        $from = $this->pin($originCity);
        $to = $this->pin($destCity);
        if (! $from || ! $to) {
            return;
        }

        $weight = match ($service) {
            'ftl' => mt_rand(6000, 15000),
            'express' => mt_rand(2, 120) + mt_rand(0, 9) / 10,
            'cold-chain' => mt_rand(80, 1800),
            default => mt_rand(40, 2200),
        };
        $vehicleCode = $service === 'ftl' ? ($weight > 9000 ? '32ft-mxl' : '22ft') : null;
        $declared = (int) round($weight * mt_rand(180, 2600), -3);

        $q = $rates->quote([
            'origin' => $from->pincode, 'destination' => $to->pincode, 'service' => $service === 'warehousing' ? 'ptl' : $service,
            'weight' => $weight, 'pieces' => max(1, (int) ($weight / 25)), 'declared_value' => $declared, 'vehicle_type' => $vehicleCode ?? '',
        ]);
        preg_match_all('/\d+/', (string) $q['transit_days'], $m);
        $days = max(1, (int) max($m[0] ?: [1]));

        $pickup = $booked->copy()->addHours(mt_rand(3, 9));
        $eta = $pickup->copy()->addDays($days)->setTime(18, 0);
        $now = Carbon::now();

        // where is it now?
        $elapsed = $now->diffInHours($pickup, true) * ($now->greaterThan($pickup) ? 1 : -1);
        $total = max(24, $pickup->diffInHours($eta, true));
        $exception = mt_rand(1, 100) <= 5;
        $progress = $elapsed <= 0 ? 0 : min(1.2, $elapsed / $total);
        $status = match (true) {
            $now->lessThan($booked->copy()->addHours(2)) => 'booked',
            $progress <= 0 => 'booked',
            $progress < 0.15 => 'picked_up',
            $progress < 0.7 => $exception ? 'exception' : 'in_transit',
            $progress < 0.88 => 'at_hub',
            $progress < 1.0 => 'out_for_delivery',
            default => 'delivered',
        };
        $delivered = $status === 'delivered' ? $eta->copy()->subHours(mt_rand(-2, 30)) : null;
        if ($delivered && $delivered->greaterThan($now)) {
            $delivered = $now->copy()->subHours(mt_rand(1, 10));
        }

        $consignees = ['Ramesh Kumar', 'Sunita Verma', 'Imran Shaikh', 'Prakash Nair', 'Harpreet Kaur', 'Arjun Reddy', 'Meena Joshi', 'Sanjay Gupta', 'Fatima Begum', 'Vivek Pillai', 'Rohini Das', 'Abdul Rahman'];
        $receiver = $consignees[mt_rand(0, count($consignees) - 1)];
        $temp = $service === 'cold-chain' ? (mt_rand(0, 3) ? '2–8 °C' : '15–25 °C') : null;

        $shipment = Shipment::create([
            'awb' => \App\Support\Reference::awb(),
            'lr_number' => $service === 'ftl' ? 'LR'.$booked->format('ym').str_pad((string) mt_rand(1, 99999), 5, '0', STR_PAD_LEFT).mt_rand(1, 9) : null,
            'customer_id' => $customer->id,
            'service_code' => $service,
            'status' => $status,
            'origin_pincode' => $from->pincode, 'origin_city' => $from->city,
            'destination_pincode' => $to->pincode, 'destination_city' => $to->city,
            'consignor_name' => $customer->company_name,
            'consignee_name' => $receiver.($service === 'ftl' ? ' (Depot)' : ''),
            'consignee_phone' => '+91 9'.mt_rand(100000000, 999999999),
            'consignee_address' => $to->locality.', '.$to->city.', '.$to->state.' '.$to->pincode,
            'pieces' => $service === 'ftl' ? mt_rand(180, 640) : max(1, (int) ($weight / 25)),
            'actual_weight' => $weight,
            'chargeable_weight' => $q['chargeable_weight'] ?? $weight,
            'declared_value' => $declared,
            'invoice_number' => 'INV/'.$booked->format('y').'/'.mt_rand(10000, 99999),
            'eway_bill_no' => $declared >= 50000 ? (string) mt_rand(331000000000, 391999999999) : null,
            'eway_bill_valid_until' => $declared >= 50000 ? $booked->copy()->addDays(max(1, (int) ceil($q['distance_km'] / 200)))->endOfDay() : null,
            'vehicle_number' => $service === 'ftl' ? ['HR55', 'HR38', 'PB10', 'MH04', 'GJ01', 'DL1L'][mt_rand(0, 5)].chr(65 + mt_rand(0, 25)).chr(65 + mt_rand(0, 25)).mt_rand(1000, 9999) : null,
            'vehicle_type_id' => $vehicleCode ? ($vehicles[$vehicleCode] ?? null) : null,
            'is_temperature_controlled' => $service === 'cold-chain',
            'temperature_range' => $temp,
            'booked_at' => $booked,
            'picked_up_at' => $status !== 'booked' ? $pickup : null,
            'expected_delivery_at' => $exception && $status === 'exception' ? $eta->copy()->addDay() : $eta,
            'delivered_at' => $delivered,
            'pod_received_by' => $delivered ? $receiver : null,
            'freight_amount' => $q['total'],
            'booking_source' => ['portal', 'portal', 'api', 'sales'][mt_rand(0, 3)],
        ]);

        $this->events($shipment, $from, $to, $pickup, $delivered, $status, $hubs);

        if (in_array($status, ['out_for_delivery', 'delivered'], true) && mt_rand(0, 2) === 0) {
            NotificationLog::create([
                'channel' => 'whatsapp', 'recipient' => $shipment->consignee_phone, 'template' => $status === 'delivered' ? 'shipment_delivered' : 'shipment_out_for_delivery',
                'payload' => ['vars' => ['awb' => $shipment->awb, 'date' => optional($delivered)->format('d M Y')]], 'driver' => 'log', 'status' => 'logged',
                'notifiable_type' => Shipment::class, 'notifiable_id' => $shipment->id,
                'created_at' => $delivered ?? Carbon::now(), 'updated_at' => $delivered ?? Carbon::now(),
            ]);
        }
    }

    private function events(Shipment $s, Pincode $from, Pincode $to, Carbon $pickup, ?Carbon $delivered, string $status, array $hubs): void
    {
        $order = ['booked', 'picked_up', 'in_transit', 'at_hub', 'out_for_delivery', 'delivered'];
        $reached = $status === 'exception' ? 2 : array_search($status, $order, true);
        $origin = $from->city;
        $dest = $to->city;

        // a hub on the way: nearest hub to the mid-point that is not origin/destination
        $midLat = ($from->lat + $to->lat) / 2;
        $midLng = ($from->lng + $to->lng) / 2;
        $via = collect($hubs)->reject(fn ($h) => in_array($h->city, [$origin, $dest], true))
            ->sortBy(fn ($h) => ($h->lat - $midLat) ** 2 + ($h->lng - $midLng) ** 2)->first();

        $span = max(6, $pickup->diffInHours($s->expected_delivery_at, true));
        $rows = [
            ['booked', $origin, 'Shipment booked via '.['portal' => 'customer portal', 'api' => 'API', 'sales' => 'BAAZ sales team', 'web' => 'website'][$s->booking_source].'; pickup scheduled', $s->booked_at],
            ['picked_up', $origin, 'Picked up from consignor; '.$s->pieces.' pcs, '.number_format($s->actual_weight, 1).' kg', $pickup],
            ['in_transit', $origin, 'Departed '.$origin.' hub on line-haul'.($s->vehicle_number ? ' ('.$s->vehicle_number.')' : ''), $pickup->copy()->addHours((int) ($span * 0.12))],
        ];
        if ($via && $span > 30) {
            $rows[] = ['in_transit', $via->city, 'In transit through '.$via->city.' hub', $pickup->copy()->addHours((int) ($span * 0.45))];
        }
        $rows[] = ['at_hub', $dest, 'Arrived at '.$dest.' destination hub', $pickup->copy()->addHours((int) ($span * 0.78))];
        $rows[] = ['out_for_delivery', $dest, 'Out for delivery'.($s->service_code === 'ftl' ? ': vehicle at consignee gate queue' : ' with BAAZ delivery executive'), $pickup->copy()->addHours((int) ($span * 0.9))];
        $rows[] = ['delivered', $dest, 'Delivered against OTP; POD signed by the consignee', $delivered];

        $now = Carbon::now();
        foreach ($rows as [$st, $loc, $desc, $at]) {
            $idx = array_search($st, $order, true);
            if ($idx > $reached || ! $at || $at->greaterThan($now)) {
                continue;
            }
            ShipmentEvent::create(['shipment_id' => $s->id, 'status' => $st, 'location' => $loc, 'description' => $desc, 'occurred_at' => $at]);
        }
        if ($status === 'exception') {
            ShipmentEvent::create(['shipment_id' => $s->id, 'status' => 'exception', 'location' => $via?->city ?? $origin,
                'description' => ['Delayed: vehicle breakdown; replacement truck assigned, revised ETA +24 hrs', 'Delayed: state border check-post congestion; expected to clear in 12 hrs', 'Delayed: heavy rain on NH; moving with caution'][mt_rand(0, 2)],
                'occurred_at' => $now->copy()->subHours(mt_rand(2, 10))]);
        }
        if ($s->is_temperature_controlled && $reached >= 2) {
            ShipmentEvent::create(['shipment_id' => $s->id, 'status' => 'in_transit', 'location' => $origin,
                'description' => 'Temperature in range ('.$s->temperature_range.'); logger readings uploaded', 'occurred_at' => $pickup->copy()->addHours(2)]);
        }
    }

    private function invoices(Carbon $now): void
    {
        $seq = 1;
        foreach (Customer::all() as $customer) {
            for ($m = 3; $m >= 1; $m--) {
                $from = $now->copy()->subMonthsNoOverflow($m)->startOfMonth();
                $to = $from->copy()->endOfMonth();
                $rows = DB::table('shipments')->where('customer_id', $customer->id)->whereBetween('booked_at', [$from, $to])
                    ->selectRaw('service_code, count(*) as c, sum(freight_amount) as amt')->groupBy('service_code')->get();
                if ($rows->isEmpty()) {
                    continue;
                }
                $lines = [];
                $total = 0;
                foreach ($rows as $r) {
                    $net = (int) round($r->amt / 1.18);
                    $lines[] = ['description' => (Shipment::SERVICES[$r->service_code] ?? $r->service_code).' – '.$r->c.' shipments', 'sac' => '996511', 'qty' => (int) $r->c, 'amount' => $net];
                    $total += $net;
                }
                $gst = (int) round($total * 0.18);
                $issue = $to->copy()->addDays(2);
                $due = $issue->copy()->addDays($customer->credit_days);
                $paid = $m >= 2 || ($m === 1 && $customer->id % 3 === 0);
                // one overdue invoice to show the state
                if ($m === 2 && $customer->code === 'BZC00001') {
                    $paid = false;
                }
                $fy = $issue->month >= 4 ? $issue->format('y').'-'.($issue->copy()->addYear()->format('y')) : $issue->copy()->subYear()->format('y').'-'.$issue->format('y');
                $invoice = Invoice::updateOrCreate(['number' => 'BZ/'.$fy.'/'.str_pad((string) (4800 + $seq++), 6, '0', STR_PAD_LEFT)], [
                    'customer_id' => $customer->id, 'period_from' => $from, 'period_to' => $to, 'issue_date' => $issue, 'due_date' => $due,
                    'lines' => $lines, 'subtotal' => $total, 'gst_amount' => $gst, 'total' => $total + $gst,
                    'status' => $paid ? 'paid' : ($due->isPast() ? 'overdue' : 'unpaid'), 'paid_at' => $paid ? $issue->copy()->addDays(mt_rand(8, 28)) : null,
                ]);
                if ($paid) {
                    Payment::create([
                        'invoice_id' => $invoice->id, 'customer_id' => $customer->id, 'gateway' => 'demo', 'order_id' => 'demo_order_'.$invoice->id,
                        'payment_id' => 'demo_pay_'.substr(md5($invoice->number), 0, 14), 'amount' => $invoice->total,
                        'method' => ['netbanking', 'upi', 'netbanking'][mt_rand(0, 2)], 'status' => 'paid', 'paid_at' => $invoice->paid_at,
                    ]);
                }
            }
        }
    }

    private function pickups(Carbon $now): void
    {
        $rows = [
            ['Vardhman Traders', 'Sunil Jain', '+91 98100 77001', 'Shop 12, Chandni Chowk, Delhi', '110006', '400059', 'ptl', 14, 260],
            ['Shree Ganesh Textiles', 'Mahesh Patel', '+91 98250 77002', 'Ring Road, Surat', '395002', '560058', 'ptl', 8, 410],
            ['Om Sai Pharma Distributors', 'Kiran Pawar', '+91 98220 77003', 'Bhosari MIDC, Pune', '411026', '500055', 'express', 3, 42],
            ['Punjab Agro Exports', 'Balwinder Singh', '+91 98140 77004', 'Focal Point, Ludhiana', '141010', '380015', 'ftl', 1, 9000],
            ['Lakshmi Handlooms', 'R. Lakshmi', '+91 98400 77005', 'T. Nagar, Chennai', '600017', '700001', 'ptl', 6, 120],
        ];
        $demo = Customer::where('code', 'BZC00001')->first();
        foreach ($rows as $i => [$company, $name, $phone, $addr, $pin, $dest, $svc, $pcs, $wt]) {
            PickupRequest::updateOrCreate(['reference' => 'PU'.$now->format('ymd').str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)], [
                'customer_id' => $i < 2 ? $demo?->id : null,
                'name' => $name, 'company' => $company, 'phone' => $phone, 'email' => null, 'pickup_address' => $addr,
                'pickup_pincode' => $pin, 'destination_pincode' => $dest, 'pickup_date' => $now->copy()->addDays($i % 3),
                'slot' => ['09-12', '12-15', '15-18'][$i % 3], 'service_code' => $svc, 'pieces' => $pcs, 'weight' => $wt,
                'status' => ['requested', 'confirmed', 'assigned', 'requested', 'confirmed'][$i], 'whatsapp_opt_in' => true,
            ]);
        }
    }
}
