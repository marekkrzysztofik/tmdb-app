<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Movie extends Model
{
    protected $fillable = ['tmdb_id','release_date','vote_average','vote_count'];

    public function translations()
    {
        return $this->hasMany(MovieTranslation::class);
    }

    public function genres()
    {
        return $this->belongsToMany(Genre::class);
    }

    public function translation(?string $locale = null)
    {
        $locale ??= app()->getLocale();

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', 'en')
            ?? $this->translations->first();
    }
}
