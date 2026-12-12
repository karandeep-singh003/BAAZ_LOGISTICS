<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PickupRequest extends Model
{
    protected $table = 'pickup_requests';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'pickup_date' => 'date',
            'utm' => 'array',
            'whatsapp_opt_in' => 'boolean',
        ];
    }

    public function customer(): BelongsTo { return $this->belongsTo(Customer::class); }
}
