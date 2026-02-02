<?php

use App\Http\Controllers\GenreController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\SerieController;
use Illuminate\Support\Facades\Route;

Route::apiResource('movies', MovieController::class)->only(['index', 'show']);
Route::apiResource('series', SerieController::class)
    ->parameters(['series' => 'serie'])->only(['index', 'show']);
Route::apiResource('genres', GenreController::class)->only(['index', 'show']);
