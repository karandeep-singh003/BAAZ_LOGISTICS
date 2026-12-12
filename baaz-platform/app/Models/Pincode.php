<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pincode extends Model
{
    protected $table = 'pincodes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'serviceable' => 'boolean',
            'is_oda' => 'boolean',
            'cod_available' => 'boolean',
            'lat' => 'float',
            'lng' => 'float',
        ];
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
}
