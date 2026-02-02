<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Resources\GenreResource;
use App\Models\Genre;
use Illuminate\Http\Request;

class GenreController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min((int) $request->query('per_page', 15), 50);

        $genres = Genre::with(['translations'])
            ->orderBy('id')
            ->paginate($perPage);

        return GenreResource::collection($genres);
    }

    public function show(Genre $genre)
    {
        $genre->load(['translations']);

        return new GenreResource($genre);
    }
}
