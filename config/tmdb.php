<?php

return [
    'base_url' => env('TMDB_BASE_URL', 'https://api.themoviedb.org/3'),
    'api_key' => env('TMDB_API_KEY'),
    'locales' => array_values(array_filter(array_map(
        fn($l) => strtolower(trim($l)),
        explode(',', env('TMDB_LOCALES', 'en'))
    ))),
];
