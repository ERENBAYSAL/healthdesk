<?php

namespace App\Support;

/** PDF motoru Arapca harfleri birlestirmez ve soldan saga dizer; metni gorunen hale (bitisik, ters sirada) cevirir. */
class ArabicText
{
    /** Harf => [tek basina bicimin kodu, bicim sayisi]; bicimler sirayla: tek, sonda, basta, ortada. */
    private const FORMS = [
        'ء' => [0xFE80, 1], 'آ' => [0xFE81, 2], 'أ' => [0xFE83, 2], 'ؤ' => [0xFE85, 2], 'إ' => [0xFE87, 2], 'ئ' => [0xFE89, 4], 'ا' => [0xFE8D, 2],
        'ب' => [0xFE8F, 4], 'ة' => [0xFE93, 2], 'ت' => [0xFE95, 4], 'ث' => [0xFE99, 4], 'ج' => [0xFE9D, 4], 'ح' => [0xFEA1, 4], 'خ' => [0xFEA5, 4],
        'د' => [0xFEA9, 2], 'ذ' => [0xFEAB, 2], 'ر' => [0xFEAD, 2], 'ز' => [0xFEAF, 2], 'س' => [0xFEB1, 4], 'ش' => [0xFEB5, 4], 'ص' => [0xFEB9, 4],
        'ض' => [0xFEBD, 4], 'ط' => [0xFEC1, 4], 'ظ' => [0xFEC5, 4], 'ع' => [0xFEC9, 4], 'غ' => [0xFECD, 4], 'ف' => [0xFED1, 4], 'ق' => [0xFED5, 4],
        'ك' => [0xFED9, 4], 'ل' => [0xFEDD, 4], 'م' => [0xFEE1, 4], 'ن' => [0xFEE5, 4], 'ه' => [0xFEE9, 4], 'و' => [0xFEED, 2], 'ى' => [0xFEEF, 2], 'ي' => [0xFEF1, 4],
    ];

    /** Lam harfi bu eliflerle tek harf olarak yazilir. */
    private const LAM_ALEF = ['آ' => 0xFEF5, 'أ' => 0xFEF7, 'إ' => 0xFEF9, 'ا' => 0xFEFB];

    public static function visual(string $text): string
    {
        // Latin harfleri ve sayilar kendi sirasinda kalir; yalnizca Arapca parcalar cevrilir.
        return (string) preg_replace_callback('/[\x{0621}-\x{0652}]+(?:\s+[\x{0621}-\x{0652}]+)*/u', fn (array $part) => self::reverse($part[0]), $text);
    }

    private static function reverse(string $text): string
    {
        $letters = mb_str_split((string) preg_replace('/[\x{0640}\x{064B}-\x{0652}]/u', '', $text));
        $shaped = [];
        $joined = false;

        for ($i = 0; $i < count($letters); $i++) {
            $letter = $letters[$i];
            $next = $letters[$i + 1] ?? '';

            if ($letter === 'ل' && isset(self::LAM_ALEF[$next])) {
                $shaped[] = mb_chr(self::LAM_ALEF[$next] + ($joined ? 1 : 0));
                $joined = false;
                $i++;

                continue;
            }

            [$code, $count] = self::FORMS[$letter] ?? [mb_ord($letter), 0];
            $tied = $joined && $count >= 2;
            $ties = $count === 4 && (self::FORMS[$next][1] ?? 0) >= 2;
            $shaped[] = $count === 0 ? $letter : mb_chr($code + ($ties ? ($tied ? 3 : 2) : ($tied ? 1 : 0)));
            $joined = $ties;
        }

        return implode('', array_reverse($shaped));
    }
}
