<?php

namespace App\Support\Assistant;

use App\Support\TextSearch;
use Illuminate\Support\Str;

/** Asistanin yazi araclari: sadelestirme, Turkce ekleri ayirma, yazim hatasina dayanikli kelime karsilastirma. */
class TextTools
{
    private const STOPWORDS = [
        'bir', 'bana', 'beni', 'benim', 'ben', 'bu', 'su', 'o', 'mi', 'mu', 've', 'ile', 'icin', 'ne', 'acaba', 'lutfen', 'de', 'da', 'var', 'yok', 'nasil', 'nedir',
        'the', 'a', 'an', 'is', 'are', 'my', 'me', 'i', 'do', 'does', 'to', 'of', 'in', 'on', 'for', 'and', 'please', 'can', 'how', 'what',
    ];

    /** Uzundan kisaya: iyelik, hal, cogul ve sik fiil ekleri (sadelestirilmis harflerle). */
    private const SUFFIXES = [
        'larimiz', 'lerimiz', 'larimda', 'lerimde', 'larimi', 'lerimi', 'larima', 'lerime', 'larini', 'lerini', 'larin', 'lerin', 'larim', 'lerim', 'lari', 'leri', 'lar', 'ler',
        'umuzu', 'imizi', 'umuz', 'imiz', 'undan', 'indan', 'inden', 'umdan', 'imdan', 'imden', 'umda', 'imda', 'imde', 'unda', 'inda', 'inde', 'umun', 'imin', 'unun', 'inin',
        'umu', 'imi', 'uma', 'ima', 'ime', 'unu', 'ini', 'una', 'ina', 'ine', 'dan', 'den', 'tan', 'ten', 'nin', 'nun', 'sini', 'sunu', 'si', 'su',
        'da', 'de', 'ta', 'te', 'in', 'un', 'im', 'um', 'yi', 'yu', 'ya', 'ye', 'i', 'u', 'a', 'e',
    ];

    public static function fold(string $text): string
    {
        $folded = TextSearch::fold($text);

        return trim(preg_replace('/\s+/', ' ', preg_replace("/[^\p{L}\p{N}:.]+/u", ' ', str_replace(["'", '’'], ' ', $folded))));
    }

    public static function stem(string $word): string
    {
        foreach (self::SUFFIXES as $suffix) {
            if (strlen($word) - strlen($suffix) >= 4 && str_ends_with($word, $suffix)) {
                return substr($word, 0, -strlen($suffix));
            }
        }

        return $word;
    }

    /** @return list<string> anlamli kelimelerin kokleri */
    public static function stems(string $folded): array
    {
        $words = preg_split('/[\s.:]+/', $folded, -1, PREG_SPLIT_NO_EMPTY);
        $words = array_filter($words, fn (string $word) => strlen($word) > 1 && ! in_array($word, self::STOPWORDS, true));

        return array_values(array_unique(array_map(self::stem(...), $words)));
    }

    /** 0 = ilgisiz, 1 = ayni kelime; tek harf hatalari ve ortak kokler ara puan alir. */
    public static function similarity(string $a, string $b): float
    {
        if ($a === $b) {
            return 1.0;
        }

        $short = min(strlen($a), strlen($b));

        if ($short >= 4 && (str_starts_with($a, $b) || str_starts_with($b, $a))) {
            return 0.85;
        }

        $distance = $short >= 4 && max(strlen($a), strlen($b)) < 60 ? levenshtein($a, $b) : 99;

        return match (true) {
            $distance === 1 => 0.75,
            $distance === 2 && $short >= 7 => 0.6,
            default => 0.0,
        };
    }

    public static function containsPhrase(string $folded, string $phrase): bool
    {
        return Str::contains(' ' . $folded, ' ' . $phrase);
    }
}
