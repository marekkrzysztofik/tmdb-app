<?php

namespace App\Jobs;

use App\Exceptions\Tmdb\TmdbAuthException;
use App\Services\TmdbClient;
use App\Support\Locales;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncMoviesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 180;
    public bool $failOnTimeout = true;

    public function __construct(private int $moviesLimit = 50) {}

    public function backoff(): array
    {
        return [60, 180, 600];
    }

    public function handle(TmdbClient $tmdb): void
    {
        try {
            $this->dispatchMovies($tmdb);
        } catch (TmdbAuthException $e) {
            report($e);
            $this->fail($e);
        }
    }

    private function dispatchMovies(TmdbClient $tmdb): void
    {
        $locales = Locales::configured();

        $englishLocale = Locales::EN;
        $translationLocales = Locales::nonEnglish($locales);

        $stats = [
            'pages_used' => 0,
            'duplicates' => 0,
            'skipped'    => 0,
            'unique_ids' => 0,
        ];

        $seen = [];
        $dispatched = 0;

        foreach ($this->popularMovies($tmdb, $englishLocale, 10, $stats) as $movie) {
            $movieId = $movie['tmdbMovieId'];

            if (isset($seen[$movieId])) {
                $stats['duplicates']++;
                continue;
            }

            $seen[$movieId] = true;

            SyncMovieJob::dispatch(
                tmdbMovieId: $movieId,
                englishData: $movie['snapshot'],
                translationLocales: $translationLocales
            );

            $dispatched++;

            if ($dispatched >= $this->moviesLimit) {
                break;
            }
        }

        $stats['unique_ids'] = count($seen);

        logger()->info('SyncMoviesJob summary', [
            'requested'  => $this->moviesLimit,
            'dispatched' => $dispatched,
            ...$stats,
        ]);
    }

    private function popularMovies(
        TmdbClient $tmdb,
        string $locale,
        int $maxPages,
        array &$stats
    ): \Generator {
        $page = 1;

        while ($page <= $maxPages) {
            $items = $tmdb->popularMovies($locale, $page++);
            if ($items === []) {
                break;
            }

            $stats['pages_used']++;

            foreach ($items as $rawMovie) {
                $movie = $this->normalizeMovie($rawMovie);

                if ($movie === null) {
                    $stats['skipped']++;
                    continue;
                }

                yield $movie;
            }
        }
    }

    private function normalizeMovie(array $rawMovie): ?array
    {
        $id = (int) ($rawMovie['id'] ?? 0);
        if ($id === 0) {
            return null;
        }

        $title = $rawMovie['title'] ?: ($rawMovie['original_title'] ?? '');
        if ($title === '') {
            return null;
        }

        return [
            'tmdbMovieId' => $id,
            'snapshot' => [
                'title'        => $title,
                'overview'     => $rawMovie['overview'] ?: null,
                'release_date' => $rawMovie['release_date'] ?? null,
                'vote_average' => $rawMovie['vote_average'] ?? null,
                'vote_count'   => $rawMovie['vote_count'] ?? null,
                'genre_ids'    => array_map(
                    'intval',
                    (array) ($rawMovie['genre_ids'] ?? [])
                ),
            ],
        ];
    }

    public function failed(\Throwable $e): void
    {
        report($e);
    }
}
