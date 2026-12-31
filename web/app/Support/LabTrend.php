<?php

namespace App\Support;

use App\Http\Controllers\LabResultWebController;
use App\Models\LabResult;
use Illuminate\Support\Collection;

/** Ayni tahlilin sayisal sonuclarini zaman cizgisine cevirir. "Kreatinin: 0.9, ..." gibi cok degerli yazilar grafige alinmaz. */
class LabTrend
{
    /**
     * @param  Collection<int, LabResult>  $results
     * @return Collection<int, covariant array{name: string, unit: mixed, range: mixed, low: ?float, high: ?float, points: Collection}>
     */
    public static function from(Collection $results): Collection
    {
        $ranges = LabResultWebController::referenceRanges();

        return $results->groupBy('test_name')->map(function (Collection $group, string $name) use ($ranges) {
            $points = $group->map(fn (LabResult $lab) => ['at' => $lab->tested_at, 'value' => self::number($lab->result), 'label' => $lab->result])
                ->filter(fn (array $point) => $point['value'] !== null)->sortBy('at')->values();
            $reference = $ranges[$name] ?? ['unit' => '', 'range' => ''];

            return ['name' => $name, 'unit' => $reference['unit'], 'range' => $reference['range'], 'points' => $points] + self::bounds($reference['range']);
        })->filter(fn (array $trend) => $trend['points']->count() >= 2)->sortBy('name')->values();
    }

    public static function number(string $result): ?float
    {
        return preg_match('/^\s*(\d+(?:[.,]\d+)?)\s*(?:[a-zµμ%][\p{L}µμ%\/0-9³²]*)?\s*$/iu', $result, $match) ? (float) str_replace(',', '.', $match[1]) : null;
    }

    /** @return array{low: ?float, high: ?float} */
    public static function bounds(string $range): array
    {
        return match (true) {
            (bool) preg_match('/^([\d.]+)\s*-\s*([\d.]+)$/', $range, $m) => ['low' => (float) $m[1], 'high' => (float) $m[2]],
            (bool) preg_match('/^<\s*([\d.]+)$/', $range, $m) => ['low' => null, 'high' => (float) $m[1]],
            (bool) preg_match('/^>\s*([\d.]+)$/', $range, $m) => ['low' => (float) $m[1], 'high' => null],
            default => ['low' => null, 'high' => null],
        };
    }
}
