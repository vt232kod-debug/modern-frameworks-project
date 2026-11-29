<?php

namespace App\Models;

use App\Services\QueryFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    /** Filters available on GET /api/... (see QueryFilter) */
    public const FILTERS = [
        'id' => QueryFilter::INT,
        'movie_id' => QueryFilter::RELATION,
        'customer_id' => QueryFilter::RELATION,
        'rating' => QueryFilter::INT,
        'comment' => QueryFilter::STRING,
        'is_approved' => QueryFilter::BOOL,
        'created_at' => QueryFilter::DATETIME,
    ];

    protected $fillable = [
        'movie_id',
        'customer_id',
        'rating',
        'comment',
        'is_approved',
    ];

    protected $attributes = [
        'is_approved' => false,
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_approved' => 'boolean',
            'created_at' => 'datetime:Y-m-d H:i:s',
            'updated_at' => 'datetime:Y-m-d H:i:s',
        ];
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
