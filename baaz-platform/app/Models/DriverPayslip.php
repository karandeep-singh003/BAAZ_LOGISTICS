<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverPayslip extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['month' => 'date', 'paid_on' => 'date'];
    }

    public function driver(): BelongsTo { return $this->belongsTo(User::class, 'driver_id'); }

    public function gross(): int { return $this->base + $this->km_pay + $this->allowances + $this->incentives; }
}
