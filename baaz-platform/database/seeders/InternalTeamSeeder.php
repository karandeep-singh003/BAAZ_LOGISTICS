<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Campaign;
use App\Models\DriverPayslip;
use App\Models\DriverProfile;
use App\Models\DriverTrip;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Shipment;
use App\Models\User;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Demo departments for the internal portals: Sales (5), Marketing (5), Operations (3), Drivers (8),
 * with lead ownership + activity, campaigns, trips and six months of payslips.
 * Passwords: BAAZ_TEAM_PASSWORD (default Team@2026) and BAAZ_DRIVER_PASSWORD (default Driver@2026).
 */
class InternalTeamSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        $now = Carbon::now();
        $team = env('BAAZ_TEAM_PASSWORD', 'Team@2026');

        $people = [
            // email, name, role, department, designation, code, region, phone
            ['vikram.sethi', 'Vikram Sethi', 'sales', 'Sales', 'Head of Sales', 'BZE1001', 'national', '+91 98100 41001'],
            ['aditi.kulkarni', 'Aditi Kulkarni', 'sales', 'Sales', 'Key Account Manager – West', 'BZE1002', 'west', '+91 98200 41002'],
            ['karthik.rao', 'Karthik Rao', 'sales', 'Sales', 'Key Account Manager – South', 'BZE1003', 'south', '+91 98450 41003'],
            ['neha.bhatia', 'Neha Bhatia', 'sales', 'Sales', 'Key Account Manager – North', 'BZE1004', 'north', '+91 98110 41004'],
            ['rohan.mehta', 'Rohan Mehta', 'sales', 'Sales', 'Business Development – East', 'BZE1005', 'east', '+91 98300 41005'],
            ['ishita.banerjee', 'Ishita Banerjee', 'marketing', 'Marketing', 'Head of Marketing', 'BZE2001', 'national', '+91 98100 42001'],
            ['arjun.malhotra', 'Arjun Malhotra', 'marketing', 'Marketing', 'Performance Marketing Lead', 'BZE2002', 'national', '+91 98100 42002'],
            ['sana.qureshi', 'Sana Qureshi', 'marketing', 'Marketing', 'Content & SEO Manager', 'BZE2003', 'national', '+91 98100 42003'],
            ['devansh.joshi', 'Devansh Joshi', 'marketing', 'Marketing', 'Events & Brand Executive', 'BZE2004', 'west', '+91 98200 42004'],
            ['priya.nair', 'Priya Nair', 'marketing', 'Marketing', 'CRM & Email Specialist', 'BZE2005', 'south', '+91 98450 42005'],
            ['gurpreet.kaur', 'Gurpreet Kaur', 'staff', 'Operations', 'Control Tower Lead', 'BZE3001', 'north', '+91 98100 43001'],
            ['manoj.yadav', 'Manoj Yadav', 'staff', 'Operations', 'Fleet Supervisor', 'BZE3002', 'north', '+91 98100 43002'],
        ];
        foreach ($people as [$mail, $name, $role, $dept, $title, $code, $region, $phone]) {
            User::updateOrCreate(['email' => $mail.'@baazlogistics.in'], [
                'name' => $name, 'password' => $team, 'role' => $role, 'department' => $dept, 'designation' => $title,
                'employee_code' => $code, 'region' => $region, 'phone' => $phone, 'is_active' => true, 'email_verified_at' => $now, 'locale' => 'en',
            ]);
        }
        User::where('email', 'ops@baazlogistics.in')->update(['department' => 'Operations', 'designation' => 'Control Tower (shared desk)', 'employee_code' => 'BZE3000']);
        User::where('email', 'admin@baazlogistics.in')->update(['department' => 'Management', 'designation' => 'Owner & Managing Director', 'employee_code' => 'BZE0001']);

        $this->leads($now);
        $this->campaigns($now);
        $this->drivers($now);
    }

    private function leads(Carbon $now): void
    {
        $sales = User::where('role', 'sales')->get()->keyBy('name');
        $reps = $sales->except('Vikram Sethi')->values();
        $notes = [
            'call' => ['Spoke to logistics head, wants lane-wise rates for Q1.', 'Call back requested after their board review.', 'Shared FTL vs PTL comparison on the call.', 'Discussed cold-chain SOP and data-logger reports.'],
            'email' => ['Sent rate card and company deck.', 'Shared draft SLA and credit terms.', 'Sent case study: pharma lane North-South.'],
            'meeting' => ['Site visit at their warehouse; 3 dispatch docks, 40 pallets/day.', 'Met procurement team; trial load agreed for next week.'],
            'whatsapp' => ['Sent pickup slots for trial load.', 'Shared live tracking link of a sample shipment.'],
        ];

        Lead::query()->orderBy('id')->each(function (Lead $lead) use ($sales, $reps, $notes, $now) {
            $owner = ($lead->assigned_to && $sales->has($lead->assigned_to)) ? $sales[$lead->assigned_to] : $reps[$lead->id % $reps->count()];
            $open = ! in_array($lead->status, ['won', 'lost'], true);
            $value = in_array($lead->status, ['qualified', 'proposal', 'won', 'lost'], true) ? mt_rand(4, 90) * 25000 : null;
            $lead->forceFill([
                'owner_id' => $owner->id, 'assigned_to' => $owner->name, 'deal_value' => $value,
                'next_follow_up_at' => $open ? $now->copy()->addHours(mt_rand(-30, 120))->setMinute(0) : null,
            ])->saveQuietly();

            $steps = ['new' => 0, 'contacted' => 2, 'qualified' => 3, 'proposal' => 4, 'won' => 5, 'lost' => 3][$lead->status] ?? 1;
            $at = $lead->created_at->copy();
            for ($i = 0; $i < $steps; $i++) {
                $type = ['call', 'email', 'call', 'meeting', 'whatsapp'][$i % 5];
                $at = $at->copy()->addHours(mt_rand(3, 40));
                if ($at->isFuture()) {
                    break;
                }
                LeadActivity::create(['lead_id' => $lead->id, 'user_id' => $owner->id, 'type' => $type, 'note' => $notes[$type][mt_rand(0, count($notes[$type]) - 1)], 'happened_at' => $at]);
            }
            if (in_array($lead->status, ['won', 'lost'], true)) {
                LeadActivity::create(['lead_id' => $lead->id, 'user_id' => $owner->id, 'type' => 'status',
                    'note' => $lead->status === 'won' ? 'Marked won: contract signed, customer code requested from finance.' : 'Marked lost: chose incumbent on price.',
                    'happened_at' => min($at->copy()->addHours(6), $now)]);
            }
        });
    }

    private function campaigns(Carbon $now): void
    {
        $mk = User::where('role', 'marketing')->pluck('id', 'name');
        $rows = [
            // name, channel, utm, budget, spend, impressions, clicks, starts (days ago), ends (days ahead/null), status, owner
            ['FTL search – Q4', 'google', 'ftl-search-q4', 450000, 312400, 410000, 9800, 70, 20, 'live', 'Arjun Malhotra'],
            ['Quote calculator – search', 'google', 'quote-calculator', 300000, 188900, 265000, 7400, 55, 35, 'live', 'Arjun Malhotra'],
            ['Pharma cold chain – LinkedIn', 'linkedin', 'pharma-cold-chain', 380000, 241700, 182000, 2650, 48, 40, 'live', 'Ishita Banerjee'],
            ['December broadcast – WhatsApp', 'whatsapp', 'broadcast-dec', 60000, 21500, 38000, 5100, 12, 18, 'live', 'Priya Nair'],
            ['E-commerce newsletter – Nov', 'email', 'nov-ecom', 25000, 25000, 52000, 3900, 42, -12, 'ended', 'Priya Nair'],
            ['SME shippers – Meta', 'meta', 'meta-sme-dec', 150000, 64200, 520000, 6100, 20, 25, 'paused', 'Arjun Malhotra'],
            ['Auto Expo 2027 stall', 'events', 'auto-expo-2027', 900000, 0, 0, 0, -45, -50, 'draft', 'Devansh Joshi'],
            ['Transport Nagar hoardings', 'print', 'ooh-transport-nagar', 220000, 220000, 0, 0, 120, -30, 'ended', 'Devansh Joshi'],
            ['Pharma & cold chain guide (SEO)', 'email', 'seo-cold-chain-guide', 40000, 18000, 64000, 2100, 30, 60, 'live', 'Sana Qureshi'],
        ];
        foreach ($rows as [$name, $ch, $utm, $budget, $spend, $imp, $clk, $start, $end, $status, $owner]) {
            Campaign::updateOrCreate(['utm_campaign' => $utm], [
                'name' => $name, 'channel' => $ch, 'budget' => $budget, 'spend' => $spend, 'impressions' => $imp, 'clicks' => $clk,
                'starts_on' => $now->copy()->subDays($start)->toDateString(), 'ends_on' => $now->copy()->addDays($end)->toDateString(),
                'status' => $status, 'owner_id' => $mk[$owner] ?? null,
            ]);
        }
    }

    private function drivers(Carbon $now): void
    {
        $pass = env('BAAZ_DRIVER_PASSWORD', 'Driver@2026');
        $branches = Branch::whereIn('type', ['hq', 'hub'])->get()->keyBy('city');
        $vehicles = VehicleType::pluck('id', 'code');
        $rows = [
            // email, name, home city, vehicle code, vehicle no., base, paise/km, joined (years ago)
            ['harjeet.singh', 'Harjeet Singh', 'Ludhiana', '32ft-mxl', 'PB10 HK 4521', 21000, 260, 9],
            ['balwinder.sandhu', 'Balwinder Sandhu', 'Ludhiana', '40ft-trailer', 'PB10 JQ 7710', 23500, 290, 12],
            ['ramesh.yadav', 'Ramesh Yadav', 'Gurugram', '24ft', 'HR55 AK 3208', 20000, 250, 6],
            ['suresh.choudhary', 'Suresh Choudhary', 'Delhi', '22ft', 'DL1L AC 9142', 19500, 240, 4],
            ['mahesh.patil', 'Mahesh Patil', 'Mumbai', '32ft-sxl', 'MH04 KT 6630', 21500, 260, 7],
            ['murugan.s', 'Murugan S', 'Chennai', 'reefer-20ft', 'TN22 DM 1187', 22500, 280, 5],
            ['imran.khan', 'Imran Khan', 'Ahmedabad', '19ft', 'GJ01 XB 5521', 19000, 235, 3],
            ['deepak.rawat', 'Deepak Rawat', 'Delhi', 'ev-van', 'DL3C EV 0274', 17500, 180, 2],
        ];
        $lanes = [
            'Ludhiana' => [['Ludhiana', 'Delhi', 310], ['Ludhiana', 'Ahmedabad', 1150], ['Ludhiana', 'Kolkata', 1690], ['Ludhiana', 'Jaipur', 540]],
            'Gurugram' => [['Gurugram', 'Jaipur', 240], ['Gurugram', 'Lucknow', 560], ['Manesar', 'Pune', 1420], ['Gurugram', 'Dehradun', 270]],
            'Delhi' => [['Delhi', 'Chandigarh', 250], ['Delhi', 'Agra', 230], ['Delhi', 'Kanpur', 480], ['Delhi', 'Gurugram', 35]],
            'Mumbai' => [['Mumbai', 'Pune', 150], ['Mumbai', 'Ahmedabad', 530], ['Mumbai', 'Nagpur', 830], ['Mumbai', 'Hyderabad', 710]],
            'Chennai' => [['Chennai', 'Bengaluru', 350], ['Chennai', 'Hyderabad', 630], ['Chennai', 'Coimbatore', 505], ['Chennai', 'Kochi', 690]],
            'Ahmedabad' => [['Ahmedabad', 'Surat', 265], ['Ahmedabad', 'Vadodara', 110], ['Ahmedabad', 'Rajkot', 215], ['Ahmedabad', 'Indore', 400]],
        ];
        $shipments = Shipment::whereIn('service_code', ['ftl', 'ptl', 'cold-chain'])->latest('booked_at')->limit(80)->pluck('id')->all();
        $seq = 1;

        foreach ($rows as $i => [$mail, $name, $city, $vcode, $vno, $base, $perKm, $years]) {
            $user = User::updateOrCreate(['email' => $mail.'@baazlogistics.in'], [
                'name' => $name, 'password' => $pass, 'role' => 'driver', 'department' => 'Fleet', 'designation' => $vcode === 'ev-van' ? 'City delivery driver (EV)' : 'Line-haul driver',
                'employee_code' => 'BZD'.str_pad((string) (401 + $i), 4, '0', STR_PAD_LEFT), 'region' => strtolower($city),
                'phone' => '+91 9'.mt_rand(100000000, 999999999), 'is_active' => true, 'email_verified_at' => $now, 'locale' => in_array($city, ['Ludhiana'], true) ? 'pa' : 'hi',
            ]);
            DriverProfile::updateOrCreate(['user_id' => $user->id], [
                'licence_no' => strtoupper(substr($vno, 0, 2)).str_pad((string) mt_rand(1, 99), 2, '0', STR_PAD_LEFT).' '.(2026 - $years - mt_rand(2, 6)).str_pad((string) mt_rand(1, 9999999), 7, '0', STR_PAD_LEFT),
                'licence_class' => $vcode === 'ev-van' ? 'LMV-TR' : 'HGMV', 'licence_valid_until' => $now->copy()->addMonths($i === 3 ? 1 : mt_rand(10, 60))->toDateString(),
                'vehicle_number' => $vno, 'vehicle_type_id' => $vehicles[$vcode] ?? null, 'home_branch_id' => ($branches[$city] ?? $branches->first())?->id,
                'base_salary' => $base, 'per_km_rate' => $perKm, 'bank_account_last4' => (string) mt_rand(1000, 9999),
                'emergency_contact' => 'Family · +91 9'.mt_rand(100000000, 999999999), 'joined_on' => $now->copy()->subYears($years)->subDays(mt_rand(0, 300))->toDateString(),
                'rating' => mt_rand(42, 50) / 10, 'medical_valid_until' => $now->copy()->addMonths(mt_rand(2, 11))->toDateString(),
            ]);

            // trips: 40 days back, today, and the next 3 days
            $myLanes = $lanes[$city] ?? $lanes['Delhi'];
            for ($d = -40; $d <= 3; $d += ($vcode === 'ev-van' ? 1 : mt_rand(2, 3))) {
                [$from, $to, $km] = $myLanes[mt_rand(0, count($myLanes) - 1)];
                if (mt_rand(0, 1)) {
                    [$from, $to] = [$to, $from];
                }
                $when = $now->copy()->startOfDay()->addDays($d)->setHour(mt_rand(5, 21));
                $status = $d < 0 ? (mt_rand(0, 30) === 0 ? 'cancelled' : 'completed') : ($d === 0 ? ($when->isPast() ? 'in_progress' : 'planned') : 'planned');
                $hours = max(1, (int) round($km / 45));
                DriverTrip::create([
                    'trip_code' => 'TRP'.$now->format('y').str_pad((string) $seq++, 6, '0', STR_PAD_LEFT), 'driver_id' => $user->id,
                    'shipment_id' => $shipments ? $shipments[mt_rand(0, count($shipments) - 1)] : null,
                    'from_city' => $from, 'to_city' => $to, 'distance_km' => $km, 'vehicle_number' => $vno, 'status' => $status,
                    'scheduled_at' => $when, 'started_at' => in_array($status, ['completed', 'in_progress'], true) ? $when->copy()->addMinutes(mt_rand(5, 50)) : null,
                    'completed_at' => $status === 'completed' ? $when->copy()->addHours($hours)->addMinutes(mt_rand(0, 90)) : null,
                    'trip_allowance' => 250 + (int) (ceil($km / 300) * 350), 'toll_advance' => $vcode === 'ev-van' ? 0 : (int) (round($km * 2.4 / 50) * 50),
                    'pod_received_by' => $status === 'completed' ? ['Store keeper', 'Warehouse in-charge', 'Security desk', 'Receiving supervisor'][mt_rand(0, 3)] : null,
                ]);
            }

            // six closed months of payslips + the current month processing
            for ($m = 6; $m >= 0; $m--) {
                $month = $now->copy()->startOfMonth()->subMonths($m);
                $trips = $vcode === 'ev-van' ? mt_rand(22, 26) : mt_rand(10, 15);
                $km = $vcode === 'ev-van' ? mt_rand(1400, 2100) : mt_rand(6500, 11500);
                if ($m === 0) {
                    $trips = (int) round($trips * $now->day / $now->daysInMonth);
                    $km = (int) round($km * $now->day / $now->daysInMonth);
                }
                $kmPay = (int) round($km * $perKm / 100);
                $allow = $trips * mt_rand(550, 900);
                $inc = mt_rand(0, 3) ? mt_rand(4, 20) * 100 : 0; // on-time + fuel-efficiency bonus
                $ded = (int) round($base * 0.12) + ($m === 2 ? 3000 : 0);
                DriverPayslip::updateOrCreate(['driver_id' => $user->id, 'month' => $month->toDateString()], [
                    'trips' => $trips, 'km' => $km, 'base' => $base, 'km_pay' => $kmPay, 'allowances' => $allow, 'incentives' => $inc,
                    'deductions' => $ded, 'net' => $base + $kmPay + $allow + $inc - $ded,
                    'status' => $m === 0 ? 'processing' : 'paid', 'paid_on' => $m === 0 ? null : $month->copy()->addMonth()->day(7)->toDateString(),
                ]);
            }
        }
    }
}
