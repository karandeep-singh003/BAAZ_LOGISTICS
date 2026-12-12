<?php

namespace App\Support;

/**
 * India Post pincode prefixes → state / region / approximate centroid.
 * Used when a pincode is not in our serviceability table yet, so the calculator still
 * gives a sensible answer for any valid Indian pincode (marked as an ODA location).
 */
class IndiaPostal
{
    /** state => [region, lat, lng, special-zone?] */
    public const STATES = [
        'Delhi' => ['north', 28.6139, 77.2090, false],
        'Haryana' => ['north', 29.0588, 76.0856, false],
        'Punjab' => ['north', 31.1471, 75.3412, false],
        'Chandigarh' => ['north', 30.7333, 76.7794, false],
        'Himachal Pradesh' => ['north', 31.1048, 77.1734, false],
        'Jammu & Kashmir' => ['north', 33.7782, 76.5762, true],
        'Ladakh' => ['north', 34.1526, 77.5771, true],
        'Uttar Pradesh' => ['north', 26.8467, 80.9462, false],
        'Uttarakhand' => ['north', 30.0668, 79.0193, false],
        'Rajasthan' => ['north', 26.9124, 75.7873, false],
        'Gujarat' => ['west', 22.2587, 71.1924, false],
        'Maharashtra' => ['west', 19.7515, 75.7139, false],
        'Goa' => ['west', 15.2993, 74.1240, false],
        'Madhya Pradesh' => ['central', 22.9734, 78.6569, false],
        'Chhattisgarh' => ['central', 21.2787, 81.8661, false],
        'Telangana' => ['south', 17.3850, 78.4867, false],
        'Andhra Pradesh' => ['south', 15.9129, 79.7400, false],
        'Karnataka' => ['south', 15.3173, 75.7139, false],
        'Tamil Nadu' => ['south', 11.1271, 78.6569, false],
        'Kerala' => ['south', 10.8505, 76.2711, false],
        'Puducherry' => ['south', 11.9416, 79.8083, false],
        'West Bengal' => ['east', 22.9868, 87.8550, false],
        'Odisha' => ['east', 20.9517, 85.0985, false],
        'Bihar' => ['east', 25.0961, 85.3131, false],
        'Jharkhand' => ['east', 23.6102, 85.2799, false],
        'Sikkim' => ['northeast', 27.5330, 88.5122, true],
        'Assam' => ['northeast', 26.2006, 92.9376, true],
        'Arunachal Pradesh' => ['northeast', 28.2180, 94.7278, true],
        'Meghalaya' => ['northeast', 25.4670, 91.3662, true],
        'Manipur' => ['northeast', 24.6637, 93.9063, true],
        'Mizoram' => ['northeast', 23.1645, 92.9376, true],
        'Nagaland' => ['northeast', 26.1584, 94.5624, true],
        'Tripura' => ['northeast', 23.9408, 91.9882, true],
        'Andaman & Nicobar' => ['south', 11.7401, 92.6586, true],
    ];

    /** Metro clusters: a shipment between two of these is zone C. */
    public const METROS = ['Delhi', 'New Delhi', 'Gurugram', 'Noida', 'Faridabad', 'Ghaziabad', 'Mumbai', 'Navi Mumbai', 'Thane',
        'Bhiwandi', 'Bengaluru', 'Chennai', 'Kolkata', 'Hyderabad', 'Pune', 'Ahmedabad'];

    public static function isValid(string $pin): bool
    {
        return (bool) preg_match('/^[1-9][0-9]{5}$/', $pin);
    }

    public static function stateFor(string $pin): ?string
    {
        if (! self::isValid($pin)) {
            return null;
        }
        $p3 = (int) substr($pin, 0, 3);
        $p2 = intdiv($p3, 10);

        return match (true) {
            $p3 === 160 => 'Chandigarh',
            $p3 === 194 => 'Ladakh',
            $p3 === 403 => 'Goa',
            $p3 === 605 => 'Puducherry',
            $p3 === 737 => 'Sikkim',
            $p3 === 744 => 'Andaman & Nicobar',
            in_array($p3, [246, 248, 249, 262, 263], true) => 'Uttarakhand',
            $p3 >= 500 && $p3 <= 509 => 'Telangana',
            $p3 >= 790 && $p3 <= 792 => 'Arunachal Pradesh',
            $p3 >= 793 && $p3 <= 794 => 'Meghalaya',
            $p3 === 795 => 'Manipur',
            $p3 === 796 => 'Mizoram',
            $p3 >= 797 && $p3 <= 798 => 'Nagaland',
            $p3 === 799 => 'Tripura',
            $p2 === 11 => 'Delhi',
            $p2 === 12 || $p2 === 13 => 'Haryana',
            $p2 >= 14 && $p2 <= 16 => 'Punjab',
            $p2 === 17 => 'Himachal Pradesh',
            $p2 === 18 || $p2 === 19 => 'Jammu & Kashmir',
            $p2 >= 20 && $p2 <= 28 => 'Uttar Pradesh',
            $p2 >= 30 && $p2 <= 34 => 'Rajasthan',
            $p2 >= 36 && $p2 <= 39 => 'Gujarat',
            $p2 >= 40 && $p2 <= 44 => 'Maharashtra',
            $p2 >= 45 && $p2 <= 48 => 'Madhya Pradesh',
            $p2 === 49 => 'Chhattisgarh',
            $p2 >= 51 && $p2 <= 53 => 'Andhra Pradesh',
            $p2 >= 56 && $p2 <= 59 => 'Karnataka',
            $p2 >= 60 && $p2 <= 64 => 'Tamil Nadu',
            $p2 >= 67 && $p2 <= 69 => 'Kerala',
            $p2 >= 70 && $p2 <= 74 => 'West Bengal',
            $p2 >= 75 && $p2 <= 77 => 'Odisha',
            $p2 === 78 => 'Assam',
            $p2 >= 81 && $p2 <= 83 => 'Jharkhand',
            $p2 === 80 || $p2 === 84 || $p2 === 85 => 'Bihar',
            default => null,
        };
    }

    /** @return array{state:string, region:string, lat:float, lng:float, special:bool}|null */
    public static function describe(string $pin): ?array
    {
        $state = self::stateFor($pin);
        if (! $state) {
            return null;
        }
        [$region, $lat, $lng, $special] = self::STATES[$state];

        return compact('state', 'region', 'lat', 'lng', 'special');
    }

    public static function isMetro(string $city): bool
    {
        return in_array($city, self::METROS, true);
    }

    public static function isSpecialState(string $state): bool
    {
        return self::STATES[$state][3] ?? false;
    }

    /** Same projection as tools/make_india_map.py (viewBox 0 0 933 1057). */
    public static function mapXY(float $lng, float $lat): array
    {
        $k = 34.0;

        return [round(($lng - 68.0) * $k * cos(deg2rad(22)), 1), round((37.6 - $lat) * $k, 1)];
    }

    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }
}
