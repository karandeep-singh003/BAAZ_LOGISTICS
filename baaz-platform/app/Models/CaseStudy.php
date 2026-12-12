<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class CaseStudy extends Model
{
    use HasTranslations;

    /** Columns stored as {"en": .., "hi": .., "pa": .., "mr": .., "gu": ..}; reads fall back to English. */
    public array $translatable = ['title', 'summary', 'challenge', 'solution', 'quote'];

    protected $table = 'case_studies';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'results' => 'array',
            'published_on' => 'date',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function industry(): BelongsTo { return $this->belongsTo(Industry::class); }
    public function service(): BelongsTo { return $this->belongsTo(Service::class); }
    public function getRouteKeyName(): string { return 'slug'; }
}
