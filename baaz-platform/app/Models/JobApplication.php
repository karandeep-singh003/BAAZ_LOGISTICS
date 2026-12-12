<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    protected $table = 'job_applications';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'whatsapp_opt_in' => 'boolean',
        ];
    }

    public function jobOpening(): BelongsTo { return $this->belongsTo(JobOpening::class); }
}
