<?php

namespace App\Http\Controllers\Api;

use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Clients see payments of their own orders; staff registers and corrects payments.
 */
class PaymentController extends ApiController
{
    private const RELATIONS = ['order:id,customer_id,status,total'];

    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(self::RELATIONS);
        if (!$this->isStaff()) {
            $query->whereHas('order', fn ($q) => $q->where('customer_id', $this->ownCustomerId()));
        }

        return $this->listResponse($request, $query, Payment::FILTERS);
    }

    /**
     * Registers a payment at the box office: {"order_id": 5, "method": "cash"}.
     * The amount is taken from the order.
     */
    public function store(Request $request, PaymentService $payments): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'method' => ['required', Rule::in(Payment::METHODS)],
        ]);
        $payment = $payments->pay(Order::findOrFail($data['order_id']), $data['method']);

        return response()->json($payment->load(self::RELATIONS), 201);
    }

    public function show(Payment $payment): JsonResponse
    {
        $this->authorizeOwner($payment->order?->customer_id, 'You can view only payments of your own orders.');

        return response()->json($payment->load(self::RELATIONS));
    }

    /** Manual correction of the method or status (e.g. a failed bank transfer) */
    public function update(Request $request, Payment $payment): JsonResponse
    {
        $payment->update($this->validatePayload($request, [
            'method' => ['required', Rule::in(Payment::METHODS)],
            'status' => ['required', Rule::in(Payment::STATUSES)],
        ]));

        return response()->json($payment->load(self::RELATIONS));
    }

    public function destroy(Payment $payment): JsonResponse
    {
        $payment->delete();

        return response()->json(null, 204);
    }
}
