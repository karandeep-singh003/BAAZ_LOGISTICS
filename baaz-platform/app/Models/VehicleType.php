<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class VehicleType extends Model
{
    use HasTranslations;

    /** Columns stored as {"en": .., "hi": .., "pa": .., "mr": .., "gu": ..}; reads fall back to English. */
    public array $translatable = ['name', 'description'];

    protected $table = 'vehicle_types';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_reefer' => 'boolean',
            'is_ev' => 'boolean',
            'is_active' => 'boolean',
            'capacity_tonnes' => 'float',
            'rate_per_km' => 'float',
        ];
    }
}
