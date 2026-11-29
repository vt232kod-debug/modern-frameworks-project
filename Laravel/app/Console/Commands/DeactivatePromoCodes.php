<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Cron job: switches off promo codes that are past their end date or used up.
 * Scheduled daily in routes/console.php.
 */
class DeactivatePromoCodes extends Command
{
    protected $signature = 'promo-codes:deactivate';

    protected $description = 'Deactivate expired or used up promo codes';

    public function handle(ReservationService $reservations): int
    {
        $count = $reservations->deactivateFinishedPromoCodes();
        $this->info("Deactivated promo codes: $count");
        if ($count > 0) {
            Log::info('promo-codes:deactivate', ['deactivated' => $count]);
        }

        return self::SUCCESS;
    }
}
