<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriverProfile extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['licence_valid_until' => 'date', 'joined_on' => 'date', 'medical_valid_until' => 'date', 'rating' => 'float'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function homeBranch(): BelongsTo { return $this->belongsTo(Branch::class, 'home_branch_id'); }

    public function vehicleType(): BelongsTo { return $this->belongsTo(VehicleType::class); }
}
