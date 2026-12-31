<?php

namespace App\Support;

class Illustrations
{
    /** Bolum adi -> dosya adi eki (spec-<ek>). */
    private const SPECIALTY_SLUGS = [
        'Kardiyoloji' => 'kardiyoloji',
        'Nöroloji' => 'noroloji',
        'Dermatoloji' => 'dermatoloji',
        'Ortopedi' => 'ortopedi',
        'Göz Hastalıkları' => 'goz',
        'Çocuk Sağlığı ve Hastalıkları' => 'cocuk',
        'Gastroenteroloji' => 'gastro',
        'Göğüs Hastalıkları' => 'gogus',
        'Üroloji' => 'uroloji',
        'Genel Cerrahi' => 'cerrahi',
        'Dahiliye' => 'dahiliye',
        'Kulak Burun Boğaz Hastalıkları' => 'kbb',
    ];

    /** Gorselin adresi; once hafif WebP kopyasi, yoksa orijinal. Dosya yoksa null. */
    public static function url(string $name): ?string
    {
        foreach (["web/{$name}.webp", "{$name}.webp", "{$name}.png", "{$name}.jpg"] as $relative) {
            if (is_file(public_path('images/illustrations/' . $relative))) {
                return asset('images/illustrations/' . $relative);
            }
        }

        return null;
    }

    public static function specialty(string $specialty): ?string
    {
        $slug = self::SPECIALTY_SLUGS[$specialty] ?? null;

        return $slug ? self::url('spec-' . $slug) : null;
    }
}
