<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class JobOpening extends Model
{
    use HasTranslations;

    /** Columns stored as {"en": .., "hi": .., "pa": .., "mr": .., "gu": ..}; reads fall back to English. */
    public array $translatable = ['title', 'summary', 'responsibilities', 'requirements', 'benefits'];

    protected $table = 'job_openings';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'posted_on' => 'date',
        ];
    }

    public function applications(): HasMany { return $this->hasMany(JobApplication::class); }
    public function getRouteKeyName(): string { return 'slug'; }
}
