<?php

namespace App\Http\Controllers\Api;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Screening;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Orders are created and changed only through OrderService / PaymentService,
 * so amounts, ticket statuses and promo code usage always stay consistent.
 * Clients work only with their own orders.
 */
class OrderController extends ApiController
{
    private const RELATIONS = [
        'customer:id,first_name,last_name,email',
        'screening:id,movie_id,hall_id,starts_at',
        'screening.movie:id,title',
        'screening.hall:id,name,type',
        'promoCode:id,code,discount_type,discount_value',
        'tickets:id,order_id,seat_row,seat_number,price,status',
        'payments:id,order_id,amount,method,status,transaction_ref,processed_at',
    ];

    public function index(Request $request): JsonResponse
    {
        $query = Order::with(self::RELATIONS)->withCount('tickets');
        if (!$this->isStaff()) {
            $query->where('customer_id', $this->ownCustomerId());
        }

        return $this->listResponse($request, $query, Order::FILTERS);
    }

    /**
     * {"screening_id": 1, "seats": [{"row": 3, "number": 5}], "promo_code": "WELCOME10"}
     * Staff may also pass "customer_id" to create an order for any customer.
     */
    public function store(Request $request, OrderService $orders): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => [Rule::requiredIf($this->isStaff()), 'integer', 'exists:customers,id'],
            'screening_id' => ['required', 'integer', 'exists:screenings,id'],
            'seats' => ['required', 'array', 'min:1', 'max:10'],
            'seats.*.row' => ['required', 'integer', 'min:1'],
            'seats.*.number' => ['required', 'integer', 'min:1'],
            'promo_code' => ['nullable', 'string', 'max:50'],
        ]);
        $customerId = $this->isStaff() ? (int) $data['customer_id'] : $this->ownCustomerId();

        $order = $orders->create(
            Customer::findOrFail($customerId),
            Screening::findOrFail($data['screening_id']),
            array_map(fn (array $s) => ['row' => (int) $s['row'], 'number' => (int) $s['number']], $data['seats']),
            $data['promo_code'] ?? null,
        );

        return response()->json($order->load(self::RELATIONS), 201);
    }

    public function show(Order $order): JsonResponse
    {
        $this->authorizeOwner($order->customer_id, 'You can view only your own orders.');

        return response()->json($order->load(self::RELATIONS));
    }

    /**
     * Staff changes the order state: {"status": "paid", "method": "cash"} or {"status": "cancelled"}.
     */
    public function update(Request $request, Order $order, OrderService $orders, PaymentService $payments): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Order::STATUS_PAID, Order::STATUS_CANCELLED])],
            'method' => ['required_if:status,'.Order::STATUS_PAID, Rule::in(Payment::METHODS)],
        ]);

        if ($data['status'] === Order::STATUS_PAID) {
            $payments->pay($order, $data['method']);
        } else {
            $orders->cancel($order, $payments);
        }

        return response()->json($order->refresh()->load(self::RELATIONS));
    }

    public function destroy(Order $order): JsonResponse
    {
        $order->delete();

        return response()->json(null, 204);
    }

    /**
     * POST /api/orders/{id}/pay {"method": "card"}: pays a pending order.
     */
    public function pay(Request $request, Order $order, PaymentService $payments): JsonResponse
    {
        $this->authorizeOwner($order->customer_id, 'You can pay only your own orders.');
        $data = $request->validate(['method' => ['required', Rule::in(Payment::METHODS)]]);
        $payment = $payments->pay($order, $data['method']);

        return response()->json(['payment' => $payment, 'order' => $order->refresh()->load(self::RELATIONS)]);
    }

    /**
     * POST /api/orders/{id}/cancel: cancels a pending or paid order (a paid one is refunded).
     */
    public function cancel(Order $order, OrderService $orders, PaymentService $payments): JsonResponse
    {
        $this->authorizeOwner($order->customer_id, 'You can cancel only your own orders.');
        $orders->cancel($order, $payments);

        return response()->json($order->refresh()->load(self::RELATIONS));
    }
}
