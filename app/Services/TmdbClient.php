<?php

namespace App\Services;

use App\Exceptions\Tmdb\TmdbAuthException;
use App\Exceptions\Tmdb\TmdbException;
use App\Exceptions\Tmdb\TmdbRateLimitException;
use App\Exceptions\Tmdb\TmdbUnavailableException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

class TmdbClient
{
    private function http(): PendingRequest
    {
        return Http::baseUrl(config('tmdb.base_url'))
            ->acceptJson()
            ->timeout(20)
            ->withQueryParameters([
                'api_key' => config('tmdb.api_key'),
            ]);
    }

    private function request(string $url, array $query = [], ?string $jsonKey = null): array
    {
        try {
            $res = $this->http()->get($url, $query)->throw();

            if ($jsonKey === null) {
                return $res->json() ?? [];
            }

            $value = $res->json($jsonKey);
            return is_array($value) ? $value : [];
        } catch (RequestException $e) {
            $status = $e->response?->status();

            if ($status === null) {
                throw new TmdbUnavailableException('TMDB connection failed', 0, $e);
            }

            if (in_array($status, [401, 403], true)) {
                throw new TmdbAuthException('TMDB auth failed (check API key)', 0, $e);
            }

            if ($status === 429) {
                throw new TmdbRateLimitException('TMDB rate limited', 0, $e);
            }

            if ($status >= 500) {
                throw new TmdbUnavailableException('TMDB unavailable', 0, $e);
            }


            throw new TmdbException("TMDB request failed ({$status})", 0, $e);
        } catch (\Throwable $e) {

            throw new TmdbUnavailableException('TMDB client error', 0, $e);
        }
    }

    public function genres(string $type, string $locale): array
    {
        return $this->request("/genre/{$type}/list", [
            'language' => $locale,
        ], 'genres');
    }

    public function popularMovies(string $locale, int $page = 1): array
    {
        return $this->request('/movie/popular', [
            'language' => $locale,
            'page'     => $page,
        ], 'results');
    }

    public function popularSeries(string $locale, int $page = 1): array
    {
        return $this->request('/tv/popular', [
            'language' => $locale,
            'page'     => $page,
        ], 'results');
    }

    public function movieTranslations(int $movieId): array
    {
        return $this->request("/movie/{$movieId}/translations", [], 'translations');
    }

    public function seriesTranslations(int $seriesId): array
    {
        return $this->request("/tv/{$seriesId}/translations", [], 'translations');
    }
}
