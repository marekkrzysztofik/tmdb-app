<?php

use App\Models\Genre;
use App\Models\GenreTranslation;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lists genres in requested language', function () {
    $genre1 = Genre::query()->create(['tmdb_id' => 10]);
    $genre2 = Genre::query()->create(['tmdb_id' => 20]);

    GenreTranslation::query()->create([
        'genre_id' => $genre1->id,
        'locale'   => 'pl',
        'name'     => 'Akcja',
    ]);

    GenreTranslation::query()->create([
        'genre_id' => $genre2->id,
        'locale'   => 'pl',
        'name'     => 'Komedia',
    ]);

    $res = $this->withHeader('Accept-Language', 'pl')
        ->getJson('/api/genres?per_page=50');

    $res->assertOk();

    $names = array_map(fn($row) => $row['name'] ?? null, $res->json('data') ?? []);
    expect($names)->toContain('Akcja');
    expect($names)->toContain('Komedia');
});
