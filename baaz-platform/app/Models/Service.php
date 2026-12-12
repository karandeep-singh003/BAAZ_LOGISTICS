<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Service extends Model
{
    use HasTranslations;

    /** Columns stored as {"en": .., "hi": .., "pa": .., "mr": .., "gu": ..}; reads fall back to English. */
    public array $translatable = ['title', 'tagline', 'summary', 'body', 'features', 'stats', 'faqs', 'meta_title', 'meta_description'];

    protected $table = 'services';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function caseStudies(): HasMany { return $this->hasMany(CaseStudy::class); }
    public function getRouteKeyName(): string { return 'slug'; }
}
