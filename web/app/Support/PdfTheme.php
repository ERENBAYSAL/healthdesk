<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\HtmlString;

/** PDF ciktilarinin ortak yazi tipi ve renkli bandi. */
class PdfTheme
{
    private const FONTS = [
        ['Onest', 'normal', 'onest/pdf/onest-regular.ttf'],
        ['Onest', 'bold', 'onest/pdf/onest-bold.ttf'],
        ['Noto CJK', 'normal', 'noto/noto-cjk.ttf'],
        ['Noto CJK', 'bold', 'noto/noto-cjk.ttf'],
    ];

    private const CJK = '/[\x{3000}-\x{30FF}\x{4E00}-\x{9FFF}\x{FF01}-\x{FF5E}]/u';

    /** Onest dosyasinda bulunan karakterler; disinda kalan (or. Arapca) metin DejaVu ile yazilir. */
    private const OUTSIDE_ONEST = '/[^\x{0000}-\x{017F}\x{0400}-\x{045F}\x{0490}\x{0491}\x{2013}\x{2014}\x{2018}-\x{201E}\x{2022}\x{2026}\x{20BA}\x{20AC}]/u';

    public static function fontFaces(): string
    {
        // dompdf yazi tipini ilk kullanimda bu klasore hazirlar.
        File::ensureDirectoryExists(storage_path('fonts'));

        $css = '';

        foreach (self::FONTS as [$family, $weight, $file]) {
            $css .= "@font-face { font-family: '{$family}'; font-style: normal; font-weight: {$weight}; src: url('" . resource_path('fonts/' . $file) . "') format('truetype'); }\n";
        }

        return $css;
    }

    /** Kullanicinin yazdigi metin (isim, not...): karakterlerine uyan yazi tipiyle. */
    public static function text(?string $text): HtmlString
    {
        $text = ArabicText::visual((string) $text);
        $font = match (true) {
            preg_match(self::CJK, $text) === 1 => 'Noto CJK',
            preg_match(self::OUTSIDE_ONEST, $text) === 1 => 'DejaVu Sans',
            default => null,
        };

        return new HtmlString($font === null ? e($text) : "<span style=\"font-family: '{$font}'\">" . e($text) . '</span>');
    }

    public static function band(): string
    {
        return resource_path('images/pdf-band.jpg');
    }
}
