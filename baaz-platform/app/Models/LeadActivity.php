<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadActivity extends Model
{
    protected $guarded = ['id'];

    public const TYPES = ['call' => 'telephone', 'email' => 'envelope', 'meeting' => 'people', 'whatsapp' => 'whatsapp', 'note' => 'pencil', 'status' => 'arrow-left-right'];

    protected function casts(): array
    {
        return ['happened_at' => 'datetime'];
    }

    public function lead(): BelongsTo { return $this->belongsTo(Lead::class); }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
