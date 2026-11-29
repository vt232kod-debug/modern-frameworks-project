<?php

namespace App\Models;

use App\Services\QueryFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoCode extends Model
{
    public const TYPE_PERCENT = 'percent';
    public const TYPE_FIXED = 'fixed';
    public const TYPES = [self::TYPE_PERCENT, self::TYPE_FIXED];

    /** Filters available on GET /api/... (see QueryFilter) */
    public const FILTERS = [
        'id' => QueryFilter::INT,
        'code' => QueryFilter::STRING,
        'discount_type' => QueryFilter::ENUM,
        'discount_value' => QueryFilter::DECIMAL,
        'valid_from' => QueryFilter::DATETIME,
        'valid_until' => QueryFilter::DATETIME,
        'max_uses' => QueryFilter::INT,
        'used_count' => QueryFilter::INT,
        'is_active' => QueryFilter::BOOL,
    ];

    protected $fillable = [
        'code',
        'discount_type',
        'discount_value',
        'valid_from',
        'valid_until',
        'max_uses',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
        'used_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'float',
            'valid_from' => 'datetime:Y-m-d H:i',
            'valid_until' => 'datetime:Y-m-d H:i',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
