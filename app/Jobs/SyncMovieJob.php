<?php

namespace App\Jobs;

use App\Models\Genre;
use App\Models\Movie;
use App\Models\MovieTranslation;
use App\Services\TmdbClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class SyncMovieJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 60;
    public bool $failOnTimeout = true;

    public function __construct(
        private readonly int $tmdbMovieId,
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
            $this->tmdbMovieId,
            $this->translationLocales
        );

        DB::transaction(function () use ($englishText, $genreIds, $translations): void {
            $movie = $this->saveMovie($this->tmdbMovieId, $this->englishData);

            $movie->genres()->sync($genreIds);

            $this->saveTranslation(
                $movie->id,
                'en',
                $englishText['title'],
                $englishText['overview']
            );

            foreach ($this->translationLocales as $locale) {
                $translation = $translations[$locale] ?? [];

                $title = $translation['title'] ?? $englishText['title'];
                $overview = $translation['overview'] ?? $englishText['overview'];

                $this->saveTranslation($movie->id, $locale, $title, $overview);
            }
        });
    }

    private function saveMovie(int $tmdbMovieId, array $englishData): Movie
    {
        return Movie::updateOrCreate(
            ['tmdb_id' => $tmdbMovieId],
            [
                'release_date' => $englishData['release_date'],
                'vote_average' => $englishData['vote_average'],
                'vote_count'   => $englishData['vote_count'],
            ]
        );
    }

    private function saveTranslation(
        int $movieId,
        string $locale,
        string $title,
        ?string $overview
    ): void {
        MovieTranslation::updateOrCreate(
            ['movie_id' => $movieId, 'locale' => $locale],
            ['title' => $title, 'overview' => $overview]
        );
    }

    private function getEnglishText(array $englishData): array
    {
        return [
            'title'    => $englishData['title'],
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
        int $tmdbMovieId,
        array $locales
    ): array {
        if ($locales === []) {
            return [];
        }

        $translationRows = $tmdb->movieTranslations($tmdbMovieId);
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
                'title'    => (($text['title'] ?? '') ?: null),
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
