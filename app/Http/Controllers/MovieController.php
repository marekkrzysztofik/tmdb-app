<?php

namespace App\Http\Controllers;


use App\Http\Controllers\Controller;
use App\Http\Resources\MovieResource;
use App\Models\Movie;
use Illuminate\Http\Request;

class MovieController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min((int) $request->query('per_page', 15), 50);

        $movies = Movie::with(['translations', 'genres.translations'])
            ->orderBy('id')
            ->paginate($perPage);

        return MovieResource::collection($movies);
    }

    public function show(Movie $movie)
    {
        $movie->load(['translations', 'genres.translations']);
        return new MovieResource($movie);
    }
}
