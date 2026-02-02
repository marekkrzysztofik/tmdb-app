<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GenreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $t = $this->translation();

        return [
            'id' => $this->id,
            'tmdb_id' => $this->tmdb_id,
            'name' => $t?->name,
        ];
    }
}
