<?php

namespace App\Models;

use App\Services\QueryFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Actor extends Model
{
    /** Filters available on GET /api/... (see QueryFilter) */
    public const FILTERS = [
        'id' => QueryFilter::INT,
        'first_name' => QueryFilter::STRING,
        'last_name' => QueryFilter::STRING,
        'birth_date' => QueryFilter::DATE,
        'country' => QueryFilter::STRING,
    ];

    protected $fillable = [
        'first_name',
        'last_name',
        'birth_date',
        'country',
        'biography',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date:Y-m-d',
        ];
    }

    public function movies(): BelongsToMany
    {
        return $this->belongsToMany(Movie::class)->withPivot('character_name');
    }
}
