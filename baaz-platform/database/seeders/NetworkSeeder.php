<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Pincode;
use App\Support\IndiaPostal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo network: HQ, regional hubs and branches with real pincode ranges for each city.
 * Addresses and phone numbers are illustrative (industrial-area style) and must be replaced.
 */
class NetworkSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->branches() as $b) {
            [$type, $city, $state, $lat, $lng, $area, $addr, $pin, $phone, $manager, $pinFrom, $pinTo, $sqft] = $b;
            $region = IndiaPostal::STATES[$state][0];
            $slug = Str::slug($city);
            $branch = Branch::updateOrCreate(['slug' => $slug], [
                'city' => $city, 'state' => $state, 'region' => $region, 'type' => $type,
                'name' => 'BAAZ '.$city.($type === 'hq' ? ' (Head Office)' : ($city === 'Chandigarh' ? ' (Regional HQ – North)' : ($type === 'hub' ? ' Hub' : ''))),
                'address' => $addr, 'pincode' => $pin, 'phone' => $phone,
                'email' => $slug.'@baazlogistics.in', 'whatsapp' => config('baaz.company.whatsapp'),
                'lat' => $lat, 'lng' => $lng, 'manager_name' => $manager, 'area_sqft' => $sqft,
                'hours' => $type === 'branch' ? 'Mon–Sat, 9:00 AM – 7:00 PM' : 'Open 24 × 7 (operations) · Office Mon–Sat 9–7',
                'services' => $type === 'branch' ? ['ftl', 'ptl', 'express'] : ['ftl', 'ptl', 'express', 'warehousing', 'cold-chain'],
                'intro' => ['en' => $this->intro($type, $city, $state, $area)],
                'is_active' => true,
            ]);

