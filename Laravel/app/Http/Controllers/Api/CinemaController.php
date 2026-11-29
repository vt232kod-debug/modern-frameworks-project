<?php

namespace App\Http\Controllers\Api;

use App\Models\Cinema;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CinemaController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        return $this->listResponse($request, Cinema::query()->withCount('halls'), Cinema::FILTERS);
    }

    public function store(Request $request): JsonResponse
    {
        $cinema = Cinema::create($this->validatePayload($request, $this->rules()));

        return response()->json($cinema, 201);
    }

    public function show(Cinema $cinema): JsonResponse
    {
        return response()->json($cinema->loadCount('halls')->load('halls:id,cinema_id,name,type'));
    }

    public function update(Request $request, Cinema $cinema): JsonResponse
    {
        $cinema->update($this->validatePayload($request, $this->rules($cinema)));

        return response()->json($cinema);
    }

    public function destroy(Cinema $cinema): JsonResponse
    {
        $cinema->delete();

        return response()->json(null, 204);
    }

    private function rules(?Cinema $cinema = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('cinemas')->where('city', request('city', $cinema?->city))->ignore($cinema)],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'opens_at' => ['sometimes', 'date_format:H:i'],
            'closes_at' => ['sometimes', 'date_format:H:i'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
