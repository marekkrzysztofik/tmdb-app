<?php

namespace App\Jobs;

use App\Models\Genre;
use App\Models\Serie;
use App\Models\SerieTranslation;
use App\Services\TmdbClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class SyncSerieJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;
    public bool $failOnTimeout = true;

    public function __construct(
        private readonly int $tmdbSerieId,
        private readonly array $englishData,          
        private readonly array $translationLocales
    ) {}

    public function backoff(): array
    {
        return [30, 90, 300];
    }

    public function handle(TmdbClient $tmdb): void
    {
        $englishText = $this->getEnglishText($this->englishData);
        $genreIds = $this->getGenreIds($this->englishData);

        $translations = $this->fetchTranslations(
            $tmdb,
            $this->tmdbSerieId,
            $this->translationLocales
        );

        DB::transaction(function () use ($englishText, $genreIds, $translations): void {
            $serie = $this->saveSerie($this->tmdbSerieId, $this->englishData);

            $serie->genres()->sync($genreIds);

            $this->saveTranslation(
                $serie->id,
                'en',
                $englishText['name'],
                $englishText['overview']
            );

            foreach ($this->translationLocales as $locale) {
                $translation = $translations[$locale] ?? [];

                $name = $translation['name'] ?? $englishText['name'];
                $overview = $translation['overview'] ?? $englishText['overview'];

                $this->saveTranslation($serie->id, $locale, $name, $overview);
            }
        });
    }

    private function saveSerie(int $tmdbSerieId, array $englishData): Serie
    {
        return Serie::updateOrCreate(
            ['tmdb_id' => $tmdbSerieId],
            [
                'first_air_date' => $englishData['first_air_date'],
                'vote_average'   => $englishData['vote_average'],
                'vote_count'     => $englishData['vote_count'],
            ]
        );
    }

    private function saveTranslation(
        int $serieId,
        string $locale,
        string $name,
        ?string $overview
    ): void {
        SerieTranslation::updateOrCreate(
            ['serie_id' => $serieId, 'locale' => $locale],
            ['name' => $name, 'overview' => $overview]
        );
    }

    private function getEnglishText(array $englishData): array
    {
        return [
            'name'     => $englishData['name'],
            'overview' => $englishData['overview'],
        ];
    }

    private function getGenreIds(array $englishData): array
    {
        $tmdbGenreIds = (array) ($englishData['genre_ids'] ?? []);
        if ($tmdbGenreIds === []) {
            return [];
        }

        return Genre::whereIn('tmdb_id', $tmdbGenreIds)
            ->pluck('id')
            ->all();
    }

    private function fetchTranslations(
        TmdbClient $tmdb,
        int $tmdbSerieId,
        array $locales
    ): array {
        if ($locales === []) {
            return [];
        }

        $translationRows = $tmdb->seriesTranslations($tmdbSerieId);
        $translations = [];

        // TMDB potrafi zwracać wiele wpisów dla języka (różne regiony).
        // Dla zadania bierzemy tylko region “język==kraj” (pl-PL, de-DE), żeby uniknąć duplikatów.
        // Braki fallbackują na EN ze snapshotu.
        foreach ($translationRows as $row) {
            $locale = (string) ($row['iso_639_1'] ?? '');
            if ($locale === '' || !in_array($locale, $locales, true)) {
                continue;
            }

            $region = strtoupper((string) ($row['iso_3166_1'] ?? ''));
            if ($region !== strtoupper($locale)) {
                continue;
            }

            $text = $row['data'] ?? null;
            if (!is_array($text)) {
                continue;
            }

            $translations[$locale] = [
                'name'     => (($text['name'] ?? '') ?: null),
                'overview' => (($text['overview'] ?? '') ?: null),
            ];
        }

        return $translations;
    }

    public function failed(\Throwable $e): void
    {
        report($e);
    }
}
