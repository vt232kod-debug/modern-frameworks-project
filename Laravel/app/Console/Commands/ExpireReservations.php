<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Cron job: releases seats of orders that were not paid within the reservation time.
 * Scheduled every five minutes in routes/console.php.
 */
class ExpireReservations extends Command
{
    protected $signature = 'orders:expire-reservations';

    protected $description = 'Expire unpaid orders whose reservation time is over and free their seats';

    public function handle(ReservationService $reservations): int
    {
        $count = $reservations->expireStaleOrders();
        $this->info("Expired orders: $count");
        if ($count > 0) {
            Log::info('orders:expire-reservations', ['expired' => $count]);
        }

        return self::SUCCESS;
    }
}
