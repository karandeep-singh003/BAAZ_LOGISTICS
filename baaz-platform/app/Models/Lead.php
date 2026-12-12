<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lead extends Model
{
    protected $table = 'leads';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'lanes' => 'array',
            'details' => 'array',
            'needs_temperature_control' => 'boolean',
            'needs_insurance' => 'boolean',
            'crm_synced_at' => 'datetime',
        ];
    }

    public function consent(): BelongsTo { return $this->belongsTo(Consent::class); }
}
