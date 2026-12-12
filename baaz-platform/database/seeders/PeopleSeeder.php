<?php

namespace Database\Seeders;

use App\Models\Consent;
use App\Models\DataRequest;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\Lead;
use App\Models\User;
use App\Models\VendorApplication;
use App\Services\LeadScorer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Staff accounts, demo leads with attribution, vendor applications, jobs + applications, DPDP requests. */
class PeopleSeeder extends Seeder
{
    public function run(LeadScorer $scorer): void
    {
        mt_srand(77);
        $now = Carbon::now();

        User::updateOrCreate(['email' => 'admin@baazlogistics.in'], [
            'name' => 'BAAZ Admin', 'password' => env('BAAZ_ADMIN_PASSWORD', 'ChangeMe@2026'), 'role' => 'admin',
            'is_active' => true, 'email_verified_at' => $now, 'locale' => 'en',
        ]);
        User::updateOrCreate(['email' => 'ops@baazlogistics.in'], [
            'name' => 'Control Tower (Ops)', 'password' => env('BAAZ_ADMIN_PASSWORD', 'ChangeMe@2026'), 'role' => 'staff',
            'is_active' => true, 'email_verified_at' => $now, 'locale' => 'en',
        ]);

        $this->leads($scorer, $now);
        $this->vendors($now);
        $this->jobs($now);
        $this->dataRequests($now);
    }

    private function consent(string $purpose, ?string $email, ?string $phone, Carbon $at): Consent
    {
        return Consent::create([
            'uuid' => (string) Str::uuid(), 'purpose' => $purpose, 'notice_version' => config('baaz.privacy_notice_version'),
            'subject_email' => $email, 'subject_phone' => $phone, 'granted' => true, 'channel' => 'web', 'locale' => 'en',
            'ip_hash' => hash('sha256', 'seed'.mt_rand()), 'user_agent' => 'Mozilla/5.0', 'granted_at' => $at,
            'created_at' => $at, 'updated_at' => $at,
        ]);
    }

