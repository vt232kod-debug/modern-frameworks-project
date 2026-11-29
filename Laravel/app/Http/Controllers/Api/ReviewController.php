<?php

namespace App\Http\Controllers\Api;

use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Clients write reviews for themselves and see approved reviews plus their own;
 * managers moderate (is_approved) and see all reviews.
 */
class ReviewController extends ApiController
{
    private const RELATIONS = ['movie:id,title', 'customer:id,first_name,last_name'];

    public function index(Request $request): JsonResponse
    {
        $query = Review::with(self::RELATIONS);
        if (!$this->isStaff()) {
            $customerId = $this->user()->customer_id;
            $query->where(fn ($q) => $q->where('is_approved', true)->orWhere('customer_id', $customerId));
        }

        return $this->listResponse($request, $query, Review::FILTERS);
    }

    public function store(Request $request): JsonResponse
    {
        if (!$this->isStaff()) {
            $request->merge(['customer_id' => $this->ownCustomerId()]);
        }
        $data = $this->validatePayload($request, $this->rules());
        if (!$this->isStaff()) {
            unset($data['is_approved']); // a client's review waits for moderation
        }

        return response()->json(Review::create($data)->load(self::RELATIONS), 201);
    }

    public function show(Review $review): JsonResponse
    {
        if (!$review->is_approved) {
            $this->authorizeOwner($review->customer_id, 'This review is not approved yet.');
        }

        return response()->json($review->load(self::RELATIONS));
    }

    public function update(Request $request, Review $review): JsonResponse
    {
        $this->authorizeOwner($review->customer_id, 'You can edit only your own reviews.');
        $rules = $this->rules($review);
        if (!$this->isStaff()) {
            // A client changes only the text and rating; the edited review goes back to moderation
            $rules = array_intersect_key($rules, array_flip(['rating', 'comment']));
        }
        $data = $this->validatePayload($request, $rules);
        if (!$this->isStaff()) {
            $data['is_approved'] = false;
        }
        $review->update($data);

        return response()->json($review->load(self::RELATIONS));
    }

    public function destroy(Review $review): JsonResponse
    {
        $this->authorizeOwner($review->customer_id, 'You can delete only your own reviews.');
        $review->delete();

        return response()->json(null, 204);
    }

    private function rules(?Review $review = null): array
    {
        $movieId = request('movie_id', $review?->movie_id);

        return [
            'movie_id' => ['required', 'integer', 'exists:movies,id'],
            'customer_id' => [
                'required', 'integer', 'exists:customers,id',
                Rule::unique('reviews')->where('movie_id', $movieId)->ignore($review),
            ],
            'rating' => ['required', 'integer', 'between:1,10'],
            'comment' => ['nullable', 'string', 'max:2000'],
            'is_approved' => ['sometimes', 'boolean'],
        ];
    }
}
