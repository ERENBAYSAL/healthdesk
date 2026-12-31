<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Buyuk/kucuk harf ve Turkce karakter farkini yok sayan arama ("celik" -> "Çelik", "asli" -> "Aslı"). */
class TextSearch
{
    public static function fold(string $text): string
    {
        return Str::lower(Str::ascii($text));
    }

    /** Aranan her kelime metinlerden herhangi birinde gecmelidir. */
    public static function matches(string $search, string ...$texts): bool
    {
        $haystack = self::fold(implode(' ', $texts));
        $words = preg_split('/\s+/', self::fold($search), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            if (! str_contains($haystack, $word)) {
                return false;
            }
        }

        return true;
    }
}