    private function leads(LeadScorer $scorer, Carbon $now): void
    {
        $people = [
            ['Ankita Saxena', 'Sanjeevani Pharma', 'Head – Distribution', 'ankita.saxena@sanjeevanipharma.in', 'pharma-healthcare'],
            ['Rohan Chawla', 'UrbanNest Furniture', 'Founder', 'rohan@urbannest.co.in', 'e-commerce'],
            ['Priya Menon', 'Coastal Seafoods Exports', 'Logistics Manager', 'priya.m@coastalseafoods.in', 'fmcg'],
            ['Amandeep Singh', 'Ludhiana Cycle Works', 'GM Supply Chain', 'aman@lcw.co.in', 'automotive'],
            ['Kavya Reddy', 'Kavya Organics', 'Owner', 'kavyaorganics@gmail.com', 'fmcg'],
            ['Mohit Agarwal', 'Agarwal Steel Traders', 'Partner', 'mohit.agarwal@yahoo.co.in', 'other'],
            ['Shreya Kapoor', 'GlowUp Cosmetics', 'Operations Lead', 'shreya@glowupbeauty.in', 'e-commerce'],
            ['Venkatesh Iyer', 'Precision Gears India', 'Procurement Manager', 'venkatesh@precisiongears.in', 'automotive'],
            ['Nisha Thomas', 'CareWell Diagnostics', 'Supply Chain Manager', 'nisha.t@carewelldx.in', 'pharma-healthcare'],
            ['Arvind Choudhary', 'Rajasthan Marble House', 'Director', 'arvind@rajmarble.in', 'other'],
            ['Pooja Bansal', 'Bansal Electricals', 'Owner', 'bansalelectricals@gmail.com', 'other'],
            ['Imran Qureshi', 'Fresh Harvest Agro', 'VP Operations', 'imran@freshharvestagro.in', 'fmcg'],
            ['Sakshi Malhotra', 'TinyToes Baby Care', 'Co-founder', 'sakshi@tinytoes.in', 'e-commerce'],
            ['Deepak Nair', 'Kerala Spices Co.', 'Export Manager', 'deepak@keralaspices.co.in', 'fmcg'],
            ['Harshvardhan Rathore', 'Rathore Auto Spares', 'Owner', 'rathoreautospares@gmail.com', 'automotive'],
            ['Megha Kulkarni', 'NovaMed Devices', 'Head of Logistics', 'megha.k@novameddevices.in', 'pharma-healthcare'],
        ];
        $sources = [
            ['google', 'cpc', 'ftl-search-q4', '/services/full-truck-load'],
            ['google', 'organic', null, '/'],
            ['linkedin', 'paid', 'pharma-cold-chain', '/industries/pharma-healthcare'],
            ['direct', '(none)', null, '/'],
            ['whatsapp', 'social', 'broadcast-dec', '/quote'],
            ['google', 'cpc', 'quote-calculator', '/quote'],
            ['bing', 'organic', null, '/branches/pune'],
            ['newsletter', 'email', 'nov-ecom', '/industries/e-commerce'],
            ['indiamart.com', 'referral', null, '/rfq'],
        ];
        $lanes = [['Delhi → Mumbai', 'Delhi → Bengaluru'], ['Mumbai → Chennai'], ['Ludhiana → Kolkata', 'Ludhiana → Ahmedabad', 'Ludhiana → Pune'], ['Pune → Hyderabad'], ['Chennai → Delhi', 'Chennai → Kolkata']];
        $volumes = ['<5', '5-20', '20-100', '100-500', '500+'];
        $freq = ['one-time', 'monthly', 'weekly', 'daily'];
        $time = ['exploring', '3-months', '1-month', 'immediate'];
        $statuses = ['new', 'new', 'contacted', 'qualified', 'proposal', 'won', 'lost'];
        $types = ['rfq', 'rfq', 'quote', 'quote', 'contact', 'callback'];

        for ($i = 0; $i < 48; $i++) {
            [$name, $company, $title, $email, $industry] = $people[$i % count($people)];
            if ($i >= count($people)) {
                $name = ['Rahul', 'Sneha', 'Vikas', 'Anjali', 'Karan', 'Ritu', 'Nikhil', 'Divya'][$i % 8].' '.['Sharma', 'Patel', 'Iyer', 'Gupta', 'Singh', 'Das', 'Joshi', 'Khan'][($i * 3) % 8];
                $email = Str::slug($name, '.').'@'.Str::slug($company).'.in';
            }
            [$src, $med, $camp, $landing] = $sources[mt_rand(0, count($sources) - 1)];
            $type = $types[mt_rand(0, count($types) - 1)];
            $at = $now->copy()->subHours(mt_rand(1, 60 * 24));
            $data = [
                'type' => $type, 'name' => $name, 'company' => $company, 'designation' => $title, 'email' => $email,
                'phone' => '+91 9'.mt_rand(100000000, 999999999), 'industry' => $industry,
                'service_code' => ['ftl', 'ptl', 'express', 'warehousing', 'cold-chain'][mt_rand(0, 4)],
                'lanes' => $lanes[mt_rand(0, count($lanes) - 1)], 'monthly_volume' => $volumes[mt_rand(0, 4)],
                'frequency' => $freq[mt_rand(0, 3)], 'timeline' => $time[mt_rand(0, 3)],
                'needs_temperature_control' => $industry === 'pharma-healthcare',
            ];
            $s = $scorer->score($data);
            $consent = $this->consent('lead_contact', $email, $data['phone'], $at);
            Lead::create($data + [
                'reference' => strtoupper(['rfq' => 'RFQ', 'quote' => 'QTE', 'contact' => 'CON', 'callback' => 'CBK'][$type]).$at->format('ymd').str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'origin' => explode(' → ', $data['lanes'][0])[0], 'destination' => explode(' → ', $data['lanes'][0])[1],
                'load_type' => $data['service_code'] === 'ftl' ? 'ftl' : 'ptl', 'weight_per_shipment' => mt_rand(50, 15000),
                'message' => $type === 'contact' ? 'Please share your rate card for our monthly dispatches.' : null,
                'score' => $s['score'], 'grade' => $s['grade'], 'details' => ['score_reasons' => $s['reasons']],
                'status' => $statuses[mt_rand(0, count($statuses) - 1)],
                'assigned_to' => ['Aditi Kulkarni', 'Karthik Rao', 'Neha Bhatia', null][mt_rand(0, 3)],
                'utm_source' => $src, 'utm_medium' => $med, 'utm_campaign' => $camp, 'landing_page' => $landing,
                'source_page' => ['rfq' => '/rfq', 'quote' => '/quote', 'contact' => '/contact', 'callback' => '/'][$type],
                'consent_id' => $consent->id, 'created_at' => $at, 'updated_at' => $at,
            ]);
        }
    }

