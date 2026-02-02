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

class SyncSeriesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 180;
    public bool $failOnTimeout = true;

    public function __construct(private int $seriesLimit = 10) {}

    public function backoff(): array
    {
        return [60, 180, 600];
    }

    public function handle(TmdbClient $tmdb): void
    {
        try {
            $this->dispatchSeries($tmdb);
        } catch (TmdbAuthException $e) {
            report($e);
            $this->fail($e);
        }
    }

    private function dispatchSeries(TmdbClient $tmdb): void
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

        $seenIds = [];
        $dispatched = 0;

        foreach ($this->popularSeries($tmdb, $englishLocale, 10, $stats) as $series) {
            $seriesId = $series['tmdbSeriesId'];

            if (isset($seenIds[$seriesId])) {
                $stats['duplicates']++;
                continue;
            }

            $seenIds[$seriesId] = true;

            SyncSerieJob::dispatch(
                tmdbSerieId: $seriesId,
                englishData: $series['snapshot'],
                translationLocales: $translationLocales
            );

            $dispatched++;

            if ($dispatched >= $this->seriesLimit) {
                break;
            }
        }

        $stats['unique_ids'] = count($seenIds);

        logger()->info('SyncSeriesJob summary', [
            'requested'  => $this->seriesLimit,
            'dispatched' => $dispatched,
            ...$stats,
        ]);
    }

    private function popularSeries(
        TmdbClient $tmdb,
        string $locale,
        int $maxPages,
        array &$stats
    ): \Generator {
        $page = 1;

        while ($page <= $maxPages) {
            $items = $tmdb->popularSeries($locale, $page++);
            if ($items === []) {
                break;
            }

            $stats['pages_used']++;

            foreach ($items as $rawSeries) {
                $series = $this->normalizeSeries($rawSeries);

                if ($series === null) {
                    $stats['skipped']++;
                    continue;
                }

                yield $series;
            }
        }
    }

    private function normalizeSeries(array $rawSeries): ?array
    {
        $id = (int) ($rawSeries['id'] ?? 0);
        if ($id === 0) {
            return null;
        }

        $name = $rawSeries['name'] ?: ($rawSeries['original_name'] ?? '');
        if ($name === '') {
            return null;
        }

        return [
            'tmdbSeriesId' => $id,
            'snapshot' => [
                'name'           => $name,
                'overview'       => $rawSeries['overview'] ?: null,
                'first_air_date' => $rawSeries['first_air_date'] ?? null,
                'vote_average'   => $rawSeries['vote_average'] ?? null,
                'vote_count'     => $rawSeries['vote_count'] ?? null,
                'genre_ids'      => array_map(
                    'intval',
                    (array) ($rawSeries['genre_ids'] ?? [])
                ),
            ],
        ];
    }

    public function failed(\Throwable $e): void
    {
        report($e);
    }
}
