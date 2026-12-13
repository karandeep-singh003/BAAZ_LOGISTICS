<?php

namespace App\Filament\Concerns;

use App\Filament\Resources;
use Illuminate\Database\Eloquent\Model;

/**
 * Admin-panel permissions (checked server-side by Filament on every page, action and record):
 *   admin (owner)  everything
 *   staff (ops)    only the operations screens below; may edit shipments and pickups; never create or delete
 * Sales, marketing, drivers and customers cannot open the panel at all (User::canAccessPanel).
 */
trait RoleGated
{
    /** Resources operations staff may open (read). */
    protected static function staffView(): array
    {
        return [
            Resources\Shipments\ShipmentResource::class, Resources\PickupRequests\PickupRequestResource::class,
            Resources\Customers\CustomerResource::class, Resources\Branches\BranchResource::class,
            Resources\VehicleTypes\VehicleTypeResource::class, Resources\Facilities\FacilityResource::class,
            Resources\Pincodes\PincodeResource::class, Resources\NotificationLogs\NotificationLogResource::class,
        ];
    }

    /** Of those, the ones staff may also edit (status updates, POD, remarks). */
    protected static function staffEdit(): array
    {
        return [Resources\Shipments\ShipmentResource::class, Resources\PickupRequests\PickupRequestResource::class];
    }

    private static function panelRole(): ?string
    {
        return auth()->user()?->role;
    }

    public static function canViewAny(): bool
    {
        return match (self::panelRole()) {
            'admin' => true,
            'staff' => in_array(static::class, static::staffView(), true),
            default => false,
        };
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return self::panelRole() === 'admin';
    }

    public static function canEdit(Model $record): bool
    {
        return self::panelRole() === 'admin' || (self::panelRole() === 'staff' && in_array(static::class, static::staffEdit(), true));
    }

    public static function canDelete(Model $record): bool
    {
        return self::panelRole() === 'admin';
    }

    public static function canDeleteAny(): bool
    {
        return self::panelRole() === 'admin';
    }
}
