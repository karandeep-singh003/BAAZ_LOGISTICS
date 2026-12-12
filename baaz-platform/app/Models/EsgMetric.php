<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class EsgMetric extends Model
{
    use HasTranslations;

    /** Columns stored as {"en": .., "hi": .., "pa": .., "mr": .., "gu": ..}; reads fall back to English. */
    public array $translatable = ['label', 'note'];

    protected $table = 'esg_metrics';

    protected $guarded = ['id'];

}
