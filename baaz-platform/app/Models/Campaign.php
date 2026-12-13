<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Campaign extends Model
{
    protected $guarded = ['id'];

    public const CHANNELS = ['google' => 'Google Ads', 'linkedin' => 'LinkedIn', 'meta' => 'Meta (FB/IG)', 'email' => 'Email', 'whatsapp' => 'WhatsApp', 'events' => 'Events & expos', 'print' => 'Print / OOH'];

    public const STATUSES = ['draft' => 'Draft', 'live' => 'Live', 'paused' => 'Paused', 'ended' => 'Ended'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }

    public function ctr(): float
    {
        return $this->impressions ? round($this->clicks * 100 / $this->impressions, 2) : 0.0;
    }
}
