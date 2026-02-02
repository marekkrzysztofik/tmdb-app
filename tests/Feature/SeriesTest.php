<?php

use App\Models\Genre;
use App\Models\GenreTranslation;
use App\Models\Serie;
use App\Models\SerieTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists series with pagination', function () {

    $s1 = Serie::query()->create(['tmdb_id' => 101]);
    $s2 = Serie::query()->create(['tmdb_id' => 102]);
    $s3 = Serie::query()->create(['tmdb_id' => 103]);

    foreach ([$s1, $s2, $s3] as $serie) {
        SerieTranslation::query()->create([
            'serie_id' => $serie->id,
            'locale'   => 'en',
            'name'     => "Serie {$serie->tmdb_id}",
            'overview' => null,
        ]);
    }

    $res = $this->withHeader('Accept-Language', 'en')
        ->getJson('/api/series?per_page=2');

    $res->assertOk()
        ->assertJsonStructure([
            'data',
            'links' => ['first', 'last', 'prev', 'next'],
            'meta'  => ['current_page', 'from', 'last_page', 'path', 'per_page', 'to', 'total'],
        ]);

    expect($res->json('meta.per_page'))->toBe(2);
    expect(count($res->json('data')))->toBe(2);
});

it('returns single series translated using Accept-Language', function () {

    $serie = Serie::query()->create(['tmdb_id' => 999]);

    SerieTranslation::query()->create([
        'serie_id' => $serie->id,
        'locale'   => 'en',
        'name'     => 'English name',
        'overview' => 'English overview',
    ]);

    SerieTranslation::query()->create([
        'serie_id' => $serie->id,
        'locale'   => 'pl',
        'name'     => 'Polska nazwa',
        'overview' => 'Polski opis',
    ]);

    $res = $this->withHeader('Accept-Language', 'pl')
        ->getJson("/api/series/{$serie->id}");

    $res->assertOk()
        ->assertJsonPath('data.id', $serie->id)
        ->assertJsonPath('data.name', 'Polska nazwa')
        ->assertJsonPath('data.overview', 'Polski opis');
});

it('returns genres translated to requested language', function () {
    $serie = Serie::query()->create(['tmdb_id' => 555]);

    SerieTranslation::query()->create([
        'serie_id' => $serie->id,
        'locale'   => 'pl',
        'name'     => 'Serial PL',
        'overview' => null,
    ]);

    $genre = Genre::query()->create(['tmdb_id' => 28]);

    GenreTranslation::query()->create([
        'genre_id' => $genre->id,
        'locale'   => 'pl',
        'name'     => 'Akcja',
    ]);

    $serie->genres()->attach($genre->id);

    $res = $this->withHeader('Accept-Language', 'pl')
        ->getJson("/api/series/{$serie->id}");

    $res->assertOk();

    $genres = $res->json('data.genres') ?? [];
    $names = array_map(fn($g) => $g['name'] ?? null, $genres);

    expect($names)->toContain('Akcja');
});
