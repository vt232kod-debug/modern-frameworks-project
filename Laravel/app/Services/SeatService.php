<?php

namespace App\Services;

use App\Models\Screening;
use App\Models\Ticket;
use Illuminate\Validation\ValidationException;

/**
 * Seats of a screening: hall bounds, availability and the seat map.
 */
class SeatService
{
    /**
     * @param array<int, array{row: int, number: int}> $seats
     */
    public function assertSeatsAvailable(Screening $screening, array $seats): void
    {
        $hall = $screening->hall;
        $errors = [];
        $requested = [];

        foreach ($seats as $i => $seat) {
            $key = "{$seat['row']}:{$seat['number']}";
            if (isset($requested[$key])) {
                $errors["seats.$i"] = "Seat row {$seat['row']}, number {$seat['number']} is requested twice.";
            }
            $requested[$key] = true;

            if ($seat['row'] > $hall->rows_count || $seat['number'] > $hall->seats_per_row) {
                $errors["seats.$i"] = "Hall \"{$hall->name}\" has {$hall->rows_count} rows of {$hall->seats_per_row} seats.";
            }
        }

        $taken = $this->takenSeats($screening);
        foreach ($seats as $i => $seat) {
            if (isset($taken["{$seat['row']}:{$seat['number']}"])) {
                $errors["seats.$i"] = "Seat row {$seat['row']}, number {$seat['number']} is already taken.";
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @return array<string, true> "row:number" => true for every reserved or paid seat
     */
    public function takenSeats(Screening $screening): array
    {
        return Ticket::where('screening_id', $screening->id)
            ->where('status', '!=', Ticket::STATUS_CANCELLED)
            ->get(['seat_row', 'seat_number'])
            ->mapWithKeys(fn (Ticket $t) => ["{$t->seat_row}:{$t->seat_number}" => true])
            ->all();
    }

    /**
     * @return array{rows: int, seats_per_row: int, free: int, taken: int, map: array<int, array<int, bool>>}
     *         map[row][number] = true when the seat is free
     */
    public function seatMap(Screening $screening): array
    {
        $hall = $screening->hall;
        $taken = $this->takenSeats($screening);
        $map = [];
        for ($row = 1; $row <= $hall->rows_count; $row++) {
            for ($number = 1; $number <= $hall->seats_per_row; $number++) {
                $map[$row][$number] = !isset($taken["$row:$number"]);
            }
        }

        return [
            'rows' => $hall->rows_count,
            'seats_per_row' => $hall->seats_per_row,
            'free' => $hall->capacity - count($taken),
            'taken' => count($taken),
            'map' => $map,
        ];
    }
}
