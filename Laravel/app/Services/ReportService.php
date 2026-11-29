<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Sales statistics for managers.
 */
class ReportService
{
    /**
     * Orders, sold tickets and revenue per movie for orders paid in [from, to].
     */
    public function sales(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $orders = $this->paidOrders($from, $to)
            ->groupBy('movies.id', 'movies.title')
            ->get(['movies.id as movie_id', 'movies.title', DB::raw('COUNT(*) as orders'), DB::raw('SUM(orders.total) as revenue')]);

        $tickets = $this->paidOrders($from, $to)
            ->join('tickets', 'tickets.order_id', '=', 'orders.id')
            ->where('tickets.status', Ticket::STATUS_PAID)
            ->groupBy('movies.id')
            ->pluck(DB::raw('COUNT(*)'), 'movies.id');

        $movies = $orders
            ->map(fn ($row) => [
                'movie_id' => (int) $row->movie_id,
                'title' => $row->title,
                'orders' => (int) $row->orders,
                'tickets' => (int) ($tickets[$row->movie_id] ?? 0),
                'revenue' => round((float) $row->revenue, 2),
            ])
            ->sortByDesc('revenue')
            ->values();

        return [
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'totals' => [
                'orders' => $movies->sum('orders'),
                'tickets' => $movies->sum('tickets'),
                'revenue' => round($movies->sum('revenue'), 2),
            ],
            'movies' => $movies->all(),
        ];
    }

    private function paidOrders(CarbonImmutable $from, CarbonImmutable $to): Builder
    {
        return DB::table('orders')
            ->join('screenings', 'screenings.id', '=', 'orders.screening_id')
            ->join('movies', 'movies.id', '=', 'screenings.movie_id')
            ->where('orders.status', Order::STATUS_PAID)
            ->whereBetween('orders.paid_at', [$from->startOfDay(), $to->endOfDay()]);
    }
}
