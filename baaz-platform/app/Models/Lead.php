<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
            'next_follow_up_at' => 'datetime',
        ];
    }

    public const PIPELINE = ['new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'proposal' => 'Proposal sent', 'won' => 'Won', 'lost' => 'Lost'];

    public function consent(): BelongsTo { return $this->belongsTo(Consent::class); }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }

    public function activities(): HasMany { return $this->hasMany(LeadActivity::class)->with('user:id,name')->latest('happened_at'); }
}
