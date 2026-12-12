<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Shipment extends Model
{
    protected $guarded = ['id'];

    /** Ordered lifecycle. "exception" and "rto" sit outside the happy path. */
    public const STATUSES = [
        'booked' => ['label' => 'Booked', 'icon' => 'journal-check', 'step' => 1],
        'picked_up' => ['label' => 'Picked up', 'icon' => 'box-seam', 'step' => 2],
        'in_transit' => ['label' => 'In transit', 'icon' => 'truck', 'step' => 3],
        'at_hub' => ['label' => 'At destination hub', 'icon' => 'building', 'step' => 4],
        'out_for_delivery' => ['label' => 'Out for delivery', 'icon' => 'signpost-split', 'step' => 5],
        'delivered' => ['label' => 'Delivered', 'icon' => 'check2-circle', 'step' => 6],
        'exception' => ['label' => 'Delayed', 'icon' => 'exclamation-triangle', 'step' => 3],
        'rto' => ['label' => 'Returned to origin', 'icon' => 'arrow-return-left', 'step' => 6],
    ];

    public const SERVICES = [
        'ftl' => 'Full Truck Load',
        'ptl' => 'Part Truck Load',
        'express' => 'Express (Air)',
        'cold-chain' => 'Cold Chain',
        'warehousing' => 'Warehouse Dispatch',
        'forwarding' => 'Freight Forwarding',
    ];

    protected function casts(): array
    {
        return [
            'booked_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'expected_delivery_at' => 'datetime',
            'delivered_at' => 'datetime',
            'eway_bill_valid_until' => 'datetime',
            'is_temperature_controlled' => 'boolean',
            'actual_weight' => 'float',
            'chargeable_weight' => 'float',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class)->orderByDesc('occurred_at');
    }

    public function getRouteKeyName(): string
    {
        return 'awb';
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status]['label'] ?? Str::headline($this->status));
    }

    public function statusIcon(): string
    {
        return self::STATUSES[$this->status]['icon'] ?? 'circle';
    }

    public function step(): int
    {
        return self::STATUSES[$this->status]['step'] ?? 1;
    }

    public function serviceLabel(): string
    {
        return __(self::SERVICES[$this->service_code] ?? Str::headline($this->service_code));
    }

    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    /** Public tracking never shows full personal data (DPDP data minimisation). */
    public function maskedConsignee(): string
    {
        return collect(explode(' ', $this->consignee_name))
            ->map(fn ($part) => Str::substr($part, 0, 1).str_repeat('•', max(2, Str::length($part) - 1)))
            ->implode(' ');
    }

    public function maskedReceiver(): ?string
    {
        if (! $this->pod_received_by) {
            return null;
        }

        return Str::substr($this->pod_received_by, 0, 1).'••• (signed)';
    }
}