    private function vendors(Carbon $now): void
    {
        $rows = [
            ['fleet_owner', 'Gurdev Singh', 'Gurdev Roadlines', 'Ludhiana', 'Punjab', 18, ['32ft-mxl', '22ft'], ['Ludhiana → Delhi', 'Ludhiana → Mumbai'], 'approved'],
            ['transporter', 'Ramesh Choudhary', 'Shree Balaji Transport Co.', 'Jaipur', 'Rajasthan', 42, ['24ft', '32ft-sxl', '40ft-trailer'], ['Jaipur → Ahmedabad', 'Jaipur → Delhi'], 'verifying'],
            ['owner_driver', 'Sukhwinder Singh', null, 'Amritsar', 'Punjab', 1, ['22ft'], ['Amritsar → Delhi'], 'submitted'],
            ['fleet_owner', 'Mahadev Shinde', 'Shinde Logistics', 'Pune', 'Maharashtra', 9, ['19ft', '17ft'], ['Pune → Mumbai', 'Pune → Nashik'], 'approved'],
            ['transporter', 'P. Murugan', 'Murugan Carriers', 'Coimbatore', 'Tamil Nadu', 27, ['32ft-mxl'], ['Coimbatore → Chennai', 'Coimbatore → Bengaluru'], 'verifying'],
            ['broker', 'Javed Ansari', 'Ansari Freight Links', 'Kanpur', 'Uttar Pradesh', 60, ['22ft', '24ft', '32ft-mxl'], ['Kanpur → Kolkata'], 'submitted'],
            ['fleet_owner', 'Jignesh Patel', 'Patel Reefer Services', 'Ahmedabad', 'Gujarat', 6, ['reefer-20ft'], ['Ahmedabad → Mumbai'], 'approved'],
            ['owner_driver', 'Bablu Yadav', null, 'Patna', 'Bihar', 1, ['14ft'], ['Patna local'], 'rejected'],
        ];
        foreach ($rows as $i => [$type, $name, $company, $city, $state, $count, $vt, $routes, $status]) {
            $at = $now->copy()->subDays(mt_rand(1, 40));
            $phone = '+91 9'.mt_rand(100000000, 999999999);
            $consent = $this->consent('vendor_onboarding', null, $phone, $at);
            VendorApplication::updateOrCreate(['reference' => 'VN'.$at->format('ymd').str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)], [
                'applicant_type' => $type, 'name' => $name, 'company' => $company, 'phone' => $phone, 'city' => $city, 'state' => $state,
                'pan' => 'ABCDE'.mt_rand(1000, 9999).'F', 'gstin' => $company ? '0'.mt_rand(1, 9).'ABCDE'.mt_rand(1000, 9999).'F1Z'.mt_rand(1, 9) : null,
                'vehicle_count' => $count, 'vehicle_types' => $vt, 'preferred_routes' => $routes, 'has_gps' => $count > 5,
                'status' => $status, 'consent_id' => $consent->id, 'locale' => $state === 'Punjab' ? 'pa' : 'hi', 'created_at' => $at, 'updated_at' => $at,
            ]);
        }
    }

    private function jobs(Carbon $now): void
    {
        $driverReq = [
            'en' => ['Valid heavy vehicle licence (HMV / HGMV / HTV)', 'At least 3 years of highway driving experience', 'Clean driving record; police verification', 'Basic smartphone use for the BAAZ Driver app'],
            'hi' => ['वैध भारी वाहन लाइसेंस (HMV / HGMV / HTV)', 'कम से कम 3 साल हाईवे ड्राइविंग अनुभव', 'साफ ड्राइविंग रिकॉर्ड; पुलिस वेरिफिकेशन', 'BAAZ ड्राइवर ऐप के लिए स्मार्टफोन चलाना'],
            'pa' => ['ਵੈਧ ਭਾਰੀ ਵਾਹਨ ਲਾਇਸੰਸ (HMV / HGMV / HTV)', 'ਘੱਟੋ-ਘੱਟ 3 ਸਾਲ ਹਾਈਵੇ ਡਰਾਈਵਿੰਗ ਤਜਰਬਾ', 'ਸਾਫ਼ ਡਰਾਈਵਿੰਗ ਰਿਕਾਰਡ; ਪੁਲਿਸ ਵੈਰੀਫਿਕੇਸ਼ਨ', 'BAAZ ਡਰਾਈਵਰ ਐਪ ਲਈ ਸਮਾਰਟਫੋਨ'],
            'mr' => ['वैध अवजड वाहन परवाना (HMV / HGMV / HTV)', 'किमान 3 वर्षांचा हायवे ड्रायव्हिंग अनुभव', 'स्वच्छ ड्रायव्हिंग रेकॉर्ड; पोलीस पडताळणी', 'BAAZ ड्रायव्हर ॲपसाठी स्मार्टफोन वापर'],
            'gu' => ['માન્ય ભારે વાહન લાયસન્સ (HMV / HGMV / HTV)', 'ઓછામાં ઓછો 3 વર્ષનો હાઈવે ડ્રાઈવિંગ અનુભવ', 'સ્વચ્છ ડ્રાઈવિંગ રેકોર્ડ; પોલીસ વેરિફિકેશન', 'BAAZ ડ્રાઈવર એપ માટે સ્માર્ટફોન'],
        ];
        $driverBenefits = [
            'en' => ['Salary on the 1st of every month, directly to your bank', '₹10 lakh accident insurance + family health cover (ESIC)', 'Trip allowance and fuel-efficiency bonus', 'Clean rest rooms and meals at every BAAZ hub', 'Home-route rotation: home every 10–12 days'],
            'hi' => ['हर महीने की 1 तारीख को सीधे बैंक में सैलरी', '₹10 लाख दुर्घटना बीमा + परिवार के लिए हेल्थ कवर (ESIC)', 'ट्रिप भत्ता और फ्यूल-बचत बोनस', 'हर BAAZ हब पर साफ रेस्ट रूम और खाना', 'घर के रूट की रोटेशन: हर 10–12 दिन में घर'],
            'pa' => ['ਹਰ ਮਹੀਨੇ ਦੀ 1 ਤਾਰੀਖ ਨੂੰ ਸਿੱਧੀ ਬੈਂਕ ਵਿੱਚ ਤਨਖਾਹ', '₹10 ਲੱਖ ਦੁਰਘਟਨਾ ਬੀਮਾ + ਪਰਿਵਾਰ ਲਈ ਸਿਹਤ ਕਵਰ', 'ਟ੍ਰਿਪ ਭੱਤਾ ਅਤੇ ਤੇਲ-ਬਚਤ ਬੋਨਸ', 'ਹਰ BAAZ ਹੱਬ ਤੇ ਸਾਫ਼ ਆਰਾਮ ਘਰ ਅਤੇ ਖਾਣਾ', 'ਹਰ 10–12 ਦਿਨ ਬਾਅਦ ਘਰ'],
            'mr' => ['दर महिन्याच्या 1 तारखेला थेट बँकेत पगार', '₹10 लाख अपघात विमा + कुटुंबासाठी आरोग्य कवच', 'ट्रिप भत्ता आणि इंधन-बचत बोनस', 'प्रत्येक BAAZ हबवर स्वच्छ विश्रांतीगृह आणि जेवण', 'दर 10–12 दिवसांनी घरी'],
            'gu' => ['દર મહિનાની 1 તારીખે સીધો બેંકમાં પગાર', '₹10 લાખ અકસ્માત વીમો + પરિવાર માટે આરોગ્ય કવર', 'ટ્રિપ ભથ્થું અને ઇંધણ-બચત બોનસ', 'દરેક BAAZ હબ પર સ્વચ્છ આરામ રૂમ અને ભોજન', 'દર 10–12 દિવસે ઘરે'],
        ];
        $rows = [
            ['heavy-vehicle-driver-ludhiana', 'driver', 'Fleet Operations', 'Ludhiana, Punjab', '₹28,000 – ₹38,000 / month + trip allowance', 24,
                ['en' => 'Heavy Vehicle Driver (32 ft container)', 'hi' => 'भारी वाहन ड्राइवर (32 फीट कंटेनर)', 'pa' => 'ਭਾਰੀ ਵਾਹਨ ਡਰਾਈਵਰ (32 ਫੁੱਟ ਕੰਟੇਨਰ)', 'mr' => 'अवजड वाहन चालक (32 फूट कंटेनर)', 'gu' => 'ભારે વાહન ડ્રાઈવર (32 ફૂટ કન્ટેનર)'],
                ['en' => 'Drive BAAZ container trucks on the Ludhiana–Delhi–Mumbai corridor. Fixed salary, insurance and home every 10–12 days.', 'hi' => 'लुधियाना–दिल्ली–मुंबई कॉरिडोर पर BAAZ के कंटेनर ट्रक चलाएं। फिक्स सैलरी, बीमा और हर 10–12 दिन में घर।', 'pa' => 'ਲੁਧਿਆਣਾ–ਦਿੱਲੀ–ਮੁੰਬਈ ਰੂਟ ਤੇ BAAZ ਦੇ ਕੰਟੇਨਰ ਟਰੱਕ ਚਲਾਓ। ਪੱਕੀ ਤਨਖਾਹ, ਬੀਮਾ ਅਤੇ ਹਰ 10–12 ਦਿਨ ਬਾਅਦ ਘਰ।', 'mr' => 'लुधियाना–दिल्ली–मुंबई मार्गावर BAAZ चे कंटेनर ट्रक चालवा. निश्चित पगार, विमा आणि दर 10–12 दिवसांनी घरी.', 'gu' => 'લુધિયાણા–દિલ્હી–મુંબઈ રૂટ પર BAAZ ના કન્ટેનર ટ્રક ચલાવો. નક્કી પગાર, વીમો અને દર 10–12 દિવસે ઘરે.']],
            ['heavy-vehicle-driver-pune', 'driver', 'Fleet Operations', 'Chakan, Pune', '₹27,000 – ₹36,000 / month + trip allowance', 18,
                ['en' => 'Heavy Vehicle Driver (Auto milk-run)', 'hi' => 'भारी वाहन ड्राइवर (ऑटो मिल्क-रन)', 'pa' => 'ਭਾਰੀ ਵਾਹਨ ਡਰਾਈਵਰ (ਆਟੋ ਮਿਲਕ-ਰਨ)', 'mr' => 'अवजड वाहन चालक (ऑटो मिल्क-रन)', 'gu' => 'ભારે વાહન ડ્રાઈવર (ઓટો મિલ્ક-રન)'],
                ['en' => 'Fixed daily routes between supplier plants and assembly lines around Chakan. Home every night.', 'hi' => 'चाकण के आसपास सप्लायर प्लांट और असेंबली लाइन के बीच तय रोज़ के रूट। हर रात घर।', 'pa' => 'ਚਾਕਣ ਦੇ ਆਸਪਾਸ ਤੈਅ ਰੋਜ਼ਾਨਾ ਰੂਟ। ਹਰ ਰਾਤ ਘਰ।', 'mr' => 'चाकण परिसरात पुरवठादार प्लांट आणि असेंब्ली लाईन दरम्यान ठरलेले दैनंदिन मार्ग. दररोज रात्री घरी.', 'gu' => 'ચાકણ આસપાસ નક્કી રોજના રૂટ. દરરોજ રાત્રે ઘરે.']],
            ['reefer-driver-ahmedabad', 'driver', 'Cold Chain', 'Ahmedabad, Gujarat', '₹30,000 – ₹40,000 / month + trip allowance', 10,
                ['en' => 'Reefer Truck Driver (Pharma)', 'hi' => 'रीफर ट्रक ड्राइवर (फार्मा)', 'pa' => 'ਰੀਫਰ ਟਰੱਕ ਡਰਾਈਵਰ (ਫਾਰਮਾ)', 'mr' => 'रीफर ट्रक चालक (फार्मा)', 'gu' => 'રીફર ટ્રક ડ્રાઈવર (ફાર્મા)'],
                ['en' => 'Drive temperature-controlled trucks carrying medicines. Training on reefer units and GDP provided.', 'hi' => 'दवाइयाँ ले जाने वाले तापमान-नियंत्रित ट्रक चलाएं। रीफर यूनिट और GDP की ट्रेनिंग दी जाएगी।', 'pa' => 'ਦਵਾਈਆਂ ਲਿਜਾਣ ਵਾਲੇ ਤਾਪਮਾਨ-ਨਿਯੰਤਰਿਤ ਟਰੱਕ ਚਲਾਓ। ਟ੍ਰੇਨਿੰਗ ਦਿੱਤੀ ਜਾਵੇਗੀ।', 'mr' => 'औषधे वाहून नेणारे तापमान-नियंत्रित ट्रक चालवा. प्रशिक्षण दिले जाईल.', 'gu' => 'દવાઓ લઈ જતા તાપમાન-નિયંત્રિત ટ્રક ચલાવો. તાલીમ આપવામાં આવશે.']],
            ['ev-van-driver-gurugram', 'driver', 'First & Last Mile', 'Gurugram, Haryana', '₹21,000 – ₹26,000 / month + incentives', 30,
                ['en' => 'Electric Van Delivery Driver', 'hi' => 'इलेक्ट्रिक वैन डिलीवरी ड्राइवर', 'pa' => 'ਇਲੈਕਟ੍ਰਿਕ ਵੈਨ ਡਿਲੀਵਰੀ ਡਰਾਈਵਰ', 'mr' => 'इलेक्ट्रिक व्हॅन डिलिव्हरी चालक', 'gu' => 'ઇલેક્ટ્રિક વેન ડિલિવરી ડ્રાઈવર'],
                ['en' => 'City pickups and deliveries on BAAZ electric vans. LMV licence is enough.', 'hi' => 'BAAZ इलेक्ट्रिक वैन से शहर में पिकअप और डिलीवरी। LMV लाइसेंस काफी है।', 'pa' => 'BAAZ ਇਲੈਕਟ੍ਰਿਕ ਵੈਨ ਨਾਲ ਸ਼ਹਿਰ ਵਿੱਚ ਪਿਕਅੱਪ ਅਤੇ ਡਿਲੀਵਰੀ। LMV ਲਾਇਸੰਸ ਕਾਫ਼ੀ ਹੈ।', 'mr' => 'BAAZ इलेक्ट्रिक व्हॅनने शहरात पिकअप आणि डिलिव्हरी. LMV परवाना पुरेसा.', 'gu' => 'BAAZ ઇલેક્ટ્રિક વેનથી શહેરમાં પિકઅપ અને ડિલિવરી. LMV લાયસન્સ પૂરતું છે.']],
            ['warehouse-associate-bhiwandi', 'warehouse', 'Warehousing', 'Bhiwandi, Maharashtra', '₹16,500 – ₹19,000 / month + PF, ESIC', 60,
                ['en' => 'Warehouse Associate (Pick & Pack)', 'hi' => 'वेयरहाउस एसोसिएट (पिक और पैक)', 'pa' => 'ਵੇਅਰਹਾਊਸ ਐਸੋਸੀਏਟ', 'mr' => 'वेअरहाउस सहयोगी (पिक आणि पॅक)', 'gu' => 'વેરહાઉસ એસોસિએટ (પિક અને પેક)'],
                ['en' => 'Picking, packing and scanning e-commerce orders in our fulfilment centre. Freshers welcome; women encouraged to apply.', 'hi' => 'हमारे फुलफिलमेंट सेंटर में ई-कॉमर्स ऑर्डर की पिकिंग, पैकिंग और स्कैनिंग। फ्रेशर्स का स्वागत; महिलाएं ज़रूर आवेदन करें।']],
            ['forklift-operator-gurugram', 'warehouse', 'Warehousing', 'Gurugram, Haryana', '₹20,000 – ₹24,000 / month + PF, ESIC', 8,
                ['en' => 'Forklift / Reach-Truck Operator', 'hi' => 'फोर्कलिफ्ट / रीच-ट्रक ऑपरेटर'],
                ['en' => 'Operate forklifts and reach trucks at our Gurugram mega hub. Certification required.', 'hi' => 'गुरुग्राम मेगा हब पर फोर्कलिफ्ट और रीच ट्रक चलाएं। सर्टिफिकेशन ज़रूरी।']],
            ['control-tower-executive', 'operations', 'Control Tower', 'Gurugram, Haryana', '₹4.5 – ₹6 LPA', 4,
                ['en' => 'Control Tower Executive (24×7)', 'hi' => 'कंट्रोल टावर एग्ज़िक्यूटिव (24×7)'],
                ['en' => 'Monitor live fleet movement, resolve exceptions and keep customers informed. Rotational shifts.', 'hi' => 'लाइव फ्लीट मूवमेंट पर नज़र, समस्याओं का समाधान और ग्राहकों को अपडेट। रोटेशनल शिफ्ट।']],
            ['key-account-manager-pharma', 'corporate', 'Sales', 'Mumbai, Maharashtra', '₹14 – ₹20 LPA', 2,
                ['en' => 'Key Account Manager – Pharma', 'hi' => 'की अकाउंट मैनेजर – फार्मा'],
                ['en' => 'Own relationships with our largest pharma clients and grow cold-chain revenue.', 'hi' => 'हमारे सबसे बड़े फार्मा क्लाइंट्स के साथ संबंध और कोल्ड-चेन रेवेन्यू बढ़ाना।']],
        ];
        foreach ($rows as $i => [$slug, $cat, $dept, $loc, $salary, $openings, $title, $summary]) {
            $isDriver = $cat === 'driver';
            JobOpening::updateOrCreate(['slug' => $slug], [
                'title' => $title, 'category' => $cat, 'department' => $dept, 'location' => $loc, 'employment_type' => 'full_time',
                'salary_range' => $salary, 'summary' => $summary, 'openings' => $openings, 'is_active' => true,
                'posted_on' => $now->copy()->subDays(mt_rand(2, 25)),
                'requirements' => $isDriver ? $driverReq : ['en' => ['Relevant experience in logistics', 'Good communication in Hindi and English', 'Comfortable with computers / mobile apps']],
                'benefits' => $isDriver ? $driverBenefits : ['en' => ['PF, ESIC / group health insurance', 'Annual performance bonus', 'Learning budget']],
                'responsibilities' => ['en' => $isDriver ? ['Safe, on-time trips as per the trip plan', 'Pre-trip vehicle checks', 'Use the BAAZ Driver app for every stop and POD'] : ['Own daily targets and SLAs', 'Coordinate with hubs and customers', 'Report and escalate exceptions']],
            ]);
        }

        $jobs = JobOpening::pluck('id')->all();
        $names = ['Harbhajan Singh', 'Ramesh Yadav', 'Suresh Patil', 'Mukesh Kumar', 'Iqbal Khan', 'Gurmeet Singh', 'Santosh Jadhav', 'Rakesh Meena', 'Anil Thakor', 'Sunita Devi', 'Pradeep Gupta', 'Sandeep Kaur', 'Raju Bhai Rabari', 'Manoj Tiwari', 'Kishan Lal', 'Vijay Shinde', 'Arif Shaikh', 'Lakhwinder Singh'];
        foreach ($names as $i => $name) {
            $at = $now->copy()->subHours(mt_rand(2, 30 * 24));
            $phone = '+91 9'.mt_rand(100000000, 999999999);
            $consent = $this->consent('careers', null, $phone, $at);
            JobApplication::updateOrCreate(['reference' => 'JB'.$at->format('ymd').str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)], [
                'job_opening_id' => $jobs[$i % count($jobs)], 'name' => $name, 'phone' => $phone,
                'city' => ['Ludhiana', 'Pune', 'Ahmedabad', 'Gurugram', 'Bhiwandi', 'Amritsar', 'Nashik', 'Jaipur', 'Surat'][$i % 9],
                'language' => ['pa', 'hi', 'mr', 'hi', 'hi', 'pa', 'mr', 'hi', 'gu'][$i % 9],
                'license_type' => ['HGMV', 'HMV', 'HTV', 'LMV', null][$i % 5], 'experience_years' => mt_rand(0, 18),
                'status' => ['new', 'new', 'screening', 'interview', 'offered', 'hired', 'rejected'][mt_rand(0, 6)],
                'whatsapp_opt_in' => true, 'consent_id' => $consent->id, 'created_at' => $at, 'updated_at' => $at,
            ]);
        }
    }

    private function dataRequests(Carbon $now): void
    {
        $rows = [
            ['access', 'Ritesh Arora', 'ritesh.arora@example.com', 'Please share what personal data you hold about me from my quote request in October.', 'resolved'],
            ['erasure', 'Manpreet Kaur', 'manpreet.k@example.com', 'I applied for a job last year and would like my application data deleted.', 'in_progress'],
            ['withdraw', 'Sameer Joshi', 'sameer.j@example.com', 'Please stop WhatsApp updates on my number.', 'received'],
        ];
        foreach ($rows as $i => [$type, $name, $email, $details, $status]) {
            $at = $now->copy()->subDays(mt_rand(2, 20));
            DataRequest::updateOrCreate(['reference' => 'DP'.$at->format('ymd').str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT)], [
                'request_type' => $type, 'name' => $name, 'email' => $email, 'details' => $details, 'status' => $status,
                'due_at' => $at->copy()->addDays(30), 'resolved_at' => $status === 'resolved' ? $at->copy()->addDays(6) : null,
                'response' => $status === 'resolved' ? 'Summary of personal data shared by email after identity verification.' : null,
                'created_at' => $at, 'updated_at' => $at,
            ]);
        }
    }
}
