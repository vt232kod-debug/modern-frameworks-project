<?php

namespace App\Models;

use App\Services\QueryFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cinema extends Model
{
    /** Filters available on GET /api/... (see QueryFilter) */
    public const FILTERS = [
        'id' => QueryFilter::INT,
        'name' => QueryFilter::STRING,
        'city' => QueryFilter::STRING,
        'address' => QueryFilter::STRING,
        'phone' => QueryFilter::STRING,
        'is_active' => QueryFilter::BOOL,
    ];

    protected $fillable = [
        'name',
        'city',
        'address',
        'phone',
        'opens_at',
        'closes_at',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function halls(): HasMany
    {
        return $this->hasMany(Hall::class);
    }
}
