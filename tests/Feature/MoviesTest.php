<?php

use App\Models\Genre;
use App\Models\GenreTranslation;
use App\Models\Movie;
use App\Models\MovieTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists movies with pagination', function () {
    $m1 = Movie::query()->create(['tmdb_id' => 101]);
    $m2 = Movie::query()->create(['tmdb_id' => 102]);
    $m3 = Movie::query()->create(['tmdb_id' => 103]);

    foreach ([$m1, $m2, $m3] as $movie) {
        MovieTranslation::query()->create([
            'movie_id' => $movie->id,
            'locale'   => 'en',
            'title'    => "Movie {$movie->tmdb_id}",
            'overview' => null,
        ]);
    }

    $res = $this->withHeader('Accept-Language', 'en')
        ->getJson('/api/movies?per_page=2');

    $res->assertOk()
        ->assertJsonStructure([
            'data',
            'links' => ['first', 'last', 'prev', 'next'],
            'meta'  => ['current_page', 'from', 'last_page', 'path', 'per_page', 'to', 'total'],
        ]);

    expect($res->json('meta.per_page'))->toBe(2);
    expect(count($res->json('data')))->toBe(2);

    // orderBy('id') => rosnąco
    $ids = array_column($res->json('data'), 'id');
    expect($ids)->toBe([$m1->id, $m2->id]);
});

it('returns single movie translated using Accept-Language', function () {
    $movie = Movie::query()->create(['tmdb_id' => 999]);

    MovieTranslation::query()->create([
        'movie_id' => $movie->id,
        'locale'   => 'en',
        'title'    => 'English title',
        'overview' => 'English overview',
    ]);

    MovieTranslation::query()->create([
        'movie_id' => $movie->id,
        'locale'   => 'pl',
        'title'    => 'Polski tytuł',
        'overview' => 'Polski opis',
    ]);

    $res = $this->withHeader('Accept-Language', 'pl')
        ->getJson("/api/movies/{$movie->id}");

    $res->assertOk()
        ->assertJsonPath('data.id', $movie->id)
        ->assertJsonPath('data.title', 'Polski tytuł')
        ->assertJsonPath('data.overview', 'Polski opis');
});

it('returns genres translated to requested language', function () {
    $movie = Movie::query()->create(['tmdb_id' => 555]);

    MovieTranslation::query()->create([
        'movie_id' => $movie->id,
        'locale'   => 'pl',
        'title'    => 'Film PL',
        'overview' => null,
    ]);

    $genre = Genre::query()->create(['tmdb_id' => 28]);

    GenreTranslation::query()->create([
        'genre_id' => $genre->id,
        'locale'   => 'pl',
        'name'     => 'Akcja',
    ]);

    $movie->genres()->attach($genre->id);

    $res = $this->withHeader('Accept-Language', 'pl')
        ->getJson("/api/movies/{$movie->id}");

    $res->assertOk();

    $genres = $res->json('data.genres') ?? [];
    $names = array_map(fn($g) => $g['name'] ?? null, $genres);

    expect($names)->toContain('Akcja');
});

it('falls back to en when unsupported language is requested', function () {
    $movie = Movie::query()->create(['tmdb_id' => 1000]);

    MovieTranslation::query()->create([
        'movie_id' => $movie->id,
        'locale'   => 'en',
        'title'    => 'English title',
        'overview' => 'English overview',
    ]);

    $res = $this->withHeader('Accept-Language', 'fr')
        ->getJson("/api/movies/{$movie->id}");

    $res->assertOk()
        ->assertJsonPath('data.title', 'English title')
        ->assertJsonPath('data.overview', 'English overview');
});
