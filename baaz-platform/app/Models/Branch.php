<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Branch extends Model
{
    use HasTranslations;

    /** Columns stored as {"en": .., "hi": .., "pa": .., "mr": .., "gu": ..}; reads fall back to English. */
    public array $translatable = ['intro'];

    protected $table = 'branches';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'services' => 'array',
            'is_active' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    public function pincodes(): HasMany { return $this->hasMany(Pincode::class); }
    public function getRouteKeyName(): string { return 'slug'; }
    public function mapsEmbedUrl(): string { return 'https://maps.google.com/maps?q='.$this->lat.','.$this->lng.'&z=15&output=embed'; }
    public function directionsUrl(): string { return 'https://www.google.com/maps/dir/?api=1&destination='.$this->lat.','.$this->lng; }
}
