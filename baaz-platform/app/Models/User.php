<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Roles
 *  admin     owner / director: everything, the only role that can edit in the admin panel
 *  staff     operations control tower: operations screens of the admin panel only
 *  sales     /portals/sales     (own leads, pipeline, accounts)
 *  marketing /portals/marketing (campaigns + aggregate funnel, never lead contact details)
 *  driver    /portals/driver    (own trips, pay, documents)
 *  customer  /portal            (own company's shipments, invoices, API keys)
 */
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const INTERNAL_ROLES = ['admin', 'staff', 'sales', 'marketing', 'driver'];

    public const ROLE_LABELS = [
        'admin' => 'Owner / Admin', 'staff' => 'Operations', 'sales' => 'Sales', 'marketing' => 'Marketing', 'driver' => 'Driver', 'customer' => 'Customer',
    ];

    /** Home page for each internal role. */
    public const ROLE_HOME = ['admin' => '/admin', 'staff' => '/admin', 'sales' => '/portals/sales', 'marketing' => '/portals/marketing', 'driver' => '/portals/driver'];

    protected $fillable = ['name', 'email', 'password', 'role', 'department', 'designation', 'employee_code', 'region', 'customer_id', 'phone', 'locale', 'is_active', 'last_login_at', 'name_changed_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'name_changed_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Can sign in to the admin panel (owner, operations). */
    public function isStaff(): bool
    {
        return in_array($this->role, ['admin', 'staff'], true);
    }

    /** Any employee account (never a customer). */
    public function isInternal(): bool
    {
        return in_array($this->role, self::INTERNAL_ROLES, true);
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function roleLabel(): string
    {
        return self::ROLE_LABELS[$this->role] ?? ucfirst((string) $this->role);
    }

    public function homeUrl(): string
    {
        return self::ROLE_HOME[$this->role] ?? '/portal';
    }

    public function driverProfile(): HasOne
    {
        return $this->hasOne(DriverProfile::class);
    }

    public function trips(): HasMany
    {
        return $this->hasMany(DriverTrip::class, 'driver_id');
    }

    public function payslips(): HasMany
    {
        return $this->hasMany(DriverPayslip::class, 'driver_id');
    }

    public function ownedLeads(): HasMany
    {
        return $this->hasMany(Lead::class, 'owner_id');
    }

    /** Customers may change the display name once; email and phone are always editable. */
    public function canChangeName(): bool
    {
        return $this->name_changed_at === null;
    }

    public function isCustomer(): bool
    {
        return $this->role === 'customer' && $this->customer_id !== null;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->isStaff();
    }
}
