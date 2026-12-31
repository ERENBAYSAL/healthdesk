<?php

namespace App\Support;

use App\Models\Patient;
use App\Support\Assistant\TextTools;

/**
 * Hastanin serbest yazdigi alerji notunu ilac adiyla karsilastirir.
 * Yalnizca bir hatirlatmadir: ilac etkilesimi ya da tam bir ilac veritabani degildir.
 */
class AllergyCheck
{
    private const MARKERS = ['alerj', 'allerg', 'alerg'];

    private const NEGATIONS = ['yok', 'bilinmiyor', 'no known', 'keine', 'aucune', 'ninguna', 'nessuna'];

    private const IGNORED = ['alerji', 'alerjisi', 'alerjim', 'alerjik', 'allergy', 'allergic', 'allergie', 'alergia', 'ilac', 'ilaci', 'ilaclara', 'karsi', 'vardir', 'hastada', 'notu', 'siddetli', 'hafif', 'severe', 'mild'];

    /** Ayni gruptan sayilan yaygin etken madde ve marka adlari. */
    private const GROUPS = [
        'penisilin' => ['penisilin', 'penicillin', 'amoksisilin', 'amoxicillin', 'ampisilin', 'ampicillin', 'augmentin', 'amoklavin', 'klamoks', 'largopen', 'sulbaktam'],
        'aspirin' => ['aspirin', 'asetilsalisilik', 'acetylsalicylic', 'coraspin', 'ecopirin'],
        'sulfa' => ['sulfa', 'sulfametoksazol', 'sulfamethoxazole', 'bactrim'],
        'ibuprofen' => ['ibuprofen', 'brufen', 'nurofen', 'dolven'],
        'parasetamol' => ['parasetamol', 'paracetamol', 'parol', 'minoset', 'calpol'],
    ];

    /** @return list<array{term: string, source: string}> ilac adinda aranacak sadelestirilmis sozcukler */
    public static function terms(Patient $patient): array
    {
        $terms = [];

        foreach (preg_split('/[;.\n]+/u', (string) $patient->chronic_conditions) as $sentence) {
            // "Alerji: penisilin, aspirin" tek parca kalir; "Hipertansiyon, penisilin alerjisi" virgulden bolunur.
            $parts = preg_match('/(alerj|allerg|alerg)\w*\s*:/u', TextSearch::fold($sentence)) ? [$sentence] : explode(',', $sentence);

            foreach ($parts as $part) {
                $folded = TextTools::fold($part);

                if (! self::contains($folded, self::MARKERS) || self::contains($folded, self::NEGATIONS)) {
                    continue;
                }

                foreach (preg_split('/[\s:.]+/', $folded, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                    $stem = TextTools::stem($word);

                    if (strlen($stem) < 4 || in_array($word, self::IGNORED, true) || self::contains($word, self::MARKERS)) {
                        continue;
                    }

                    foreach (self::expand($stem) as $term) {
                        $terms[$term] = ['term' => $term, 'source' => trim($part)];
                    }
                }
            }
        }

        return array_values($terms);
    }

    /** Eslesen notu dondurur, eslesme yoksa null. */
    public static function source(Patient $patient, string $medicine): ?string
    {
        $name = TextSearch::fold($medicine);

        foreach (self::terms($patient) as $term) {
            if (str_contains($name, $term['term'])) {
                return $term['source'];
            }
        }

        return null;
    }

    /** @return list<string> */
    private static function expand(string $stem): array
    {
        foreach (self::GROUPS as $names) {
            foreach ($names as $name) {
                if (str_starts_with($stem, $name) || (strlen($stem) >= 5 && str_starts_with($name, $stem))) {
                    return $names;
                }
            }
        }

        return [$stem];
    }

    /** @param list<string> $needles */
    private static function contains(string $text, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($text, $needle)) {
                return true;
            }
        }

        return false;
    }
}
