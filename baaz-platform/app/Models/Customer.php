<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $table = 'customers';

    protected $guarded = ['id'];


    public function users(): HasMany { return $this->hasMany(User::class); }
    public function shipments(): HasMany { return $this->hasMany(Shipment::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }
    public function industry(): BelongsTo { return $this->belongsTo(Industry::class); }
}
