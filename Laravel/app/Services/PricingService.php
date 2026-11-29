<?php

namespace App\Services;

use App\Models\PromoCode;
use App\Models\Screening;
use Illuminate\Validation\ValidationException;

/**
 * Calculates order amounts and checks promo codes.
 */
class PricingService
{
    /** Price multiplier of a seat by hall type */
    private const HALL_TYPE_MULTIPLIERS = ['2D' => 1.0, '3D' => 1.2, 'IMAX' => 1.5, 'VIP' => 2.0];

    public function ticketPrice(Screening $screening): float
    {
        $multiplier = self::HALL_TYPE_MULTIPLIERS[$screening->hall?->type] ?? 1.0;

        return round($screening->price * $multiplier, 2);
    }

    /**
     * @return array{ticket_price: float, subtotal: float, discount: float, total: float}
     */
    public function quote(Screening $screening, int $seatsCount, ?PromoCode $promoCode = null): array
    {
        $ticketPrice = $this->ticketPrice($screening);
        $subtotal = round($ticketPrice * $seatsCount, 2);
        $discount = $promoCode !== null ? $this->discount($promoCode, $subtotal) : 0.0;

        return [
            'ticket_price' => $ticketPrice,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => round($subtotal - $discount, 2),
        ];
    }

    public function discount(PromoCode $promoCode, float $subtotal): float
    {
        $discount = $promoCode->discount_type === PromoCode::TYPE_PERCENT
            ? $subtotal * min($promoCode->discount_value, 100) / 100
            : $promoCode->discount_value;

        // The discount never makes the order cheaper than zero
        return round(min($discount, $subtotal), 2);
    }

    /**
     * Finds a promo code that can be used right now, otherwise throws a 422 validation error.
     */
    public function resolvePromoCode(string $code): PromoCode
    {
        $promoCode = PromoCode::where('code', $code)->first();
        $error = match (true) {
            $promoCode === null => 'Promo code not found.',
            !$promoCode->is_active => 'Promo code is not active.',
            $promoCode->valid_from !== null && $promoCode->valid_from->isFuture() => 'Promo code is not valid yet.',
            $promoCode->valid_until !== null && $promoCode->valid_until->isPast() => 'Promo code has expired.',
            $promoCode->max_uses !== null && $promoCode->used_count >= $promoCode->max_uses => 'Promo code usage limit is reached.',
            default => null,
        };
        if ($error !== null) {
            throw ValidationException::withMessages(['promo_code' => $error]);
        }

        return $promoCode;
    }
}
