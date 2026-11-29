<?php

namespace App\Http\Controllers\Api;

use App\Models\Customer;
use App\Models\Screening;
use App\Models\Ticket;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Clients see and buy only their own tickets; managers and admins work with all tickets.
 */
class TicketController extends ApiController
{
    private const RELATIONS = [
        'screening:id,movie_id,hall_id,starts_at',
        'screening.movie:id,title',
        'screening.hall:id,name',
        'customer:id,first_name,last_name,email',
        'order:id,status,total',
    ];

    public function index(Request $request): JsonResponse
    {
        $query = Ticket::with(self::RELATIONS);
        if (!$this->isStaff()) {
            $query->where('customer_id', $this->ownCustomerId());
        }

        return $this->listResponse($request, $query, Ticket::FILTERS);
    }

    /**
     * A client buys a ticket through a one-seat order (OrderService): customer, price and status
     * are set by the service. Staff may create a ticket directly (e.g. a complimentary one).
     */
    public function store(Request $request, OrderService $orders): JsonResponse
    {
        if (!$this->isStaff()) {
            $data = $request->validate([
                'screening_id' => ['required', 'integer', 'exists:screenings,id'],
                'seat_row' => ['required', 'integer', 'min:1'],
                'seat_number' => ['required', 'integer', 'min:1'],
                'promo_code' => ['nullable', 'string', 'max:50'],
            ]);
            $order = $orders->create(
                Customer::findOrFail($this->ownCustomerId()),
                Screening::findOrFail($data['screening_id']),
                [['row' => (int) $data['seat_row'], 'number' => (int) $data['seat_number']]],
                $data['promo_code'] ?? null,
            );

            return response()->json($order->tickets()->firstOrFail()->load(self::RELATIONS), 201);
        }

        $ticket = Ticket::create($this->validateTicket($request));

        return response()->json($ticket->load(self::RELATIONS), 201);
    }

    public function show(Ticket $ticket): JsonResponse
    {
        $this->authorizeOwner($ticket->customer_id, 'You can view only your own tickets.');

        return response()->json($ticket->load(self::RELATIONS));
    }

    public function update(Request $request, Ticket $ticket): JsonResponse
    {
        $ticket->update($this->validateTicket($request, $ticket));

        return response()->json($ticket->load(self::RELATIONS));
    }

    public function destroy(Ticket $ticket): JsonResponse
    {
        $ticket->delete();

        return response()->json(null, 204);
    }

    private function validateTicket(Request $request, ?Ticket $ticket = null): array
    {
        // For PATCH the seat may be checked against values already stored in the ticket
        $screeningId = $request->input('screening_id', $ticket?->screening_id);
        $seatRow = $request->input('seat_row', $ticket?->seat_row);

        $data = $this->validatePayload($request, [
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'screening_id' => ['required', 'integer', 'exists:screenings,id'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'seat_row' => ['required', 'integer', 'min:1'],
            'seat_number' => [
                'required', 'integer', 'min:1',
                Rule::unique('tickets')
                    ->where('screening_id', $screeningId)
                    ->where('seat_row', $seatRow)
                    ->where(fn ($q) => $q->where('status', '!=', Ticket::STATUS_CANCELLED))
                    ->ignore($ticket),
            ],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'status' => ['sometimes', 'required', Rule::in(Ticket::STATUSES)],
        ]);

        $hall = Screening::with('hall')->find($screeningId)?->hall;
        $errors = [];
        if ($hall !== null && ($data['seat_row'] ?? $ticket?->seat_row) > $hall->rows_count) {
            $errors['seat_row'] = "Hall \"{$hall->name}\" has only {$hall->rows_count} rows.";
        }
        if ($hall !== null && ($data['seat_number'] ?? $ticket?->seat_number) > $hall->seats_per_row) {
            $errors['seat_number'] = "Hall \"{$hall->name}\" has only {$hall->seats_per_row} seats per row.";
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $data;
    }
}
