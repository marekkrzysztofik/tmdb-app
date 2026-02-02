<?php

namespace App\Http\Controllers;


use App\Http\Controllers\Controller;
use App\Http\Resources\SerieResource;
use App\Models\Serie;
use Illuminate\Http\Request;

class SerieController extends Controller
{
    public function index(Request $request)
    {
        $perPage = min((int) $request->query('per_page', 15), 50);

        $series = Serie::with(['translations', 'genres.translations'])
            ->orderBy('id')
            ->paginate($perPage);

        return SerieResource::collection($series);
    }

    public function show(Serie $serie): SerieResource
    {
        $serie->load(['translations', 'genres.translations']);

        return new SerieResource($serie);
    }
}
