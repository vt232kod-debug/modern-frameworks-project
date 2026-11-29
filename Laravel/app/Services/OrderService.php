<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Screening;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Order lifecycle: reserve seats → pay (PaymentService) | cancel | expire (cron).
 */
class OrderService
{
    /** How long reserved seats are kept for an unpaid order */
    public const RESERVATION_MINUTES = 15;

    public function __construct(
        private readonly PricingService $pricing,
        private readonly SeatService $seats,
    ) {
    }

    /**
     * Creates a pending order with reserved tickets.
     *
     * @param array<int, array{row: int, number: int}> $seats
     */
    public function create(Customer $customer, Screening $screening, array $seats, ?string $promoCode = null): Order
    {
        if ($screening->starts_at->isPast()) {
            throw ValidationException::withMessages(['screening_id' => 'The screening has already started.']);
        }

        return DB::transaction(function () use ($customer, $screening, $seats, $promoCode) {
            // Row lock on the screening serializes concurrent orders for the same screening
            $screening = Screening::with('hall')->lockForUpdate()->findOrFail($screening->id);
            $this->seats->assertSeatsAvailable($screening, $seats);

            $promo = $promoCode !== null ? $this->pricing->resolvePromoCode($promoCode) : null;
            $quote = $this->pricing->quote($screening, count($seats), $promo);

            $order = new Order([
                'customer_id' => $customer->id,
                'screening_id' => $screening->id,
                'promo_code_id' => $promo?->id,
            ]);
            $order->forceFill([
                'status' => Order::STATUS_PENDING,
                'subtotal' => $quote['subtotal'],
                'discount' => $quote['discount'],
                'total' => $quote['total'],
                'expires_at' => now()->addMinutes(self::RESERVATION_MINUTES),
            ])->save();

            foreach ($seats as $seat) {
                Ticket::create([
                    'order_id' => $order->id,
                    'screening_id' => $screening->id,
                    'customer_id' => $customer->id,
                    'seat_row' => $seat['row'],
                    'seat_number' => $seat['number'],
                    'price' => $quote['ticket_price'],
                    'status' => Ticket::STATUS_RESERVED,
                ]);
            }

            $promo?->increment('used_count');

            return $order;
        });
    }

    /**
     * Cancels an order by the customer or staff. A paid order is refunded first.
     */
    public function cancel(Order $order, PaymentService $payments): Order
    {
        if (!in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_PAID], true)) {
            throw ValidationException::withMessages(['status' => "An order with status \"{$order->status}\" cannot be cancelled."]);
        }
        if ($order->status === Order::STATUS_PAID && $order->screening->starts_at->isPast()) {
            throw ValidationException::withMessages(['status' => 'A paid order cannot be cancelled after the screening has started.']);
        }

        return DB::transaction(function () use ($order, $payments) {
            if ($order->status === Order::STATUS_PAID) {
                $payments->refund($order);
            }
            $this->release($order, Order::STATUS_CANCELLED);

            return $order;
        });
    }

    /**
     * Closes an order with the final status and frees its seats.
     * The promo code use is given back, because the order was never completed.
     */
    public function release(Order $order, string $status): void
    {
        DB::transaction(function () use ($order, $status) {
            if ($order->status === Order::STATUS_PENDING && $order->promo_code_id !== null) {
                $order->promoCode()->where('used_count', '>', 0)->decrement('used_count');
            }
            $order->tickets()->update(['status' => Ticket::STATUS_CANCELLED]);
            $order->forceFill(['status' => $status, 'expires_at' => null])->save();
        });
    }

    /**
     * Marks the order and its tickets as paid (called by PaymentService).
     */
    public function markPaid(Order $order): void
    {
        $order->tickets()->update(['status' => Ticket::STATUS_PAID]);
        $order->forceFill(['status' => Order::STATUS_PAID, 'paid_at' => now(), 'expires_at' => null])->save();
    }
}
