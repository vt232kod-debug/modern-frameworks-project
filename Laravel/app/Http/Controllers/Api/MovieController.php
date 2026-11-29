<?php

namespace App\Http\Controllers\Api;

use App\Models\Movie;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MovieController extends ApiController
{
    private const RELATIONS = ['genres:id,name', 'actors:id,first_name,last_name'];

    public function index(Request $request): JsonResponse
    {
        $query = $this->withRating(Movie::with(self::RELATIONS));

        // Filters by related records: ?genre_id=3, ?actor_id=7
        foreach (['genre_id' => 'genres', 'actor_id' => 'actors'] as $param => $relation) {
            $value = $request->query($param);
            if ($value === null || $value === '') {
                continue;
            }
            if (!is_string($value) || !ctype_digit($value)) {
                abort(400, "Filter \"$param\" must be an integer.");
            }
            $query->whereHas($relation, fn (Builder $q) => $q->whereKey((int) $value));
        }

        return $this->listResponse($request, $query, Movie::FILTERS);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatePayload($request, $this->rules());
        $movie = DB::transaction(function () use ($data) {
            $movie = Movie::create($data);
            $this->syncRelations($movie, $data);

            return $movie;
        });

        return response()->json($this->load($movie), 201);
    }

    public function show(Movie $movie): JsonResponse
    {
        return response()->json($this->load($movie));
    }

    public function update(Request $request, Movie $movie): JsonResponse
    {
        $data = $this->validatePayload($request, $this->rules());
        DB::transaction(function () use ($movie, $data) {
            $movie->update($data);
            $this->syncRelations($movie, $data);
        });

        return response()->json($this->load($movie));
    }

    public function destroy(Movie $movie): JsonResponse
    {
        $movie->delete();

        return response()->json(null, 204);
    }

    /** genre_ids: [1, 2]; actors: [{"id": 5, "character_name": "Paul"}] */
    private function syncRelations(Movie $movie, array $data): void
    {
        if (array_key_exists('genre_ids', $data)) {
            $movie->genres()->sync($data['genre_ids']);
        }
        if (array_key_exists('actors', $data)) {
            $movie->actors()->sync(collect($data['actors'])->mapWithKeys(
                fn (array $a) => [$a['id'] => ['character_name' => $a['character_name'] ?? null]]
            )->all());
        }
    }

    private function load(Movie $movie): Movie
    {
        $movie->load(self::RELATIONS);
        $approved = $movie->reviews()->where('is_approved', true);
        $movie->setAttribute('rating', ($avg = $approved->avg('rating')) !== null ? round((float) $avg, 1) : null);
        $movie->setAttribute('reviews_count', $approved->count());

        return $movie;
    }

    /** Average rating of approved reviews */
    private function withRating(Builder $query): Builder
    {
        return $query
            ->withAvg(['reviews as rating' => fn ($q) => $q->where('is_approved', true)], 'rating')
            ->withCount(['reviews as reviews_count' => fn ($q) => $q->where('is_approved', true)]);
    }

    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'duration_minutes' => ['required', 'integer', 'min:1'],
            'release_date' => ['nullable', 'date_format:Y-m-d'],
            'age_rating' => ['nullable', Rule::in(Movie::AGE_RATINGS)],
            'genre_ids' => ['array'],
            'genre_ids.*' => ['integer', 'distinct', 'exists:genres,id'],
            'actors' => ['array'],
            'actors.*.id' => ['required', 'integer', 'distinct', 'exists:actors,id'],
            'actors.*.character_name' => ['nullable', 'string', 'max:150'],
        ];
    }
}
