<?php

namespace App\Http\Controllers\Api;

use App\Models\Genre;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GenreController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        return $this->listResponse($request, Genre::query()->withCount('movies'), Genre::FILTERS);
    }

    public function store(Request $request): JsonResponse
    {
        $genre = Genre::create($this->validatePayload($request, $this->rules()));

        return response()->json($genre, 201);
    }

    public function show(Genre $genre): JsonResponse
    {
        return response()->json($genre->loadCount('movies'));
    }

    public function update(Request $request, Genre $genre): JsonResponse
    {
        $genre->update($this->validatePayload($request, $this->rules($genre)));

        return response()->json($genre);
    }

    public function destroy(Genre $genre): JsonResponse
    {
        $genre->delete();

        return response()->json(null, 204);
    }

    private function rules(?Genre $genre = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('genres')->ignore($genre)],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