            $count = 0;
            for ($p = $pinFrom; $p <= $pinTo; $p++) {
                $count++;
                // spread pincodes around the city centre so the map and distances look natural
                $angle = deg2rad(($p * 137.5) % 360);
                $r = 0.02 + (($p % 11) / 11) * 0.12;
                Pincode::updateOrCreate(['pincode' => (string) $p], [
                    'locality' => $city.' '.str_pad((string) ($p - $pinFrom + 1), 2, '0', STR_PAD_LEFT),
                    'city' => $city, 'state' => $state, 'region' => $region,
                    'tier' => IndiaPostal::isMetro($city) ? 'metro' : 'tier2',
                    'lat' => round($lat + $r * sin($angle), 6), 'lng' => round($lng + $r * cos($angle), 6),
                    'serviceable' => true, 'is_oda' => ($p - $pinFrom) > 40 && $p % 9 === 0,
                    'cod_available' => true, 'branch_id' => $branch->id,
                ]);
            }
            $branch->update(['pincodes_served' => $count]);
        }
    }

    private function intro(string $type, string $city, string $state, string $area): string
    {
        return match ($type) {
            'hq' => "Our head office and national control tower in $city. Every BAAZ truck in India is monitored from here, 24 hours a day.",
            'hub' => "The BAAZ $city hub is our gateway for $state and nearby states: line-haul departures every evening, a cross-dock and on-site warehousing in $area.",
            default => "BAAZ $city serves businesses across $area with pickups, part-load and full-truck bookings, and local delivery within the city.",
        };
    }

    /** type, city, state, lat, lng, area, address, pincode, phone, manager, pin range from, to, sq ft */
    private function branches(): array
    {
        return [
            ['hq', 'Gurugram', 'Haryana', 28.4595, 77.0266, 'Gurugram and South Delhi', 'BAAZ House, Plot 42, Sector 37, Pace City II, Gurugram, Haryana 122001', '122001', '+91 124 400 0100', 'Ankit Sharma', 122001, 122018, 610000],
            ['hub', 'Delhi', 'Delhi', 28.5273, 77.2812, 'Okhla, Naraina and Mundka', 'Plot 18, Okhla Industrial Area Phase II, New Delhi 110020', '110020', '+91 11 4100 0200', 'Neha Bhatia', 110001, 110096, 180000],
            ['branch', 'Noida', 'Uttar Pradesh', 28.5355, 77.3910, 'Noida, Greater Noida and Ghaziabad', 'B-71, Sector 63, Noida, Uttar Pradesh 201301', '201301', '+91 120 400 0300', 'Saurabh Tyagi', 201301, 201318, 60000],
            ['branch', 'Faridabad', 'Haryana', 28.4089, 77.3178, 'Faridabad and Ballabgarh industrial belt', 'Plot 214, Sector 24, Faridabad, Haryana 121005', '121005', '+91 129 400 0310', 'Manish Kaushik', 121001, 121012, 45000],
            ['hub', 'Manesar', 'Haryana', 28.3540, 76.9393, 'Manesar, Bawal and Dharuhera auto belt', 'Plot 7, Sector 8, IMT Manesar, Gurugram, Haryana 122050', '122050', '+91 124 400 0150', 'Gurpreet Kaur', 122050, 122052, 340000],
            ['hub', 'Ludhiana', 'Punjab', 30.9010, 75.8573, 'Ludhiana, Jalandhar and Phagwara', 'Focal Point Phase VIII, Ludhiana, Punjab 141010', '141010', '+91 161 400 0400', 'Jaspreet Singh Gill', 141001, 141017, 150000],
            // Regional HQ – North (Chandigarh is a Union Territory, the shared capital of Punjab and Haryana)
            ['hub', 'Chandigarh', 'Chandigarh', 30.7046, 76.8013, 'Chandigarh tricity, Mohali, Panchkula, Baddi and Derabassi', 'Plot 312, Industrial Area Phase I, Chandigarh 160002', '160002', '+91 172 400 0410', 'Rajveer Sandhu', 160001, 160036, 120000],
            ['branch', 'Jaipur', 'Rajasthan', 26.8505, 75.7628, 'Jaipur, Sitapura and Bagru', 'G-18, Sitapura Industrial Area, Jaipur, Rajasthan 302022', '302022', '+91 141 400 0500', 'Deepak Shekhawat', 302001, 302039, 70000],
            ['hub', 'Lucknow', 'Uttar Pradesh', 26.8467, 80.9462, 'Lucknow, Kanpur and Unnao', 'Plot C-9, Transport Nagar, Lucknow, Uttar Pradesh 226012', '226012', '+91 522 400 0600', 'Alok Srivastava', 226001, 226031, 120000],
            ['branch', 'Dehradun', 'Uttarakhand', 30.3165, 78.0322, 'Dehradun, Haridwar and Rishikesh', 'Plot 55, Selaqui Industrial Area, Dehradun, Uttarakhand 248011', '248011', '+91 135 400 0610', 'Pooja Negi', 248001, 248016, 30000],
            ['branch', 'Jammu', 'Jammu & Kashmir', 32.7266, 74.8570, 'Jammu, Kathua and Samba', 'Lane 3, Transport Nagar, Narwal, Jammu 180006', '180006', '+91 191 400 0620', 'Vikas Gupta', 180001, 180020, 22000],
            ['hub', 'Mumbai', 'Maharashtra', 19.0760, 72.8777, 'Mumbai, Thane and Navi Mumbai', 'Unit 4, Andheri–Kurla Road, Marol, Mumbai, Maharashtra 400059', '400059', '+91 22 4100 0700', 'Siddharth Rane', 400001, 400104, 160000],
            ['hub', 'Bhiwandi', 'Maharashtra', 19.2813, 73.0483, 'Bhiwandi, Kalyan and the Mumbai–Nashik highway', 'Gala 12–18, BAAZ Logistics Park, Vahuli, Bhiwandi, Maharashtra 421302', '421302', '+91 2522 400 070', 'Prakash Patil', 421302, 421312, 820000],
            ['hub', 'Pune', 'Maharashtra', 18.7632, 73.8613, 'Pune, Chakan, Talegaon and Ranjangaon', 'Plot A-41, MIDC Chakan Phase II, Pune, Maharashtra 410501', '410501', '+91 20 4100 0800', 'Aditi Kulkarni', 411001, 411062, 290000],
            ['branch', 'Nagpur', 'Maharashtra', 21.1458, 79.0882, 'Nagpur, Butibori and Wardha', 'Plot 88, MIDC Butibori, Nagpur, Maharashtra 441122', '441122', '+91 712 400 0810', 'Amol Deshpande', 440001, 440037, 90000],
            ['branch', 'Nashik', 'Maharashtra', 19.9975, 73.7898, 'Nashik, Sinnar and Igatpuri', 'Plot D-22, MIDC Ambad, Nashik, Maharashtra 422010', '422010', '+91 253 400 0820', 'Rahul Jadhav', 422001, 422013, 35000],
            ['hub', 'Ahmedabad', 'Gujarat', 22.9520, 72.4370, 'Ahmedabad, Changodar, Sanand and Gandhinagar', 'Survey 412, Changodar Industrial Estate, Ahmedabad, Gujarat 382213', '382213', '+91 79 4100 0900', 'Hardik Patel', 380001, 380063, 300000],
            ['branch', 'Surat', 'Gujarat', 21.1702, 72.8311, 'Surat, Hazira and Sachin GIDC', 'Plot 610, Sachin GIDC, Surat, Gujarat 394230', '394230', '+91 261 400 0910', 'Kinjal Desai', 395001, 395023, 50000],
            ['branch', 'Vadodara', 'Gujarat', 22.3072, 73.1812, 'Vadodara, Halol and Savli', 'Plot 23, Makarpura GIDC, Vadodara, Gujarat 390010', '390010', '+91 265 400 0920', 'Nirav Shah', 390001, 390025, 40000],
            ['branch', 'Indore', 'Madhya Pradesh', 22.7196, 75.8577, 'Indore, Pithampur and Dewas', 'Plot 9, Sector F, Sanwer Road Industrial Area, Indore, Madhya Pradesh 452015', '452015', '+91 731 400 1000', 'Shubham Joshi', 452001, 452020, 85000],
            ['branch', 'Bhopal', 'Madhya Pradesh', 23.2599, 77.4126, 'Bhopal, Mandideep and Govindpura', 'Plot 34, Govindpura Industrial Area, Bhopal, Madhya Pradesh 462023', '462023', '+91 755 400 1010', 'Ritika Tiwari', 462001, 462047, 30000],
            ['branch', 'Raipur', 'Chhattisgarh', 21.2514, 81.6296, 'Raipur, Bhilai and Urla', 'Plot 112, Urla Industrial Area, Raipur, Chhattisgarh 493221', '493221', '+91 771 400 1020', 'Kunal Agrawal', 492001, 492015, 28000],
            ['hub', 'Bengaluru', 'Karnataka', 13.0280, 77.5130, 'Bengaluru, Peenya, Hoskote and Nelamangala', 'No. 47, Peenya Industrial Area 2nd Stage, Bengaluru, Karnataka 560058', '560058', '+91 80 4100 1100', 'Karthik Rao', 560001, 560103, 260000],
            ['hub', 'Chennai', 'Tamil Nadu', 12.9675, 80.1491, 'Chennai, Sriperumbudur, Oragadam and Ennore port', 'Plot B-12, SIPCOT Industrial Park, Sriperumbudur, Tamil Nadu 602105', '602105', '+91 44 4100 1200', 'Lakshmi Narayanan', 600001, 600129, 280000],
            ['branch', 'Hosur', 'Tamil Nadu', 12.7409, 77.8253, 'Hosur and the Hosur–Krishnagiri auto belt', 'Plot 18, SIPCOT Phase II, Hosur, Tamil Nadu 635109', '635109', '+91 4344 400 120', 'Senthil Kumar', 635109, 635126, 340000],
            ['branch', 'Coimbatore', 'Tamil Nadu', 11.0168, 76.9558, 'Coimbatore, Tiruppur and Erode', 'SF 221, SIDCO Industrial Estate, Kurichi, Coimbatore, Tamil Nadu 641021', '641021', '+91 422 400 1210', 'Divya Subramaniam', 641001, 641050, 45000],
            ['branch', 'Kochi', 'Kerala', 10.0159, 76.3419, 'Kochi, Kalamassery and Cochin port', 'KINFRA Hi-Tech Park, Kalamassery, Kochi, Kerala 683503', '683503', '+91 484 400 1220', 'Arun Menon', 682001, 682041, 32000],
            ['hub', 'Hyderabad', 'Telangana', 17.4948, 78.3996, 'Hyderabad, Medchal, Shamshabad and Pashamylaram', 'Plot 6, Phase IV, IDA Jeedimetla, Hyderabad, Telangana 500055', '500055', '+91 40 4100 1300', 'Srinivas Reddy', 500001, 500100, 230000],
            ['branch', 'Visakhapatnam', 'Andhra Pradesh', 17.6868, 83.2185, 'Visakhapatnam, Gajuwaka and Vizag port', 'Plot 14, Autonagar, Gajuwaka, Visakhapatnam, Andhra Pradesh 530012', '530012', '+91 891 400 1310', 'Ravi Teja', 530001, 530053, 35000],
            ['hub', 'Kolkata', 'West Bengal', 22.5726, 88.3639, 'Kolkata, Howrah, Dankuni and Haldia', 'NH-16, Dhulagarh Truck Terminal, Howrah, West Bengal 711302', '711302', '+91 33 4100 1400', 'Sourav Banerjee', 700001, 700160, 210000],
            ['branch', 'Bhubaneswar', 'Odisha', 20.2961, 85.8245, 'Bhubaneswar, Cuttack and Khurda', 'Plot 32, Mancheswar Industrial Estate, Bhubaneswar, Odisha 751010', '751010', '+91 674 400 1410', 'Smita Mohanty', 751001, 751031, 30000],
            ['branch', 'Patna', 'Bihar', 25.5941, 85.1376, 'Patna, Hajipur and Danapur', 'Plot 6, Patliputra Industrial Area, Patna, Bihar 800013', '800013', '+91 612 400 1420', 'Amit Kumar Sinha', 800001, 800030, 25000],
            ['branch', 'Guwahati', 'Assam', 26.1445, 91.7362, 'Guwahati and the North-East gateway', 'Amingaon Transport Hub, Guwahati, Assam 781031', '781031', '+91 361 400 1430', 'Bikash Das', 781001, 781040, 45000],
        ];
    }
}
