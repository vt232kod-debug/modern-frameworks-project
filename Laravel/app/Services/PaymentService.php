<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Payment processing. The payment gateway is simulated: every payment succeeds
 * and gets a generated transaction reference.
 */
class PaymentService
{
    public function __construct(private readonly OrderService $orders)
    {
    }

    public function pay(Order $order, string $method): Payment
    {
        return DB::transaction(function () use ($order, $method) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            if (!$order->isPending()) {
                throw ValidationException::withMessages(['order' => "Only a pending order can be paid, this one is \"{$order->status}\"."]);
            }
            if ($order->expires_at !== null && $order->expires_at->isPast()) {
                $this->orders->release($order, Order::STATUS_EXPIRED);
                throw ValidationException::withMessages(['order' => 'The reservation has expired, create a new order.']);
            }

            $payment = Payment::create([
                'order_id' => $order->id,
                'amount' => $order->total,
                'method' => $method,
                'status' => Payment::STATUS_SUCCEEDED,
                'transaction_ref' => $this->transactionRef(),
                'processed_at' => now(),
            ]);
            $this->orders->markPaid($order);

            return $payment;
        });
    }

    /**
     * Marks the successful payments of the order as refunded.
     */
    public function refund(Order $order): void
    {
        $order->payments()
            ->where('status', Payment::STATUS_SUCCEEDED)
            ->update(['status' => Payment::STATUS_REFUNDED, 'processed_at' => now()]);
    }

    public function transactionRef(): string
    {
        return 'TX-'.now()->format('Ymd').'-'.Str::upper(Str::random(12));
    }
}
