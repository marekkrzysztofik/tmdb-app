<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Serie extends Model
{
    protected $table = 'series';
    protected $fillable = ['tmdb_id','first_air_date','vote_average','vote_count'];

    public function translations()
    {
        return $this->hasMany(SerieTranslation::class);
    }

    public function genres()
    {
        return $this->belongsToMany(Genre::class, 'genre_serie');
    }

    public function translation(?string $locale = null)
    {
        $locale ??= app()->getLocale();

        return $this->translations->firstWhere('locale', $locale)
            ?? $this->translations->firstWhere('locale', 'en')
            ?? $this->translations->first();
    }
}
