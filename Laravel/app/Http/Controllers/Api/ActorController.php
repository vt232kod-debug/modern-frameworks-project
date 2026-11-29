<?php

namespace App\Http\Controllers\Api;

use App\Models\Actor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActorController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        return $this->listResponse($request, Actor::query(), Actor::FILTERS);
    }

    public function store(Request $request): JsonResponse
    {
        $actor = Actor::create($this->validatePayload($request, $this->rules()));

        return response()->json($actor, 201);
    }

    public function show(Actor $actor): JsonResponse
    {
        return response()->json($actor->load('movies:id,title'));
    }

    public function update(Request $request, Actor $actor): JsonResponse
    {
        $actor->update($this->validatePayload($request, $this->rules($actor)));

        return response()->json($actor);
    }

    public function destroy(Actor $actor): JsonResponse
    {
        $actor->delete();

        return response()->json(null, 204);
    }

    private function rules(?Actor $actor = null): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'birth_date' => ['nullable', 'date_format:Y-m-d', 'before:today'],
            'country' => ['nullable', 'string', 'max:100'],
            'biography' => ['nullable', 'string'],
        ];
    }
}
