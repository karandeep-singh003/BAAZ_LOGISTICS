<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorApplication extends Model
{
    protected $table = 'vendor_applications';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'vehicle_types' => 'array',
            'preferred_routes' => 'array',
            'documents' => 'array',
            'has_gps' => 'boolean',
        ];
    }

    public function consent(): BelongsTo { return $this->belongsTo(Consent::class); }
}
