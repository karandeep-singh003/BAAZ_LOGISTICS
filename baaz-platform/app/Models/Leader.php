<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Leader extends Model
{
    use HasTranslations;

    /** Columns stored as {"en": .., "hi": .., "pa": .., "mr": .., "gu": ..}; reads fall back to English. */
    public array $translatable = ['designation', 'bio'];

    protected $table = 'leaders';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_board' => 'boolean',
        ];
    }
}
