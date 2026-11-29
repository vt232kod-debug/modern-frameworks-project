<?php

namespace App\Models;

use App\Services\QueryFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An order groups the tickets bought in one go. Lifecycle:
 * pending (seats reserved until expires_at) → paid | cancelled | expired (by the cron job).
 */
class Order extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';
    public const STATUSES = [self::STATUS_PENDING, self::STATUS_PAID, self::STATUS_CANCELLED, self::STATUS_EXPIRED];

    /** Filters available on GET /api/... (see QueryFilter) */
    public const FILTERS = [
        'id' => QueryFilter::INT,
        'customer_id' => QueryFilter::RELATION,
        'screening_id' => QueryFilter::RELATION,
        'promo_code_id' => QueryFilter::RELATION,
        'status' => QueryFilter::ENUM,
        'subtotal' => QueryFilter::DECIMAL,
        'discount' => QueryFilter::DECIMAL,
        'total' => QueryFilter::DECIMAL,
        'expires_at' => QueryFilter::DATETIME,
        'paid_at' => QueryFilter::DATETIME,
        'created_at' => QueryFilter::DATETIME,
    ];

    /** Amounts and status are calculated by OrderService, never mass-assigned from a request */
    protected $fillable = [
        'customer_id',
        'screening_id',
        'promo_code_id',
    ];

    protected $attributes = [
        'status' => self::STATUS_PENDING,
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'float',
            'discount' => 'float',
            'total' => 'float',
            'expires_at' => 'datetime:Y-m-d H:i:s',
            'paid_at' => 'datetime:Y-m-d H:i:s',
            'created_at' => 'datetime:Y-m-d H:i:s',
            'updated_at' => 'datetime:Y-m-d H:i:s',
        ];
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function screening(): BelongsTo
    {
        return $this->belongsTo(Screening::class);
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
