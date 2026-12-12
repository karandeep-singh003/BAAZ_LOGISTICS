<?php

namespace App\Services;

use App\Models\Pincode;
use App\Support\IndiaPostal;

class PincodeService
{
    /**
     * Resolve a pincode to a location.
     *
     * @return array{pincode:string, city:string, state:string, region:string, lat:float, lng:float,
     *               serviceable:bool, oda:bool, known:bool, special:bool, branch:?string}|null
     */
    public function lookup(string $pin): ?array
    {
        $pin = trim($pin);
        if (! IndiaPostal::isValid($pin)) {
            return null;
        }

        $row = Pincode::with('branch')->where('pincode', $pin)->first();
        if ($row) {
            return [
                'pincode' => $pin,
                'city' => $row->city,
                'locality' => $row->locality,
                'state' => $row->state,
                'region' => $row->region,
                'lat' => (float) $row->lat,
                'lng' => (float) $row->lng,
                'serviceable' => $row->serviceable,
                'oda' => $row->is_oda,
                'cod' => $row->cod_available,
                'known' => true,
                'special' => IndiaPostal::isSpecialState($row->state),
                'branch' => $row->branch?->name,
                'branch_slug' => $row->branch?->slug,
            ];
        }

        $guess = IndiaPostal::describe($pin);
        if (! $guess) {
            return null;
        }

        // Valid Indian pincode outside our direct network: served through partner
        // carriers, so it is serviceable but attracts the ODA surcharge.
        return [
            'pincode' => $pin,
            'city' => $guess['state'],
            'locality' => null,
            'state' => $guess['state'],
            'region' => $guess['region'],
            'lat' => $guess['lat'],
            'lng' => $guess['lng'],
            'serviceable' => true,
            'oda' => true,
            'cod' => false,
            'known' => false,
            'special' => $guess['special'],
            'branch' => null,
            'branch_slug' => null,
        ];
    }
}
