<?php

namespace Database\Seeders;

use App\Models\Certification;
use App\Models\EsgMetric;
use App\Models\Facility;
use App\Models\Leader;
use App\Models\Milestone;
use App\Models\Page;
use App\Models\Setting;
use App\Models\VehicleType;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $this->settings();
        $this->certifications();
        $this->leaders();
        $this->milestones();
        $this->esg();
        $this->vehicles();
        $this->facilities();
        $this->pages();
    }

    private function settings(): void
    {
        $values = [
            // headline numbers used across the site (admin → Settings)
            'stat_years' => ['value' => '17', 'label' => 'years on the road'],
            'stat_hubs' => ['value' => '48', 'label' => 'sorting hubs'],
            'stat_branches' => ['value' => '312', 'label' => 'branches'],
            'stat_pincodes' => ['value' => '19,000+', 'label' => 'pincodes served'],
            'stat_fleet' => ['value' => '1,250+', 'label' => 'own vehicles'],
            'stat_partner_fleet' => ['value' => '3,800', 'label' => 'partner trucks'],
            'stat_warehouse' => ['value' => '4.2M', 'label' => 'sq ft warehousing'],
            'stat_ontime' => ['value' => '96.4%', 'label' => 'on-time delivery'],
            'stat_clients' => ['value' => '2,600+', 'label' => 'business customers'],
            'stat_shipments' => ['value' => '38 lakh', 'label' => 'shipments a year'],
            'stat_people' => ['value' => '6,400', 'label' => 'people'],
            'stat_states' => ['value' => '28', 'label' => 'states & UTs'],
            'home_fleet_image' => ['image' => 'fleet-front'], // any photo name from public/images/site
            'hero_captions' => [
                ['from' => 0.00, 'to' => 0.07, 'kicker' => 'BAAZ LOGISTICS', 'title' => 'Built for the long road.', 'body' => 'Scroll to follow one of our trucks home.'],
                ['from' => 0.13, 'to' => 0.28, 'kicker' => 'On the highway', 'title' => 'Every load, every mile, tracked.', 'body' => ''],
                ['from' => 0.39, 'to' => 0.50, 'kicker' => 'Arriving', 'title' => 'On time. 96.4% of the time.', 'body' => ''],
                ['from' => 0.52, 'to' => 0.63, 'kicker' => 'Secure entry', 'title' => 'One gate. Every truck accounted for.', 'body' => ''],
                ['from' => 0.76, 'to' => 0.92, 'kicker' => 'Docking', 'title' => 'Backed in. Bay 03. Right on time.', 'body' => ''],
                ['from' => 0.95, 'to' => 1.01, 'kicker' => 'Home base', 'title' => 'This is BAAZ.', 'body' => 'Scroll on to see what we move.'],
            ],
            'announcement' => ['en' => 'New: next-day express between 22 metros. Book by 6 PM.', 'hi' => 'नया: 22 मेट्रो के बीच नेक्स्ट-डे एक्सप्रेस। शाम 6 बजे तक बुक करें।'],
        ];
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => str_starts_with($key, 'stat_') ? 'numbers' : 'site']);
        }
    }

    private function certifications(): void
    {
        $rows = [
            ['ISO 9001:2015', 'NABCB-accredited certification body', 'IN-QMS-24-1187', '2027-08-31', 'quality', 'patch-check', 'Quality management across transport, warehousing and customer service.'],
            ['ISO 14001:2015', 'NABCB-accredited certification body', 'IN-EMS-24-0642', '2027-08-31', 'quality', 'tree', 'Environmental management, including fuel, waste and emissions tracking.'],
            ['ISO 45001:2018', 'NABCB-accredited certification body', 'OHS-2025-11934', '2028-03-15', 'quality', 'shield-plus', 'Occupational health and safety for drivers, loaders and warehouse teams.'],
            ['ISO/IEC 27001:2022', 'NABCB-accredited certification body', 'ISMS-2025-4471', '2028-01-10', 'security', 'shield-lock', 'Information security for our portal, APIs and customer data.'],
            ['AEO-T2', 'CBIC, Government of India', 'AEO-T2-DEMO-0001', '2027-12-31', 'compliance', 'bank', 'Authorised Economic Operator: trusted-trader facilitation at Indian customs.'],
            ['WHO-GDP Compliant', 'Independent third-party audit', 'GDP-2026-0318', '2027-02-28', 'compliance', 'capsule', 'Good Distribution Practice for pharmaceutical storage and transport.'],
            ['GPS-enabled fleet', 'AIS-140 certified devices', '100% of own fleet', null, 'technology', 'geo-alt', 'Every owned vehicle carries an AIS-140 GPS unit with panic button and geofencing.'],
            ['Transit & warehouse insurance', 'Marine cargo + fire policies', 'Cover up to ₹5 crore per consignment', null, 'insurance', 'umbrella', 'Comprehensive carrier-risk, marine-transit and stock-in-warehouse insurance.'],
        ];
        foreach ($rows as $i => [$name, $issuer, $no, $valid, $cat, $icon, $desc]) {
            Certification::updateOrCreate(['name' => $name], [
                'issuer' => $issuer, 'certificate_no' => $no, 'valid_until' => $valid, 'category' => $cat, 'icon' => $icon,
                'description' => ['en' => $desc], 'sort' => $i + 1, 'is_active' => true,
            ]);
        }
    }

    private function leaders(): void
    {
        $rows = [
            ['Harjeet Singh Bains', 'HB', ['en' => 'Founder & Managing Director', 'hi' => 'संस्थापक और प्रबंध निदेशक'], 'Started BAAZ in 2009 with four trucks on the Ludhiana–Delhi route. Thirty years in road transport, from driver\'s cabin to boardroom.', true],
            ['Ananya Krishnan', 'AK', ['en' => 'Chief Executive Officer', 'hi' => 'मुख्य कार्यकारी अधिकारी'], 'Former supply-chain head at a global consumer company; leads BAAZ\'s national expansion and technology programme.', true],
            ['Rohit Deshmukh', 'RD', ['en' => 'Chief Operating Officer', 'hi' => 'मुख्य परिचालन अधिकारी'], 'Runs the 48-hub network and control tower; built the PTL network from 6 to 48 hubs.', false],
            ['Farah Siddiqui', 'FS', ['en' => 'Chief Financial Officer', 'hi' => 'मुख्य वित्त अधिकारी'], 'Chartered accountant with 18 years in infrastructure and logistics finance.', false],
            ['Vikram Mehta', 'VM', ['en' => 'Chief Technology Officer', 'hi' => 'मुख्य प्रौद्योगिकी अधिकारी'], 'Leads the BAAZ platform: TMS, WMS, customer portal and APIs.', false],
            ['Dr. Meenal Joshi', 'MJ', ['en' => 'Head – Pharma & Cold Chain', 'hi' => 'प्रमुख – फार्मा और कोल्ड चेन'], 'Pharmacist and GDP auditor; built BAAZ\'s validated cold-chain lanes.', false],
        ];
        foreach ($rows as $i => [$name, $init, $role, $bio, $board]) {
            Leader::updateOrCreate(['name' => $name], ['initials' => $init, 'designation' => $role, 'bio' => ['en' => $bio], 'is_board' => $board, 'sort' => $i + 1, 'linkedin' => '#']);
        }
    }

    private function milestones(): void
    {
        $rows = [
            [2009, 'Four trucks, one route', 'Harjeet Singh Bains starts BAAZ with four trucks between Ludhiana and Delhi.'],
            [2011, 'First hub in Gurugram', 'A 40,000 sq ft cross-dock opens in Gurugram; head office moves to NCR.'],
            [2014, 'PTL network launches', 'Scheduled part-load services connect 6 hubs across North and West India.'],
            [2016, 'Warehousing & 3PL', 'First multi-client warehouse in Bhiwandi; auto and FMCG contracts follow.'],
            [2018, 'Cold chain division', 'Reefer fleet and GDP-validated lanes for pharma clients.'],
            [2020, 'Essential services', 'Kept vaccines and medicines moving through the lockdown; 0 lanes closed.'],
            [2022, 'AEO-T2 + forwarding', 'Customs brokerage at 9 locations and international freight forwarding.'],
            [2024, 'EV first-mile fleet', '120 electric vans for intra-city pickups in Delhi NCR, Bengaluru and Pune.'],
            [2026, '48 hubs, 19,000+ pincodes', 'BAAZ becomes a national network with 312 branches and 6,400 people.'],
        ];
        foreach ($rows as $i => [$year, $title, $text]) {
            Milestone::updateOrCreate(['year' => $year], ['title' => ['en' => $title], 'text' => ['en' => $text], 'sort' => $i + 1]);
        }
    }

    private function esg(): void
    {
        $rows = [
            ['ev_vehicles', '320', null, 'electric vehicles in first & last mile', 'lightning-charge'],
            ['co2_intensity', '−22', '%', 'CO₂ per tonne-km vs FY2022 baseline', 'graph-down-arrow'],
            ['solar_capacity', '6.8', 'MWp', 'rooftop solar on our warehouses', 'sun'],
            ['renewable_share', '41', '%', 'of warehouse electricity from renewables', 'battery-charging'],
            ['bs6_fleet', '88', '%', 'of own trucks are BS-VI compliant', 'truck'],
            ['water_harvest', '14', 'crore L', 'rainwater harvested a year', 'droplet'],
            ['women_workforce', '19', '%', 'women in our warehouse workforce', 'people'],
            ['driver_training', '42,000', 'hrs', 'driver safety training in FY26', 'mortarboard'],
        ];
        foreach ($rows as $i => [$key, $value, $unit, $label, $icon]) {
            EsgMetric::updateOrCreate(['key' => $key], ['value' => $value, 'unit' => $unit, 'label' => ['en' => $label], 'icon' => $icon, 'sort' => $i + 1]);
        }
    }

    private function vehicles(): void
    {
        $rows = [
            // code, name, category, tonnes, ft, cft, ₹/km, min, own, attached, reefer, ev, image
            ['ev-van', 'Electric cargo van', 'ev', 0.75, 7, 180, 16, 1200, 320, 0, false, true, 'esg-ev'],
            ['14ft', '14 ft LCV (Eicher 14)', 'lcv', 4, 14, 650, 32, 4500, 210, 520, false, false, null],
            ['17ft', '17 ft MCV', 'mcv', 7, 17, 900, 38, 6000, 140, 610, false, false, null],
            ['19ft', '19 ft MCV', 'mcv', 9, 19, 1100, 42, 7000, 120, 480, false, false, null],
            ['22ft', '22 ft HCV', 'hcv', 12, 22, 1450, 48, 9000, 150, 560, false, false, null],
            ['24ft', '24 ft HCV (10-wheeler)', 'hcv', 16, 24, 1650, 55, 11000, 110, 470, false, false, null],
            ['32ft-sxl', '32 ft container SXL', 'hcv', 7, 32, 2050, 58, 12000, 85, 390, false, false, 'fleet-side'],
            ['32ft-mxl', '32 ft container MXL', 'hcv', 15, 32, 2050, 66, 14000, 95, 420, false, false, 'fleet-front'],
            ['40ft-trailer', '40 ft trailer (semi)', 'trailer', 27, 40, 2700, 82, 20000, 40, 350, false, false, 'fleet-rear'],
            ['reefer-20ft', '20 ft reefer (2–8 °C / frozen)', 'reefer', 8, 20, 1100, 74, 15000, 180, 60, true, false, 'fleet-cab'],
        ];
        foreach ($rows as $i => [$code, $name, $cat, $t, $ft, $cft, $rate, $min, $own, $att, $reefer, $ev, $image]) {
            VehicleType::updateOrCreate(['code' => $code], [
                'name' => ['en' => $name], 'category' => $cat, 'capacity_tonnes' => $t, 'body_length_ft' => $ft, 'volume_cft' => $cft,
                'rate_per_km' => $rate, 'min_charge' => $min, 'fleet_count' => $own, 'attached_count' => $att,
                'is_reefer' => $reefer, 'is_ev' => $ev, 'image' => $image, 'sort' => $i + 1, 'is_active' => true,
            ]);
        }
    }

    private function facilities(): void
    {
        $rows = [
            ['BAAZ Gurugram Mega Hub', 'Gurugram', 'Haryana', 'hub', 610000, 96, ['Automated sortation', 'WMS + TMS', '24×7 CCTV', 'Fire NOC', 'Solar 2.1 MWp'], null, 'yard-docks'],
            ['BAAZ Bhiwandi Fulfilment Centre', 'Bhiwandi', 'Maharashtra', 'warehouse', 820000, 74, ['Multi-client', 'Mezzanine pick floor', 'Returns processing', 'Solar 1.6 MWp'], null, 'svc-warehousing'],
            ['BAAZ Hosur Auto Park', 'Hosur', 'Tamil Nadu', 'warehouse', 340000, 38, ['JIT staging', 'RFID bin pool', 'OEM-audited'], null, 'gate-barrier'],
            ['BAAZ Bilaspur (Haryana) Cross-dock', 'Bilaspur, Gurugram', 'Haryana', 'cross-dock', 280000, 112, ['Through-put 1,800 t/day', 'Line-haul gateway'], null, 'yard-docks'],
            ['BAAZ Pharma Cold Centre, Hyderabad', 'Hyderabad', 'Telangana', 'cold-storage', 120000, 18, ['2–8 °C and 15–25 °C chambers', 'GDP validated', 'Back-up power 100%'], '−25 °C to +25 °C', 'svc-cold-chain'],
            ['BAAZ Chennai Bonded Warehouse', 'Chennai', 'Tamil Nadu', 'bonded', 160000, 22, ['Customs bonded', 'FTWZ adjacent', 'AEO facilitation'], null, 'svc-customs'],
            ['BAAZ Kolkata Hub', 'Kolkata', 'West Bengal', 'hub', 210000, 48, ['North-East gateway', 'Rail-road transfer'], null, 'road-truck'],
            ['BAAZ Ahmedabad (Changodar) DC', 'Ahmedabad', 'Gujarat', 'warehouse', 300000, 40, ['FMCG multi-client', 'Mundra port connect'], null, 'ind-fmcg'],
        ];
        foreach ($rows as $i => [$name, $city, $state, $type, $area, $docks, $features, $temp, $image]) {
            Facility::updateOrCreate(['name' => $name], compact('city', 'state', 'type', 'docks', 'features', 'image') + ['area_sqft' => $area, 'temperature_range' => $temp, 'sort' => $i + 1]);
        }
    }

    private function pages(): void
    {
        $v = config('baaz.privacy_notice_version');
        $g = config('baaz.company.grievance_officer');
        $company = config('baaz.company.legal_name');

        Page::updateOrCreate(['slug' => 'privacy'], [
            'title' => ['en' => 'Privacy Notice', 'hi' => 'गोपनीयता सूचना'],
            'version' => $v, 'effective_from' => '2026-11-01',
            'meta_description' => ['en' => 'How BAAZ Logistics collects, uses and protects personal data under the Digital Personal Data Protection Act, 2023.'],
            'body' => ['en' => <<<HTML
<p class="lead">This notice explains what personal data {$company} ("BAAZ", "we") collects, why, and the rights you have under the Digital Personal Data Protection Act, 2023 (DPDP Act).</p>
<h2>1. Data we collect and why</h2>
<table class="table">
<thead><tr><th>Purpose</th><th>Data</th><th>Kept for</th></tr></thead>
<tbody>
<tr><td>Answering a quote, RFQ or contact enquiry</td><td>Name, company, phone, email, route and shipment details</td><td>24 months after the last contact</td></tr>
<tr><td>Arranging a pickup and delivering a shipment</td><td>Consignor / consignee name, phone, address</td><td>8 years (GST and transport records)</td></tr>
<tr><td>Shipment updates on WhatsApp / SMS (only if you opt in)</td><td>Phone number, shipment number</td><td>Until you opt out</td></tr>
<tr><td>Job applications</td><td>Name, phone, city, driving licence type, experience, CV</td><td>12 months, or the duration of employment</td></tr>
<tr><td>Vendor / fleet-owner onboarding</td><td>Name, PAN, GSTIN, vehicle documents</td><td>Duration of contract + 8 years</td></tr>
<tr><td>Customer portal accounts</td><td>Name, work email, phone, login history</td><td>Duration of the account</td></tr>
</tbody></table>
<h2>2. Consent</h2>
<p>We ask for your consent separately for each purpose, in clear language, before we collect data on any form. Each consent is recorded with the version of this notice you saw. You may withdraw consent at any time; withdrawal does not affect processing already carried out.</p>
<h2>3. Who we share data with</h2>
<p>Only with parties needed to fulfil the purpose: partner carriers and drivers (delivery details), payment gateways (invoice payments), messaging providers (WhatsApp / SMS updates) and government authorities where the law requires (e.g. e-way bills). We do not sell personal data.</p>
<h2>4. Your rights</h2>
<ul><li>Access a summary of your personal data and how it is processed</li><li>Correct, complete or update your data</li><li>Erase data that is no longer needed</li><li>Withdraw consent</li><li>Nominate another person to exercise your rights</li><li>Grievance redressal, and escalation to the Data Protection Board of India</li></ul>
<p>Use our <a href="/privacy-request">privacy request form</a>. We respond within {$g['response_days']} days.</p>
<h2>5. Security</h2>
<p>Data is encrypted in transit (TLS 1.2+) and at rest, access is role-based and logged, and our information security management system is certified to ISO/IEC 27001. We test our systems through an annual third-party vulnerability assessment and penetration test (VAPT).</p>
<h2>6. Grievance Officer</h2>
<p>{$g['name']}, {$g['title']}<br>{$company}, BAAZ House, Plot 42, Sector 37, Gurugram 122001<br>Email: {$g['email']} · Phone: {$g['phone']}</p>
<p class="small text-muted">Version {$v}. Demo notice for a sample website: have it reviewed by your legal counsel before publishing.</p>
HTML],
        ]);

        Page::updateOrCreate(['slug' => 'terms'], [
            'title' => ['en' => 'Terms of Carriage & Website Use'],
            'version' => '2026.1', 'effective_from' => '2026-11-01',
            'body' => ['en' => <<<HTML
<p class="lead">These terms apply to shipments booked with BAAZ Logistics and to the use of this website, portal and API.</p>
<h2>1. Carriage</h2><p>Goods are carried under the Carriage by Road Act, 2007 and its rules. Liability for loss or damage is limited as stated on the consignment note unless the consignor has declared a value and paid the freight-on-value (FOV) charge.</p>
<h2>2. Prohibited goods</h2><p>We do not carry currency, bullion, narcotics, weapons, live animals or goods prohibited by law. Dangerous goods are accepted only on express arrangement with correct documentation.</p>
<h2>3. E-way bills and documents</h2><p>The consignor is responsible for valid invoices and e-way bills. Delays caused by missing or invalid documents are not BAAZ's responsibility.</p>
<h2>4. Quotes</h2><p>Instant quotes are estimates valid for 7 days, based on the information entered. The final freight is calculated on the chargeable weight measured at pickup.</p>
<h2>5. Portal and API</h2><p>Keep your login and API keys confidential. We may suspend access that is misused or threatens the security of the platform.</p>
<p class="small text-muted">Demo terms for a sample website: replace with your legal team's terms.</p>
HTML],
        ]);

        Page::updateOrCreate(['slug' => 'cookies'], [
            'title' => ['en' => 'Cookie Policy'],
            'version' => '2026.1', 'effective_from' => '2026-11-01',
            'body' => ['en' => <<<HTML
<p class="lead">We use a small number of cookies. Only the strictly necessary ones are set without your choice.</p>
<table class="table"><thead><tr><th>Category</th><th>What it does</th><th>Default</th></tr></thead><tbody>
<tr><td>Strictly necessary</td><td>Session, security (CSRF) and your cookie choice</td><td>Always on</td></tr>
<tr><td>Analytics</td><td>Google Analytics 4: which pages are used and which bring enquiries (IP anonymised)</td><td>Off until you accept</td></tr>
<tr><td>Marketing</td><td>Measuring ad campaigns (conversion tags)</td><td>Off until you accept</td></tr>
</tbody></table>
<p>You can change your choice at any time from "Cookie settings" in the footer.</p>
HTML],
        ]);
    }
}
