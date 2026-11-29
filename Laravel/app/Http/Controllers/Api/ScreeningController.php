<?php

namespace App\Http\Controllers\Api;

use App\Models\Screening;
use App\Services\PricingService;
use App\Services\SeatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ScreeningController extends ApiController
{
    private const RELATIONS = ['movie:id,title,duration_minutes', 'hall:id,cinema_id,name,type', 'hall.cinema:id,name,city'];

    public function index(Request $request): JsonResponse
    {
        return $this->listResponse($request, Screening::with(self::RELATIONS), Screening::FILTERS);
    }

    /**
     * GET /api/screenings/{id}/seats: seat map with free/taken seats and the ticket price.
     */
    public function seats(Screening $screening, SeatService $seats, PricingService $pricing): JsonResponse
    {
        $screening->load(self::RELATIONS);

        return response()->json([
            'screening' => $screening,
            'ticket_price' => $pricing->ticketPrice($screening),
            ...$seats->seatMap($screening),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $screening = Screening::create($this->validatePayload($request, $this->rules()));

        return response()->json($screening->load(self::RELATIONS), 201);
    }

    public function show(Screening $screening): JsonResponse
    {
        return response()->json($screening->load(self::RELATIONS));
    }

    public function update(Request $request, Screening $screening): JsonResponse
    {
        $screening->update($this->validatePayload($request, $this->rules()));

        return response()->json($screening->load(self::RELATIONS));
    }

    public function destroy(Screening $screening): JsonResponse
    {
        $screening->delete();

        return response()->json(null, 204);
    }

    private function rules(): array
    {
        return [
            'movie_id' => ['required', 'integer', 'exists:movies,id'],
            'hall_id' => ['required', 'integer', 'exists:halls,id'],
            'starts_at' => ['required', 'date_format:Y-m-d H:i'],
            'price' => ['required', 'numeric', 'min:0'],
            'language' => ['required', 'string', 'max:20'],
        ];
    }
}
