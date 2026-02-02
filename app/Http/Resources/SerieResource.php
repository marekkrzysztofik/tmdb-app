<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SerieResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $t = $this->translation();

        return [
            'id' => $this->id,
            'tmdb_id' => $this->tmdb_id,
            'name' => $t?->name,
            'overview' => $t?->overview,

            'first_air_date' => $this->first_air_date,
            'vote_average' => $this->vote_average,
            'vote_count' => $this->vote_count,

            'genres' => GenreResource::collection($this->whenLoaded('genres')),

        ];
    }
}
