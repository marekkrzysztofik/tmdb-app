<?php

namespace App\Jobs;

use App\Exceptions\Tmdb\TmdbAuthException;
use App\Models\Genre;
use App\Models\GenreTranslation;
use App\Services\TmdbClient;
use App\Support\Locales;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class SyncGenresJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;
    public bool $failOnTimeout = true;

    public function backoff(): array
    {
        return [60, 180, 600];
    }

    public function handle(TmdbClient $tmdb): void
    {
        try {
            $this->syncAll($tmdb);
        } catch (TmdbAuthException $e) {
            report($e);
            $this->fail($e);
        }
    }

    private function syncAll(TmdbClient $tmdb): void
    {
        $locales = Locales::configured();
        $contentTypes = ['movie', 'tv'];

        foreach ($contentTypes as $contentType) {
            foreach ($locales as $locale) {
                $this->syncFor($tmdb, $contentType, (string) $locale);
            }
        }
    }

    private function syncFor(TmdbClient $tmdb, string $contentType, string $locale): void
    {
        $items = $tmdb->genres($contentType, $locale);
        if ($items === []) {
            return;
        }

        $rows = [];

        foreach ($items as $genreData) {
            $tmdbGenreId = (int) ($genreData['id'] ?? 0);
            if ($tmdbGenreId === 0) {
                continue;
            }

            $name = (string) ($genreData['name'] ?? '');
            if ($name === '') {
                continue;
            }

            $rows[] = [
                'tmdb_id' => $tmdbGenreId,
                'name'    => $name,
            ];
        }

        if ($rows === []) {
            return;
        }

        DB::transaction(function () use ($rows, $locale): void {
            foreach ($rows as $row) {
                $genre = Genre::updateOrCreate(
                    ['tmdb_id' => $row['tmdb_id']],
                    []
                );

                GenreTranslation::updateOrCreate(
                    ['genre_id' => $genre->id, 'locale' => $locale],
                    ['name' => $row['name']]
                );
            }
        });
    }

    public function failed(\Throwable $e): void
    {
        report($e);
    }
}
