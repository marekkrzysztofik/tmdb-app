<?php

namespace App\Support;

final class Locales
{
    public const EN = 'en';
    public const PL = 'pl';
    public const DE = 'de';

    public const SUPPORTED = [self::EN, self::PL, self::DE];


    public static function configured(): array
    {
        $raw = (array) config('tmdb.locales');
        $locales = array_values(array_map('strval', $raw));

        if ($locales === []) {
            throw new \RuntimeException('tmdb.locales is empty');
        }

        $seen = [];
        $out = [];

        foreach ($locales as $locale) {
            if ($locale === '') {
                throw new \RuntimeException('tmdb.locales contains empty value');
            }

            if ($locale !== strtolower($locale)) {
                throw new \RuntimeException("tmdb.locales must be lowercase (invalid: {$locale})");
            }

            if (!in_array($locale, self::SUPPORTED, true)) {
                throw new \RuntimeException("tmdb.locales contains unsupported locale: {$locale}");
            }

            if (!isset($seen[$locale])) {
                $seen[$locale] = true;
                $out[] = $locale;
            }
        }

        return $out;
    }

    /**
     * @param string[] $locales
     * @return string[]
     */
    public static function nonEnglish(array $locales): array
    {
        return array_values(array_filter($locales, fn(string $l) => $l !== self::EN));
    }
}
