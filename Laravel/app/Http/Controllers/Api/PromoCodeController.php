<?php

namespace App\Http\Controllers\Api;

use App\Models\PromoCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromoCodeController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        return $this->listResponse($request, PromoCode::query(), PromoCode::FILTERS);
    }

    public function store(Request $request): JsonResponse
    {
        $promoCode = PromoCode::create($this->validatePayload($request, $this->rules()));

        return response()->json($promoCode->refresh(), 201);
    }

    public function show(PromoCode $promoCode): JsonResponse
    {
        return response()->json($promoCode->loadCount('orders'));
    }

    public function update(Request $request, PromoCode $promoCode): JsonResponse
    {
        $promoCode->update($this->validatePayload($request, $this->rules($promoCode)));

        return response()->json($promoCode);
    }

    public function destroy(PromoCode $promoCode): JsonResponse
    {
        $promoCode->delete();

        return response()->json(null, 204);
    }

    private function rules(?PromoCode $promoCode = null): array
    {
        return [
            'code' => ['required', 'string', 'alpha_dash', 'max:50', Rule::unique('promo_codes')->ignore($promoCode)],
            'discount_type' => ['required', Rule::in(PromoCode::TYPES)],
            'discount_value' => [
                'required', 'numeric', 'gt:0',
                Rule::when(request('discount_type', $promoCode?->discount_type) === PromoCode::TYPE_PERCENT, ['max:100']),
            ],
            'valid_from' => ['nullable', 'date_format:Y-m-d H:i'],
            'valid_until' => ['nullable', 'date_format:Y-m-d H:i', Rule::when(request()->filled('valid_from'), ['after:valid_from'])],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
