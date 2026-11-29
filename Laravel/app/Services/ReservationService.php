<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PromoCode;

/**
 * Housekeeping that runs on schedule (see routes/console.php).
 */
class ReservationService
{
    public function __construct(private readonly OrderService $orders)
    {
    }

    /**
     * Expires unpaid orders whose reservation time is over and frees their seats.
     *
     * @return int number of expired orders
     */
    public function expireStaleOrders(): int
    {
        $count = 0;
        Order::where('status', Order::STATUS_PENDING)
            ->where('expires_at', '<', now())
            ->chunkById(100, function ($orders) use (&$count) {
                foreach ($orders as $order) {
                    $this->orders->release($order, Order::STATUS_EXPIRED);
                    $count++;
                }
            });

        return $count;
    }

    /**
     * Switches off promo codes that are past their end date or used up.
     *
     * @return int number of deactivated promo codes
     */
    public function deactivateFinishedPromoCodes(): int
    {
        return PromoCode::where('is_active', true)
            ->where(fn ($q) => $q->where('valid_until', '<', now())
                ->orWhere(fn ($q) => $q->whereNotNull('max_uses')->whereColumn('used_count', '>=', 'max_uses')))
            ->update(['is_active' => false]);
    }
}
