<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Certification extends Model
{
    use HasTranslations;

    /** Columns stored as {"en": .., "hi": .., "pa": .., "mr": .., "gu": ..}; reads fall back to English. */
    public array $translatable = ['description'];

    protected $table = 'certifications';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'valid_until' => 'date',
            'is_active' => 'boolean',
        ];
    }
}
