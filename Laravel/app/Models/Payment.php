<?php

namespace App\Models;

use App\Services\QueryFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const METHODS = ['card', 'cash', 'apple_pay', 'google_pay'];

    public const STATUS_SUCCEEDED = 'succeeded';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUSES = [self::STATUS_SUCCEEDED, self::STATUS_FAILED, self::STATUS_REFUNDED];

    /** Filters available on GET /api/... (see QueryFilter) */
    public const FILTERS = [
        'id' => QueryFilter::INT,
        'order_id' => QueryFilter::RELATION,
        'amount' => QueryFilter::DECIMAL,
        'method' => QueryFilter::ENUM,
        'status' => QueryFilter::ENUM,
        'transaction_ref' => QueryFilter::STRING,
        'processed_at' => QueryFilter::DATETIME,
    ];

    protected $fillable = [
        'order_id',
        'amount',
        'method',
        'status',
        'transaction_ref',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'processed_at' => 'datetime:Y-m-d H:i:s',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
