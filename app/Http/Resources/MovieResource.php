<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MovieResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $t = $this->translation();

        return [
            'id' => $this->id,
            'tmdb_id' => $this->tmdb_id,
            'title' => $t?->title,
            'overview' => $t?->overview,

            'release_date' => $this->release_date,
            'vote_average' => $this->vote_average,
            'vote_count' => $this->vote_count,

            'genres' => GenreResource::collection($this->whenLoaded('genres')),
        ];
    }
}
