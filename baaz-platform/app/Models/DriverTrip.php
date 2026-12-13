<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverTrip extends Model
{
    protected $guarded = ['id'];

    public const STATUSES = [
        'planned' => ['Planned', 'calendar-event', 'secondary'],
        'in_progress' => ['On the road', 'truck', 'warning'],
        'completed' => ['Completed', 'check2-circle', 'success'],
        'cancelled' => ['Cancelled', 'x-circle', 'danger'],
    ];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function driver(): BelongsTo { return $this->belongsTo(User::class, 'driver_id'); }

    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }

    public function getRouteKeyName(): string { return 'trip_code'; }

    public function statusMeta(): array { return self::STATUSES[$this->status] ?? [$this->status, 'circle', 'secondary']; }
}
